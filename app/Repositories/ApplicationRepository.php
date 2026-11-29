<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

final class ApplicationRepository
{
    /** Kelompok fase untuk tab daftar lamaran HR/departemen. */
    public const PHASES = [
        'review'    => ['submitted', 'under_review', 'revision_requested', 'document_approved'],
        'meeting'   => ['meeting_scheduled', 'awaiting_final_decision'],
        'placement' => ['final_approved'],
        'closed'    => ['accepted', 'rejected', 'withdrawn'],
    ];

    /** Kolom sort yang diizinkan (allowlist, docs/07 §4). */
    private const SORTS = [
        'number' => 'a.public_number',
        'name'   => 'u.name',
        'date'   => 'COALESCE(a.submitted_at, a.created_at)',
    ];

    private const DETAIL = 'a.*, u.name AS participant_name, u.email AS participant_email, d.name AS department_name, d.code AS department_code';

    public static function find(int $id): ?array
    {
        return Db::one(
            'SELECT ' . self::DETAIL . ' FROM applications a
             JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id WHERE a.id = ?',
            [$id]
        );
    }

    /** SELECT ... FOR UPDATE untuk transaksi status. */
    public static function lock(int $id): ?array
    {
        return Db::one('SELECT * FROM applications WHERE id = ? FOR UPDATE', [$id]);
    }

    /**
     * Lamaran aktif milik peserta (BR-01): draft s/d accepted dengan penempatan belum terminal.
     * Accepted yang penempatannya selesai/batal/dihentikan tidak lagi dihitung aktif.
     */
    public static function activeForParticipant(int $userId): ?array
    {
        return Db::one(
            "SELECT a.id, a.status FROM applications a LEFT JOIN placements p ON p.application_id = a.id
             WHERE a.participant_id = ? AND a.status NOT IN ('rejected', 'withdrawn')
               AND NOT (a.status = 'accepted' AND p.status IN ('completed', 'cancelled', 'terminated'))
             ORDER BY a.id DESC LIMIT 1",
            [$userId]
        );
    }

    /** Lamaran terbaru peserta (aktif atau tidak) untuk dashboard. */
    public static function latestForParticipant(int $userId): ?array
    {
        $id = Db::value('SELECT id FROM applications WHERE participant_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        return $id === null ? null : self::find((int) $id);
    }

    public static function historyForParticipant(int $userId): array
    {
        return Db::all(
            'SELECT a.id, a.public_number, a.status, a.created_at, a.submitted_at, d.name AS department_name
             FROM applications a JOIN departments d ON d.id = a.department_id WHERE a.participant_id = ? ORDER BY a.id DESC',
            [$userId]
        );
    }

    /**
     * Daftar lamaran untuk HR/departemen. Draf tidak pernah tampil.
     * $scopeDepartmentId dipaksakan server untuk akun departemen.
     */
    public static function search(array $f, ?int $scopeDepartmentId, int $page, int $perPage): array
    {
        $where = ["a.status <> 'draft'"];
        $params = [];
        if ($scopeDepartmentId !== null) {
            $where[] = 'a.department_id = ?';
            $params[] = $scopeDepartmentId;
        } elseif (!empty($f['department_id'])) {
            $where[] = 'a.department_id = ?';
            $params[] = (int) $f['department_id'];
        }
        if (!empty($f['status'])) {
            $where[] = 'a.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['phase']) && isset(self::PHASES[$f['phase']])) {
            $where[] = 'a.status IN (' . Db::in(self::PHASES[$f['phase']]) . ')';
            array_push($params, ...self::PHASES[$f['phase']]);
        }
        if (!empty($f['q'])) {
            $where[] = '(a.public_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $sql = ' FROM applications a JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id WHERE ' . implode(' AND ', $where);

        $total = (int) Db::value('SELECT COUNT(*)' . $sql, $params);
        $sort = self::SORTS[$f['sort'] ?? 'date'] ?? self::SORTS['date'];
        $dir = ($f['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Db::all(
            'SELECT a.id, a.public_number, a.status, a.submitted_at, a.created_at, a.current_submission_version, a.version,
                    a.proposed_start_date, a.proposed_end_date,
                    u.name AS participant_name, u.email AS participant_email, d.name AS department_name,
                    (SELECT GROUP_CONCAT(r.reviewer_role ORDER BY r.reviewer_role) FROM application_reviews r
                      WHERE r.application_id = a.id AND r.phase = \'document\' AND r.phase_version = a.current_submission_version
                        AND r.decision = \'pending\') AS pending_roles'
            . $sql . " ORDER BY {$sort} {$dir}, a.id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /** Jumlah lamaran per fase (tab) dalam scope. */
    public static function phaseCounts(?int $scopeDepartmentId): array
    {
        $params = [];
        $sql = "SELECT status, COUNT(*) AS n FROM applications WHERE status <> 'draft'";
        if ($scopeDepartmentId !== null) {
            $sql .= ' AND department_id = ?';
            $params[] = $scopeDepartmentId;
        }
        $byStatus = [];
        foreach (Db::all($sql . ' GROUP BY status', $params) as $r) {
            $byStatus[$r['status']] = (int) $r['n'];
        }
        $counts = ['all' => array_sum($byStatus)];
        foreach (self::PHASES as $phase => $statuses) {
            $counts[$phase] = array_sum(array_intersect_key($byStatus, array_flip($statuses)));
        }
        return $counts + ['by_status' => $byStatus];
    }

    /** Lamaran yang menunggu keputusan berkas dari role tertentu. */
    public static function awaitingReview(string $role, ?int $departmentId, int $limit = 5): array
    {
        $params = [$role];
        $sql = "SELECT a.id, a.public_number, a.status, a.current_submission_version, a.submitted_at, u.name AS participant_name,
                       d.name AS department_name
                FROM application_reviews r
                JOIN applications a ON a.id = r.application_id AND r.phase_version = a.current_submission_version
                JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id
                WHERE r.phase = 'document' AND r.reviewer_role = ? AND r.decision = 'pending'
                  AND a.status IN ('submitted', 'under_review')";
        if ($departmentId !== null) {
            $sql .= ' AND a.department_id = ?';
            $params[] = $departmentId;
        }
        return Db::all($sql . " ORDER BY a.submitted_at ASC LIMIT {$limit}", $params);
    }

    public static function countAwaitingReview(string $role, ?int $departmentId): int
    {
        $params = [$role];
        $sql = "SELECT COUNT(*) FROM application_reviews r JOIN applications a ON a.id = r.application_id AND r.phase_version = a.current_submission_version
                WHERE r.phase = 'document' AND r.reviewer_role = ? AND r.decision = 'pending'
                  AND a.status IN ('submitted', 'under_review')";
        if ($departmentId !== null) {
            $sql .= ' AND a.department_id = ?';
            $params[] = $departmentId;
        }
        return (int) Db::value($sql, $params);
    }

    /** Lamaran dengan status tertentu dalam scope (mis. document_approved menunggu jadwal). */
    public static function byStatus(array $statuses, ?int $departmentId, int $limit = 5): array
    {
        $params = $statuses;
        $sql = 'SELECT a.id, a.public_number, a.status, a.proposed_start_date, a.updated_at, u.name AS participant_name, d.name AS department_name
                FROM applications a JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id
                WHERE a.status IN (' . Db::in($statuses) . ')';
        if ($departmentId !== null) {
            $sql .= ' AND a.department_id = ?';
            $params[] = $departmentId;
        }
        return Db::all($sql . " ORDER BY a.updated_at DESC LIMIT {$limit}", $params);
    }
}
