<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DepartmentRepository;
use App\Repositories\PlacementRepository;
use App\Repositories\ReportRepository;
use App\Services\PlacementService;
use App\Services\ReportService;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** Laporan mingguan & akhir: peserta (unggah/kirim), pembimbing (review), HR (monitoring). */
final class ReportController extends Controller
{
    public function participantIndex(Request $r): Response
    {
        $user = $this->user();
        PlacementService::sync();
        $p = PlacementRepository::latestForParticipant((int) $user['id']);
        $rows = $p ? ReportRepository::forPlacement((int) $p['id'], 'weekly') : [];
        return $this->view('reports/participant-index', ['title' => 'Laporan mingguan', 'nav' => 'laporan', 'p' => $p, 'rows' => $rows]);
    }

    public function participantFinal(Request $r): Response
    {
        $user = $this->user();
        $p = PlacementRepository::latestForParticipant((int) $user['id']);
        $final = $p ? ReportRepository::finalFor((int) $p['id']) : null;
        if ($final && in_array($p['status'], ['active', 'pending_completion', 'completed', 'terminated'], true)) {
            return $this->redirect('/reports/' . (int) $final['id']);
        }
        return $this->view('reports/participant-index', ['title' => 'Laporan akhir', 'nav' => 'laporan-akhir', 'p' => $p, 'rows' => [], 'finalOnly' => true]);
    }

    /** Alamat lama /participant/reports/weekly → laporan minggu berjalan. */
    public function currentWeek(Request $r): Response
    {
        $user = $this->user();
        $p = PlacementRepository::latestForParticipant((int) $user['id']);
        foreach ($p ? ReportRepository::forPlacement((int) $p['id'], 'weekly') : [] as $a) {
            if (ReportService::display($a)['current']) {
                return $this->redirect('/reports/' . (int) $a['id']);
            }
        }
        return $this->redirect('/participant/reports');
    }

    public function departmentIndex(Request $r): Response
    {
        $user = $this->user();
        PlacementService::sync();
        $mine = $r->query('all') !== '1';
        $f = ['status' => (string) $r->query('status', ''), 'q' => (string) $r->query('q', ''), 'placement_id' => $r->query('placement_id', ''),
              'supervisor_id' => $mine ? (int) $user['id'] : '', 'kind' => (string) $r->query('kind', '')];
        return $this->view('reports/list', [
            'title' => 'Laporan bimbingan', 'nav' => 'laporan', 'rows' => ReportRepository::search($f, (int) $user['department_id']),
            'filters' => $f, 'mine' => $mine, 'base' => '/department/reports', 'departments' => [],
        ]);
    }

    public function hrIndex(Request $r): Response
    {
        PlacementService::sync();
        $f = ['status' => (string) $r->query('status', ''), 'q' => (string) $r->query('q', ''), 'placement_id' => $r->query('placement_id', ''),
              'department_id' => $r->query('department_id', ''), 'kind' => (string) $r->query('kind', '')];
        $rows = ReportRepository::search($f);
        $all = ReportRepository::search([]);
        $stats = ['submitted' => 0, 'revision_requested' => 0, 'overdue' => 0, 'late' => 0, 'approved' => 0];
        foreach ($all as $a) {
            $d = ReportService::display($a);
            $stats[$a['status']] = ($stats[$a['status']] ?? 0) + 1;
            $stats['overdue'] += $d['overdue'] ? 1 : 0;
            $stats['late'] += $d['late'] ? 1 : 0;
        }
        return $this->view('reports/list', [
            'title' => 'Monitoring laporan', 'nav' => 'monitoring', 'rows' => $rows, 'filters' => $f, 'mine' => false,
            'base' => '/hr/reports', 'departments' => DepartmentRepository::all(), 'stats' => $stats,
        ]);
    }

    public function show(Request $r, int $id): Response
    {
        return $this->render($id, [], [], null);
    }

    private function render(int $id, array $errors, array $old, ?string $openForm, int $status = 200): Response
    {
        $user = $this->user();
        $a = ReportRepository::find($id);
        if ($a === null || !ReportService::canView($user, $a)) {
            throw HttpException::notFound('Laporan tidak ditemukan.');
        }
        $revisions = ReportRepository::revisions($id);
        if ($user['role'] !== 'participant') {
            $revisions = array_values(array_filter($revisions, static fn ($rv) => $rv['submitted_at'] !== null));
        }
        $weeks = ReportRepository::forPlacement((int) $a['placement_id'], 'weekly');
        return $this->view('reports/show', [
            'title' => $a['kind'] === 'final' ? 'Laporan akhir' : 'Laporan minggu ke-' . $a['week_index'],
            'nav' => match ($user['role']) { 'hr' => 'monitoring', 'department' => 'laporan', default => $a['kind'] === 'final' ? 'laporan-akhir' : 'laporan' },
            'a' => $a, 'role' => $user['role'], 'isOwner' => $user['role'] === 'participant',
            'isSupervisor' => ReportService::isSupervisor($user, $a), 'display' => ReportService::display($a),
            'revisions' => $revisions, 'draft' => $user['role'] === 'participant' ? (array_values(array_filter($revisions, static fn ($rv) => $rv['submitted_at'] === null))[0] ?? null) : null,
            'submitted' => $a['submitted_revision_id'] ? ReportRepository::revision((int) $a['submitted_revision_id']) : null,
            'comments' => ReportRepository::comments($id), 'weeks' => $weeks,
            'errors' => $errors, 'old' => $old, 'openForm' => $openForm,
        ], $status);
    }

    private function act(int $id, string $form, array $in, callable $fn, string $ok): Response
    {
        $user = $this->user();
        $a = ReportRepository::find($id);
        if ($a === null || !ReportService::canView($user, $a)) {
            throw HttpException::notFound('Laporan tidak ditemukan.');
        }
        try {
            $fn($user);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $in, $form, 422);
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/reports/{$id}");
        }
        Flash::success($ok);
        return $this->redirect("/reports/{$id}");
    }

    public function draft(Request $r, int $id): Response
    {
        $in = ['summary' => (string) $r->input('summary', ''), 'expected_version' => (string) $r->input('expected_version', '')];
        $file = $r->file('file');
        $submitNow = $r->input('then') === 'submit';
        return $this->act($id, 'draft', $in, function (array $u) use ($id, $in, $file, $submitNow, $r): void {
            ReportService::saveDraft($u, $id, $in, $file);
            if ($submitNow) {
                $a = ReportRepository::find($id);
                ReportService::submit($u, $id, ['expected_version' => (string) $a['version'], 'operation_key' => (string) $r->input('operation_key', '')]);
            }
        }, $submitNow ? 'Laporan dikirim ke pembimbing.' : 'Draf laporan disimpan.');
    }

    public function submit(Request $r, int $id): Response
    {
        $in = ['expected_version' => (string) $r->input('expected_version', ''), 'operation_key' => (string) $r->input('operation_key', '')];
        return $this->act($id, 'draft', $in, static fn (array $u) => ReportService::submit($u, $id, $in), 'Laporan dikirim ke pembimbing.');
    }

    public function review(Request $r, int $id): Response
    {
        $in = ['decision' => (string) $r->input('decision', ''), 'public_reason' => (string) $r->input('public_reason', ''),
               'submitted_revision_id' => (string) $r->input('submitted_revision_id', ''), 'expected_version' => (string) $r->input('expected_version', ''),
               'operation_key' => (string) $r->input('operation_key', '')];
        return $this->act($id, 'review', $in, static fn (array $u) => ReportService::review($u, $id, $in),
            $in['decision'] === 'approved' ? 'Laporan disetujui.' : 'Permintaan revisi terkirim ke peserta.');
    }

    public function reopen(Request $r, int $id): Response
    {
        $in = ['reason' => (string) $r->input('reason', ''), 'expected_version' => (string) $r->input('expected_version', '')];
        return $this->act($id, 'reopen', $in, static fn (array $u) => ReportService::reopen($u, $id, $in), 'Laporan dibuka kembali untuk revisi.');
    }

    public function comment(Request $r, int $id): Response
    {
        $in = ['body' => (string) $r->input('body', ''), 'operation_key' => (string) $r->input('operation_key', '')];
        return $this->act($id, 'comment', $in, static fn (array $u) => ReportService::comment($u, $id, $in), 'Komentar terkirim.');
    }
}
