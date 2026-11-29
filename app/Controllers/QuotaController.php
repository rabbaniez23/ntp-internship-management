<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\QuotaRepository;
use App\Services\QuotaService;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** H-07 Kuota tahunan: kapasitas global, alokasi departemen, riwayat penyesuaian. */
final class QuotaController extends Controller
{
    public function index(Request $r): Response
    {
        $year = QuotaRepository::defaultYear() ?? (int) substr(Clock::todayLocal(), 0, 4) + 1;
        return $this->redirect("/hr/quotas/{$year}");
    }

    public function show(Request $r, int $id): Response
    {
        return $this->render($id, [], [], 200);
    }

    public function save(Request $r, int $id): Response
    {
        $in = [
            'capacity' => (string) $r->input('capacity', ''), 'is_open' => (string) $r->input('is_open', ''),
            'allocations' => (array) $r->input('allocations', []), 'reason' => (string) $r->input('reason', ''),
            'expected_version' => (string) $r->input('expected_version', ''), 'operation_key' => (string) $r->input('operation_key', ''),
        ];
        try {
            QuotaService::save($this->user(), $id, $in);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $in, 422);
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/hr/quotas/{$id}");
        }
        Flash::success("Kuota {$id} disimpan dan tercatat di riwayat penyesuaian.");
        return $this->redirect("/hr/quotas/{$id}");
    }

    private function render(int $year, array $errors, array $old, int $status): Response
    {
        if ($year < 2020 || $year > 2100) {
            throw HttpException::notFound();
        }
        $annual = QuotaRepository::annual($year);
        $rows = [];
        $alloc = [];
        foreach (QuotaRepository::departments($year) as $d) {
            $alloc[(int) $d['department_id']] = $d;
        }
        foreach (DepartmentRepository::all() as $d) {
            $a = $alloc[(int) $d['id']] ?? null;
            $rows[] = ['id' => (int) $d['id'], 'name' => $d['name'], 'active' => (int) $d['is_active'], 'capacity' => $a ? (int) $a['capacity'] : null, 'used' => $a ? (int) $a['used_count'] : 0];
        }
        $years = array_map('intval', array_column(Db::all('SELECT year FROM annual_quotas ORDER BY year'), 'year'));
        foreach ([(int) substr(Clock::todayLocal(), 0, 4), (int) substr(Clock::todayLocal(), 0, 4) + 1, $year] as $y) {
            if (!in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        sort($years);
        return $this->view('quotas/show', [
            'title' => 'Kuota tahunan', 'nav' => 'kuota', 'year' => $year, 'years' => $years,
            'annual' => $annual, 'rows' => $rows,
            'history' => array_reverse(AuditRepository::forEntity('quota', $year)),
            'mismatch' => $annual ? (int) Db::value('SELECT COUNT(*) FROM quota_allocations WHERE quota_year = ? AND released_at IS NULL', [$year]) !== (int) $annual['used_count'] : false,
            'errors' => $errors, 'old' => $old, 'openForm' => $errors ? 'adjust' : null,
        ], $status);
    }
}
