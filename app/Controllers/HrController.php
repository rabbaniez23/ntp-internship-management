<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApplicationRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\QuotaRepository;
use App\Support\Db;
use App\Support\Request;
use App\Support\Response;
use App\Support\Status;

/** H-01 dashboard & H-02 daftar lamaran. */
final class HrController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $years = array_map('intval', array_column(Db::all('SELECT year FROM annual_quotas ORDER BY year'), 'year'));
        $year = in_array($r->int('quota_year'), $years, true) ? $r->int('quota_year') : (QuotaRepository::defaultYear() ?? (int) date('Y'));
        $counts = ApplicationRepository::phaseCounts(null);
        return $this->view('hr/dashboard', [
            'title'       => 'Dashboard',
            'nav'         => 'dashboard',
            'year'        => $year,
            'years'       => $years,
            'annual'      => QuotaRepository::annual($year),
            'quotas'      => QuotaRepository::departments($year),
            'activeToday' => (int) Db::value("SELECT COUNT(*) FROM placements WHERE status = 'active' AND start_date <= ? AND COALESCE(effective_end_date, end_date) >= ?", [\App\Support\Clock::todayLocal(), \App\Support\Clock::todayLocal()]),
            'reportIssues' => self::reportIssues(null),
            'byStatus'    => $counts['by_status'],
            'queue'       => ApplicationRepository::awaitingReview('hr', null, 5),
            'queueCount'  => ApplicationRepository::countAwaitingReview('hr', null),
            'readyMeet'   => ApplicationRepository::byStatus(['document_approved'], null, 5),
            'readyPlace'  => ApplicationRepository::byStatus(['final_approved'], null, 5),
        ]);
    }

    /** Peserta aktif dengan laporan lewat tenggat atau perlu revisi (BR-34). */
    public static function reportIssues(?int $departmentId, ?int $supervisorId = null): array
    {
        \App\Services\PlacementService::sync();
        $rows = \App\Repositories\PlacementRepository::search(['status' => 'open', 'supervisor_id' => $supervisorId ?? ''], $departmentId);
        $rows = array_values(array_filter($rows, static fn ($p) => in_array($p['status'], ['active', 'pending_completion'], true)));
        $sum = \App\Repositories\ReportRepository::summaryByPlacement(array_map(static fn ($p) => (int) $p['id'], $rows));
        $out = [];
        foreach ($rows as $p) {
            $s = $sum[(int) $p['id']] ?? null;
            if ($s && ($s['overdue'] > 0 || $s['revision'] > 0 || $s['submitted'] > 0)) {
                $out[] = $p + ['sum' => $s];
            }
        }
        return array_slice($out, 0, 6);
    }

    public function applications(Request $r): Response
    {
        return self::listView($r, null, 'hr');
    }

    /** Dipakai juga oleh DepartmentController dengan scope departemen. */
    public static function listView(Request $r, ?array $scopeDept, string $role): Response
    {
        $filters = [
            'q'             => mb_substr((string) $r->query('q', ''), 0, 100),
            'status'        => in_array($r->query('status'), Status::APPLICATION, true) ? (string) $r->query('status') : '',
            'department_id' => $scopeDept === null ? (string) (int) $r->query('department_id', 0) : '',
            'phase'         => array_key_exists((string) $r->query('phase', ''), ApplicationRepository::PHASES) ? (string) $r->query('phase') : '',
            'sort'          => in_array($r->query('sort'), ['number', 'name', 'date'], true) ? (string) $r->query('sort') : 'date',
            'dir'           => $r->query('dir') === 'asc' ? 'asc' : 'desc',
        ];
        if ($filters['department_id'] === '0') {
            $filters['department_id'] = '';
        }
        $perPage = in_array((int) $r->query('per_page', 20), [20, 50, 100], true) ? (int) $r->query('per_page', 20) : 20;
        $page = max(1, (int) $r->query('page', 1));
        $scopeId = $scopeDept !== null ? (int) $scopeDept['id'] : null;
        $result = ApplicationRepository::search($filters, $scopeId, $page, $perPage);

        return Response::view('review/list', [
            'title'       => $role === 'hr' ? 'Lamaran' : 'Kandidat',
            'nav'         => $role === 'hr' ? 'lamaran' : 'kandidat',
            'role'        => $role,
            'basePath'    => $role === 'hr' ? '/hr/applications' : '/department/applications',
            'heading'     => $role === 'hr' ? 'Lamaran' : 'Kandidat ' . $scopeDept['name'],
            'filters'     => $filters,
            'rows'        => $result['rows'],
            'total'       => $result['total'],
            'page'        => $page,
            'perPage'     => $perPage,
            'counts'      => ApplicationRepository::phaseCounts($scopeId),
            'departments' => $scopeDept === null ? DepartmentRepository::all() : [],
        ]);
    }
}
