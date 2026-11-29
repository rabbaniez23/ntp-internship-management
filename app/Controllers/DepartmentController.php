<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApplicationRepository;
use App\Repositories\QuotaRepository;
use App\Support\Db;
use App\Support\Request;
use App\Support\Response;

/** D-01 dashboard & D-02 daftar kandidat (scope departemen dipaksakan server). */
final class DepartmentController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $user = $this->user();
        $deptId = (int) $user['department_id'];
        $year = QuotaRepository::defaultYear() ?? (int) date('Y');
        return $this->view('department/dashboard', [
            'title'      => 'Dashboard',
            'nav'        => 'dashboard',
            'year'       => $year,
            'quota'      => QuotaRepository::department($year, $deptId),
            'active'     => (int) Db::value("SELECT COUNT(*) FROM placements WHERE status = 'active' AND department_id = ? AND start_date <= ? AND COALESCE(effective_end_date, end_date) >= ?", [$deptId, \App\Support\Clock::todayLocal(), \App\Support\Clock::todayLocal()]),
            'toReview'   => \App\Repositories\ReportRepository::search(['status' => 'submitted', 'supervisor_id' => (int) $user['id']], $deptId, 6),
            'meetings'   => \App\Repositories\MeetingRepository::listFor($user, 'upcoming', 4),
            'issues'     => HrController::reportIssues($deptId, (int) $user['id']),
            'mentored'   => (int) Db::value("SELECT COUNT(*) FROM placements WHERE status = 'active' AND supervisor_user_id = ?", [$user['id']]),
            'queue'      => ApplicationRepository::awaitingReview('department', $deptId, 5),
            'queueCount' => ApplicationRepository::countAwaitingReview('department', $deptId),
            'approved'   => ApplicationRepository::byStatus(['document_approved'], $deptId, 5),
        ]);
    }

    public function applications(Request $r): Response
    {
        $user = $this->user();
        return HrController::listView($r, ['id' => (int) $user['department_id'], 'name' => $user['department_name']], 'department');
    }
}
