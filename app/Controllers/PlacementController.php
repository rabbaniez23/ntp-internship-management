<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApplicationRepository;
use App\Repositories\AuditRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\PlacementRepository;
use App\Repositories\UserRepository;
use App\Services\PlacementService;
use App\Services\QuotaService;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** Penempatan: daftar & pengesahan (HR), detail (HR/departemen), Magang saya (peserta), perubahan periode. */
final class PlacementController extends Controller
{
    // ---------- HR ----------

    public function hrIndex(Request $r): Response
    {
        PlacementService::sync();
        return $this->hrView($r, [], [], null);
    }

    private function hrView(Request $r, array $errors, array $old, ?int $appId, int $status = 200): Response
    {
        $waiting = PlacementRepository::awaitingAcceptance();
        $selId = $appId ?? $r->int('app', 0);
        $selected = null;
        foreach ($waiting as $a) {
            if ((int) $a['id'] === $selId) {
                $selected = $a;
            }
        }
        $selected ??= $waiting[0] ?? null;
        $filters = [
            'q' => (string) $r->query('q', ''), 'status' => (string) $r->query('status', ''),
            'department_id' => $r->query('department_id', ''), 'quota_year' => $r->query('quota_year', ''),
        ];
        $extra = [];
        if ($selected) {
            $year = (int) substr((string) ($old['start_date'] ?? $selected['proposed_start_date']), 0, 4);
            $extra = [
                'supervisors' => UserRepository::activeList('department', (int) $selected['department_id']),
                'load'        => PlacementRepository::supervisorLoad((int) $selected['department_id']),
                'avail'       => QuotaService::availability($year, (int) $selected['department_id']),
                'availYear'   => $year,
            ];
        }
        return $this->view('placements/hr-index', [
            'title' => 'Penempatan', 'nav' => 'penempatan',
            'waiting' => $waiting, 'selected' => $selected,
            'rows' => PlacementRepository::search($filters), 'filters' => $filters,
            'counts' => PlacementRepository::statusCounts(),
            'departments' => DepartmentRepository::all(),
            'years' => array_map('intval', array_column(Db::all('SELECT DISTINCT quota_year FROM placements UNION SELECT year FROM annual_quotas ORDER BY 1'), 'quota_year')),
            'tab' => $r->query('tab', $waiting && !$filters['q'] && !$filters['status'] ? 'ready' : 'list'),
            'errors' => $errors, 'old' => $old,
        ] + $extra, $status);
    }

    public function accept(Request $r, int $id): Response
    {
        $in = [
            'start_date' => (string) $r->input('start_date', ''), 'end_date' => (string) $r->input('end_date', ''),
            'supervisor_user_id' => (string) $r->input('supervisor_user_id', ''), 'note' => (string) $r->input('note', ''),
            'expected_version' => (string) $r->input('expected_version', ''), 'operation_key' => (string) $r->input('operation_key', ''),
        ];
        try {
            $pid = PlacementService::accept($this->user(), $id, $in);
        } catch (ValidationException $e) {
            return $this->hrView($r, $e->fields, $in, $id, 422);
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/hr/placements?app={$id}");
        }
        Flash::success('Penerimaan disahkan. Kuota tercatat dan peserta diminta mengonfirmasi penempatan.');
        return $this->redirect("/placements/{$pid}");
    }

    // ---------- Detail ----------

    public function show(Request $r, int $id): Response
    {
        $user = $this->user();
        if ($user['role'] === 'participant') {
            $p = PlacementRepository::find($id);
            if ($p === null || (int) $p['participant_id'] !== (int) $user['id']) {
                throw HttpException::notFound();
            }
            return $this->redirect('/participant/placement');
        }
        PlacementService::sync();
        return $this->render($id, [], [], null);
    }

    public function participant(Request $r): Response
    {
        $user = $this->user();
        PlacementService::sync();
        $p = PlacementRepository::latestForParticipant((int) $user['id']);
        if ($p === null) {
            $app = ApplicationRepository::latestForParticipant((int) $user['id']);
            return $this->view('placements/participant-empty', ['title' => 'Magang saya', 'nav' => 'magang', 'app' => $app]);
        }
        return $this->render((int) $p['id'], [], [], null);
    }

    public function departmentIndex(Request $r): Response
    {
        $user = $this->user();
        PlacementService::sync();
        $filters = ['q' => (string) $r->query('q', ''), 'status' => (string) $r->query('status', 'open'), 'supervisor_id' => $r->query('mine') === '1' ? (int) $user['id'] : ''];
        return $this->view('placements/department-index', [
            'title' => 'Peserta departemen', 'nav' => 'peserta',
            'rows' => PlacementRepository::search($filters, (int) $user['department_id']),
            'counts' => PlacementRepository::statusCounts((int) $user['department_id']),
            'filters' => $filters, 'mine' => $r->query('mine') === '1',
        ]);
    }

    private function load(int $id): array
    {
        $user = $this->user();
        $p = PlacementRepository::find($id);
        if ($p === null || PlacementService::approverRole($user, $p) === null) {
            throw HttpException::notFound('Penempatan tidak ditemukan.');
        }
        return [$user, $p];
    }

    private function render(int $id, array $errors, array $old, ?string $openForm, int $status = 200): Response
    {
        [$user, $p] = $this->load($id);
        $change = PlacementRepository::pendingChange($id);
        $reports = Db::one("SELECT COUNT(*) AS n, SUM(status = 'approved') AS ok, SUM(status = 'submitted') AS waiting FROM report_assignments WHERE placement_id = ? AND kind = 'weekly'", [$id]);
        return $this->view($user['role'] === 'participant' ? 'placements/participant' : 'placements/show', [
            'title'      => $user['role'] === 'participant' ? 'Magang saya' : 'Detail penempatan',
            'nav'        => $user['role'] === 'participant' ? 'magang' : ($user['role'] === 'hr' ? 'penempatan' : 'peserta'),
            'p'          => $p,
            'role'       => $user['role'],
            'myRole'     => PlacementService::approverRole($user, $p),
            'change'     => $change,
            'approvals'  => $change ? PlacementRepository::changeApprovals((int) $change['id']) : [],
            'changes'    => PlacementRepository::changes($id),
            'check'      => PlacementService::completionChecklist($p),
            'reports'    => $reports,
            'today'      => Clock::todayLocal(),
            'supervisors'=> UserRepository::activeList('department', (int) $p['department_id']),
            'history'    => AuditRepository::forEntity('placement', $id),
            'errors'     => $errors,
            'old'        => $old,
            'openForm'   => $openForm,
        ], $status);
    }

    /** Jalankan aksi, tampilkan ulang form bila validasi gagal, redirect bila sukses/konflik. */
    private function act(Request $r, int $id, string $form, array $in, callable $fn, string $ok): Response
    {
        [$user] = $this->load($id);
        $back = $user['role'] === 'participant' ? '/participant/placement' : "/placements/{$id}";
        try {
            $fn($user);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $in, $form, 422);
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect($back);
        }
        Flash::success($ok);
        return $this->redirect($back);
    }

    private function inputs(Request $r, array $keys): array
    {
        $out = [];
        foreach (array_merge($keys, ['expected_version', 'operation_key']) as $k) {
            $out[$k] = (string) $r->input($k, '');
        }
        return $out;
    }

    public function confirm(Request $r, int $id): Response
    {
        $in = $this->inputs($r, []);
        return $this->act($r, $id, 'confirm', $in, static fn (array $u) => PlacementService::confirm($u, $id, $in), 'Penempatan dikonfirmasi. Sampai jumpa di hari pertama magang!');
    }

    public function cancellationRequest(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['reason']);
        return $this->act($r, $id, 'cancelreq', $in, static fn (array $u) => PlacementService::requestCancellation($u, $id, $in), 'Permintaan pembatalan terkirim ke HR. Status penempatan belum berubah sampai HR memutuskan.');
    }

    public function start(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['actual_start_date', 'reason']);
        return $this->act($r, $id, 'start', $in, static fn (array $u) => PlacementService::start($u, $id, $in), 'Mulai magang dikonfirmasi. Laporan mingguan peserta kini dibuka.');
    }

    public function cancel(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['reason', 'confirm_never_started']);
        return $this->act($r, $id, 'cancel', $in, static fn (array $u) => PlacementService::cancel($u, $id, $in), 'Penempatan dibatalkan dan jatah kuota dikembalikan.');
    }

    public function terminate(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['effective_end_date', 'reason']);
        return $this->act($r, $id, 'terminate', $in, static fn (array $u) => PlacementService::terminate($u, $id, $in), 'Magang dihentikan. Jatah kuota tetap terpakai.');
    }

    public function complete(Request $r, int $id): Response
    {
        $in = $this->inputs($r, []);
        return $this->act($r, $id, 'complete', $in, static fn (array $u) => PlacementService::complete($u, $id, $in), 'Magang dinyatakan selesai.');
    }

    public function reopen(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['reason']);
        return $this->act($r, $id, 'reopen', $in, static fn (array $u) => PlacementService::reopen($u, $id, $in), 'Penempatan dibuka kembali untuk koreksi.');
    }

    public function supervisor(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['supervisor_user_id', 'reason']);
        return $this->act($r, $id, 'supervisor', $in, static fn (array $u) => PlacementService::changeSupervisor($u, $id, $in), 'Pembimbing diperbarui.');
    }

    public function requestChange(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['proposed_start_date', 'proposed_end_date', 'reason']);
        return $this->act($r, $id, 'change', $in, static fn (array $u) => PlacementService::requestChange($u, $id, $in), 'Permintaan perubahan periode dibuat. Menunggu persetujuan peserta, HR, dan departemen.');
    }

    private function changePlacement(int $changeId): int
    {
        $pid = Db::value('SELECT placement_id FROM placement_change_requests WHERE id = ?', [$changeId]);
        if ($pid === null) {
            throw HttpException::notFound();
        }
        return (int) $pid;
    }

    public function decideChange(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['decision', 'reason']);
        return $this->act($r, $this->changePlacement($id), 'decide', $in, static fn (array $u) => PlacementService::decideChange($u, $id, $in), 'Keputusan perubahan periode tersimpan.');
    }

    public function cancelChange(Request $r, int $id): Response
    {
        $in = $this->inputs($r, ['reason']);
        return $this->act($r, $this->changePlacement($id), 'cancelchange', $in, static fn (array $u) => PlacementService::cancelChange($u, $id, $in), 'Permintaan perubahan dibatalkan.');
    }

    public function applyChange(Request $r, int $id): Response
    {
        $in = $this->inputs($r, []);
        return $this->act($r, $this->changePlacement($id), 'apply', $in, static fn (array $u) => PlacementService::applyChange($u, $id, $in), 'Periode baru diterapkan.');
    }
}
