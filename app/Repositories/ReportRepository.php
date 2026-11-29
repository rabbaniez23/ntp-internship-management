<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

/** Assignment laporan, revisi bervers, dan komentar (docs/06 §laporan). */
final class ReportRepository
{
    private const DETAIL = "ra.*, p.participant_id, p.department_id, p.supervisor_user_id, p.status AS placement_status, p.start_date, p.end_date,
                            p.actual_started_at, u.name AS participant_name, d.name AS department_name, s.name AS supervisor_name";
    private const JOIN = 'FROM report_assignments ra JOIN placements p ON p.id = ra.placement_id JOIN users u ON u.id = p.participant_id
                          JOIN departments d ON d.id = p.department_id JOIN users s ON s.id = p.supervisor_user_id';

    public static function find(int $id): ?array
    {
        return Db::one('SELECT ' . self::DETAIL . ' ' . self::JOIN . ' WHERE ra.id = ?', [$id]);
    }

    public static function lock(int $id): ?array
    {
        return Db::one('SELECT * FROM report_assignments WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function forPlacement(int $placementId, ?string $kind = null): array
    {
        $sql = 'SELECT ra.* FROM report_assignments ra WHERE ra.placement_id = ?' . ($kind ? ' AND ra.kind = ?' : '') . " ORDER BY ra.kind = 'final', ra.week_index";
        return Db::all($sql, $kind ? [$placementId, $kind] : [$placementId]);
    }

    public static function finalFor(int $placementId): ?array
    {
        $id = Db::value("SELECT id FROM report_assignments WHERE placement_id = ? AND kind = 'final'", [$placementId]);
        return $id === null ? null : self::find((int) $id);
    }

    public static function revisions(int $assignmentId): array
    {
        return Db::all(
            'SELECT r.*, f.original_name, f.size_bytes, rv.name AS reviewer_name FROM report_revisions r
             LEFT JOIN files f ON f.id = r.file_id LEFT JOIN users rv ON rv.id = r.reviewed_by
             WHERE r.report_assignment_id = ? ORDER BY r.revision_number DESC',
            [$assignmentId]
        );
    }

    /** Revisi draf terbaru yang belum dikirim (null bila tidak ada). */
    public static function openDraft(int $assignmentId): ?array
    {
        return Db::one('SELECT * FROM report_revisions WHERE report_assignment_id = ? AND submitted_at IS NULL ORDER BY revision_number DESC LIMIT 1 FOR UPDATE', [$assignmentId]);
    }

    public static function revision(int $id): ?array
    {
        return Db::one('SELECT * FROM report_revisions WHERE id = ?', [$id]);
    }

    public static function comments(int $assignmentId): array
    {
        return Db::all(
            'SELECT c.*, u.name AS author_name, u.role AS author_role FROM report_comments c JOIN users u ON u.id = c.author_user_id
             WHERE c.report_assignment_id = ? ORDER BY c.created_at, c.id',
            [$assignmentId]
        );
    }

    /**
     * Pencarian untuk monitoring HR / laporan bimbingan departemen.
     * $f: department_id, status (draft|submitted|revision_requested|approved|overdue|late), supervisor_id, placement_id, kind, q
     */
    public static function search(array $f, ?int $scopeDepartmentId = null, int $limit = 300): array
    {
        $where = ["p.status IN ('active', 'pending_completion', 'completed', 'terminated')", 'ra.period_start <= ?'];
        $params = [Clock::todayLocal()];
        if ($scopeDepartmentId !== null) {
            $where[] = 'p.department_id = ?';
            $params[] = $scopeDepartmentId;
        } elseif (!empty($f['department_id'])) {
            $where[] = 'p.department_id = ?';
            $params[] = (int) $f['department_id'];
        }
        if (!empty($f['supervisor_id'])) {
            $where[] = 'p.supervisor_user_id = ?';
            $params[] = (int) $f['supervisor_id'];
        }
        if (!empty($f['placement_id'])) {
            $where[] = 'ra.placement_id = ?';
            $params[] = (int) $f['placement_id'];
        }
        if (!empty($f['kind']) && in_array($f['kind'], ['weekly', 'final'], true)) {
            $where[] = 'ra.kind = ?';
            $params[] = $f['kind'];
        }
        $status = (string) ($f['status'] ?? '');
        if (in_array($status, ['draft', 'submitted', 'revision_requested', 'approved'], true)) {
            $where[] = 'ra.status = ?';
            $params[] = $status;
        } elseif ($status === 'overdue') {
            $where[] = "ra.first_submitted_at IS NULL AND ra.due_at IS NOT NULL AND ra.due_at < ?";
            $params[] = Clock::nowDb();
        } elseif ($status === 'late') {
            $where[] = 'ra.first_submitted_at IS NOT NULL AND ra.due_at IS NOT NULL AND ra.first_submitted_at > ra.due_at';
        }
        if (!empty($f['q'])) {
            $where[] = 'u.name LIKE ?';
            $params[] = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
        }
        return Db::all(
            'SELECT ' . self::DETAIL . ' ' . self::JOIN . ' WHERE ' . implode(' AND ', $where)
            . " ORDER BY FIELD(ra.status, 'submitted', 'revision_requested', 'draft', 'approved'), ra.due_at IS NULL, ra.due_at DESC LIMIT " . (int) $limit,
            $params
        );
    }

    /** Ringkasan per penempatan: [placement_id => [n, ok, submitted, revision, overdue, late]]. */
    public static function summaryByPlacement(array $placementIds): array
    {
        if ($placementIds === []) {
            return [];
        }
        $out = [];
        foreach (Db::all(
            "SELECT placement_id, COUNT(*) AS n, SUM(status = 'approved') AS ok, SUM(status = 'submitted') AS submitted,
                    SUM(status = 'revision_requested') AS revision,
                    SUM(first_submitted_at IS NULL AND due_at IS NOT NULL AND due_at < ?) AS overdue,
                    SUM(first_submitted_at IS NOT NULL AND due_at IS NOT NULL AND first_submitted_at > due_at) AS late
             FROM report_assignments WHERE kind = 'weekly' AND placement_id IN (" . Db::in($placementIds) . ') GROUP BY placement_id',
            array_merge([Clock::nowDb()], array_values($placementIds))
        ) as $r) {
            $out[(int) $r['placement_id']] = array_map('intval', $r);
        }
        return $out;
    }
}
