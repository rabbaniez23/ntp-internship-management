<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DepartmentRepository;
use App\Repositories\QuotaRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Request;
use App\Support\Response;

/**
 * H-05 / D-07 Kalender tahunan (BR-26): penempatan yang beririsan dengan tiap bulan,
 * tanpa cancelled; terminated berhenti di effective_end_date. Terkonfirmasi dipisah dari
 * yang masih menunggu konfirmasi peserta. Angka = peserta unik per bulan, bukan puncak bersamaan.
 */
final class CalendarController extends Controller
{
    public const CONFIRMED = ['scheduled', 'active', 'pending_completion', 'completed', 'terminated'];

    public function index(Request $r): Response
    {
        $user = $this->user();
        $isHr = $user['role'] === 'hr';
        $year = $r->int('year', (int) substr(Clock::todayLocal(), 0, 4));
        if ($year < 2020 || $year > 2100) {
            $year = (int) substr(Clock::todayLocal(), 0, 4);
        }
        $deptId = $isHr ? (int) $r->query('department_id', 0) : (int) $user['department_id'];
        $statusFilter = in_array($r->query('status'), ['confirmed', 'pending'], true) ? (string) $r->query('status') : '';
        $month = $r->int('month', 0);
        $rows = self::placements($year, $deptId ?: null);

        $confirmed = array_fill(1, 12, []);
        $pending = array_fill(1, 12, []);
        foreach ($rows as $p) {
            $end = $p['effective_end_date'] ?? $p['end_date'];
            for ($m = 1; $m <= 12; $m++) {
                $ms = sprintf('%04d-%02d-01', $year, $m);
                $me = (new \DateTimeImmutable($ms))->modify('last day of this month')->format('Y-m-d');
                if ($p['start_date'] <= $me && $end >= $ms) {
                    if ($p['status'] === 'pending_confirmation') {
                        $pending[$m][(int) $p['participant_id']] = true;
                    } else {
                        $confirmed[$m][(int) $p['participant_id']] = true;
                    }
                }
            }
        }
        $conf = array_map('count', $confirmed);
        $plan = array_map('count', $pending);
        if ($statusFilter === 'confirmed') {
            $plan = array_fill(1, 12, 0);
        } elseif ($statusFilter === 'pending') {
            $conf = array_fill(1, 12, 0);
        }

        $detail = [];
        if ($month >= 1 && $month <= 12) {
            $ms = sprintf('%04d-%02d-01', $year, $month);
            $me = (new \DateTimeImmutable($ms))->modify('last day of this month')->format('Y-m-d');
            foreach ($rows as $p) {
                $end = $p['effective_end_date'] ?? $p['end_date'];
                if ($p['start_date'] <= $me && $end >= $ms) {
                    if (($statusFilter === 'confirmed' && $p['status'] === 'pending_confirmation') || ($statusFilter === 'pending' && $p['status'] !== 'pending_confirmation')) {
                        continue;
                    }
                    $detail[] = $p + ['from' => max($p['start_date'], $ms), 'to' => min($end, $me), 'month_start' => $ms, 'month_end' => $me];
                }
            }
        }
        $quotaYear = $deptId ? QuotaRepository::department($year, $deptId) : QuotaRepository::annual($year);
        $today = Clock::todayLocal();
        return $this->view('calendar/index', [
            'title' => $isHr ? 'Kalender' : 'Kalender departemen', 'nav' => 'kalender', 'isHr' => $isHr,
            'year' => $year, 'month' => $month, 'deptId' => $deptId, 'status' => $statusFilter,
            'departments' => $isHr ? DepartmentRepository::all() : [], 'deptName' => $user['department_name'] ?? null,
            'conf' => $conf, 'plan' => $plan, 'detail' => $detail, 'quota' => $quotaYear,
            'current' => (int) substr($today, 0, 4) === $year ? (int) substr($today, 5, 2) : 0,
            'base' => $isHr ? '/hr/calendar' : '/department/calendar',
        ]);
    }

    /** Penempatan yang beririsan dengan tahun kalender (tanpa cancelled). */
    public static function placements(int $year, ?int $departmentId): array
    {
        $sql = "SELECT p.*, u.name AS participant_name, d.name AS department_name FROM placements p
                JOIN users u ON u.id = p.participant_id JOIN departments d ON d.id = p.department_id
                WHERE p.status <> 'cancelled' AND p.start_date <= ? AND COALESCE(p.effective_end_date, p.end_date) >= ?";
        $params = ["{$year}-12-31", "{$year}-01-01"];
        if ($departmentId !== null) {
            $sql .= ' AND p.department_id = ?';
            $params[] = $departmentId;
        }
        return Db::all($sql . ' ORDER BY p.start_date, u.name', $params);
    }
}
