<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** Penempatan magang, ledger kuota, dan permintaan perubahan periode. */
final class PlacementRepository
{
    public const STATUSES = ['pending_confirmation', 'scheduled', 'active', 'pending_completion', 'completed', 'cancelled', 'terminated'];
    /** Status yang masih "berjalan" (belum terminal). */
    public const OPEN = ['pending_confirmation', 'scheduled', 'active', 'pending_completion'];

    private const DETAIL = 'p.*, u.name AS participant_name, u.email AS participant_email, d.name AS department_name, d.code AS department_code,
                            s.name AS supervisor_name, a.public_number, a.proposed_start_date, a.proposed_end_date';
    private const JOIN = 'FROM placements p JOIN users u ON u.id = p.participant_id JOIN departments d ON d.id = p.department_id
                          JOIN users s ON s.id = p.supervisor_user_id JOIN applications a ON a.id = p.application_id';

    public static function find(int $id): ?array
    {
        return Db::one('SELECT ' . self::DETAIL . ' ' . self::JOIN . ' WHERE p.id = ?', [$id]);
    }

    public static function lock(int $id): ?array
    {
        return Db::one('SELECT * FROM placements WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function forApplication(int $applicationId): ?array
    {
        $id = Db::value('SELECT id FROM placements WHERE application_id = ?', [$applicationId]);
        return $id === null ? null : self::find((int) $id);
    }

    /** Penempatan terbaru peserta (untuk halaman Magang saya / dashboard). */
    public static function latestForParticipant(int $userId): ?array
    {
        $id = Db::value('SELECT id FROM placements WHERE participant_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        return $id === null ? null : self::find((int) $id);
    }

    /** Peserta pernah benar-benar mulai magang (D-19: tidak membuka lamaran baru). */
    public static function participantEverStarted(int $userId): bool
    {
        return Db::value('SELECT 1 FROM placements WHERE participant_id = ? AND actual_started_at IS NOT NULL LIMIT 1', [$userId]) !== null;
    }

    /**
     * Daftar dengan filter. Scope departemen dipaksakan server.
     * $f: status, department_id, quota_year, q, supervisor_id
     */
    public static function search(array $f, ?int $scopeDepartmentId = null): array
    {
        $where = [];
        $params = [];
        if ($scopeDepartmentId !== null) {
            $where[] = 'p.department_id = ?';
            $params[] = $scopeDepartmentId;
        } elseif (!empty($f['department_id'])) {
            $where[] = 'p.department_id = ?';
            $params[] = (int) $f['department_id'];
        }
        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $where[] = 'p.status = ?';
            $params[] = $f['status'];
        } elseif (($f['status'] ?? '') === 'open') {
            $where[] = 'p.status IN (' . Db::in(self::OPEN) . ')';
            array_push($params, ...self::OPEN);
        }
        if (!empty($f['quota_year'])) {
            $where[] = 'p.quota_year = ?';
            $params[] = (int) $f['quota_year'];
        }
        if (!empty($f['supervisor_id'])) {
            $where[] = 'p.supervisor_user_id = ?';
            $params[] = (int) $f['supervisor_id'];
        }
        if (!empty($f['q'])) {
            $where[] = '(u.name LIKE ? OR a.public_number LIKE ? OR u.email LIKE ?)';
            $like = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        return Db::all(
            'SELECT ' . self::DETAIL . ' ' . self::JOIN . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY FIELD(p.status, 'pending_completion', 'active', 'scheduled', 'pending_confirmation', 'completed', 'terminated', 'cancelled'), p.start_date",
            $params
        );
    }

    public static function statusCounts(?int $scopeDepartmentId = null): array
    {
        $sql = 'SELECT status, COUNT(*) AS n FROM placements' . ($scopeDepartmentId !== null ? ' WHERE department_id = ?' : '') . ' GROUP BY status';
        $out = array_fill_keys(self::STATUSES, 0);
        foreach (Db::all($sql, $scopeDepartmentId !== null ? [$scopeDepartmentId] : []) as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    /** Kandidat lolos seleksi yang menunggu pengesahan penempatan. */
    public static function awaitingAcceptance(): array
    {
        return Db::all(
            "SELECT a.*, u.name AS participant_name, d.name AS department_name, d.code AS department_code
             FROM applications a JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id
             WHERE a.status = 'final_approved' ORDER BY a.updated_at"
        );
    }

    /** Jumlah bimbingan aktif per pembimbing (untuk pilihan pembimbing). */
    public static function supervisorLoad(int $departmentId): array
    {
        $out = [];
        foreach (Db::all(
            'SELECT supervisor_user_id, COUNT(*) AS n FROM placements WHERE department_id = ? AND status IN (' . Db::in(self::OPEN) . ') GROUP BY supervisor_user_id',
            array_merge([$departmentId], self::OPEN)
        ) as $r) {
            $out[(int) $r['supervisor_user_id']] = (int) $r['n'];
        }
        return $out;
    }

    public static function activeAllocation(int $placementId): ?array
    {
        return Db::one('SELECT * FROM quota_allocations WHERE placement_id = ? AND released_at IS NULL FOR UPDATE', [$placementId]);
    }

    // ---------- Permintaan perubahan periode ----------

    public static function pendingChange(int $placementId): ?array
    {
        return Db::one("SELECT * FROM placement_change_requests WHERE placement_id = ? AND status IN ('pending', 'approved') ORDER BY id DESC LIMIT 1", [$placementId]);
    }

    public static function changes(int $placementId): array
    {
        return Db::all(
            'SELECT c.*, u.name AS requester_name FROM placement_change_requests c JOIN users u ON u.id = c.requested_by
             WHERE c.placement_id = ? ORDER BY c.id DESC',
            [$placementId]
        );
    }

    public static function lockChange(int $id): ?array
    {
        return Db::one('SELECT * FROM placement_change_requests WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function changeApprovals(int $changeId): array
    {
        $out = [];
        foreach (Db::all(
            'SELECT a.*, u.name AS actor_name FROM placement_change_approvals a LEFT JOIN users u ON u.id = a.actor_user_id WHERE a.change_request_id = ?',
            [$changeId]
        ) as $r) {
            $out[$r['approver_role']] = $r;
        }
        return $out;
    }
}
