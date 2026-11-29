<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\QuotaRepository;
use App\Repositories\ReviewRepository;
use App\Services\ApplicationService;
use App\Services\TimelineService;
use App\Support\Db;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** Halaman & aksi peserta untuk lamaran (P-01…P-03). */
final class ParticipantController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $user = $this->user();
        \App\Services\PlacementService::sync();
        $placement = \App\Repositories\PlacementRepository::latestForParticipant((int) $user['id']);
        if ($placement && in_array($placement['status'], ['active', 'pending_completion'], true)) {
            return $this->activeDashboard($user, $placement);
        }
        $app = ApplicationRepository::latestForParticipant((int) $user['id']);
        $data = ['title' => 'Dashboard', 'nav' => 'dashboard', 'app' => $app,
                 'meeting' => $app ? \App\Repositories\MeetingRepository::scheduledForApplication((int) $app['id']) : null,
                 'placement' => $app ? \App\Repositories\PlacementRepository::forApplication((int) $app['id']) : null];
        if ($app !== null) {
            $v = (int) $app['current_submission_version'];
            $data += [
                'reviews'  => $v > 0 ? ReviewRepository::forVersion((int) $app['id'], 'document', $v) : [],
                'previous' => $v > 1 ? ReviewRepository::forVersion((int) $app['id'], 'document', $v - 1) : [],
                'timeline' => TimelineService::forApplication($app),
                'docCount' => count(DocumentRepository::forVersion((int) $app['id'], $v > 0 ? $v : 0)),
                'reqCount' => count(array_filter(DocumentRepository::requirementsFor($app), static fn ($q) => (int) $q['is_required'] === 1)),
            ];
        }
        return $this->view('participant/dashboard', $data);
    }

    /** Dashboard saat magang berjalan: tugas laporan minggu ini + progres (P-10). */
    private function activeDashboard(array $user, array $p): Response
    {
        $weeks = \App\Repositories\ReportRepository::forPlacement((int) $p['id'], 'weekly');
        $current = null;
        $todo = [];
        foreach ($weeks as $w) {
            $d = \App\Services\ReportService::display($w);
            if ($d['current']) {
                $current = $w;
            }
            if ($d['status'] === 'revision_requested' || ($d['status'] === 'draft' && $d['overdue'])) {
                $todo[] = $w;
            }
        }
        $current ??= end($weeks) ?: null;
        $lastComment = Db::one(
            'SELECT c.*, u.name AS author_name, ra.week_index, ra.kind FROM report_comments c JOIN report_assignments ra ON ra.id = c.report_assignment_id JOIN users u ON u.id = c.author_user_id
             WHERE ra.placement_id = ? AND c.author_user_id <> ? ORDER BY c.created_at DESC LIMIT 1',
            [$p['id'], $user['id']]
        );
        return $this->view('participant/dashboard-active', [
            'title' => 'Dashboard', 'nav' => 'dashboard', 'p' => $p, 'weeks' => $weeks, 'current' => $current, 'todo' => $todo,
            'final' => \App\Repositories\ReportRepository::finalFor((int) $p['id']), 'lastComment' => $lastComment,
        ]);
    }

    /** "Lamaran saya": arahkan ke lamaran terbaru atau formulir baru. */
    public function applications(Request $r): Response
    {
        $app = ApplicationRepository::latestForParticipant((int) $this->user()['id']);
        if ($app === null) {
            return $this->redirect('/participant/applications/new');
        }
        return $this->redirect($app['status'] === 'draft' ? "/participant/applications/{$app['id']}/edit" : "/participant/applications/{$app['id']}");
    }

    public function create(Request $r): Response
    {
        $user = $this->user();
        if (($active = ApplicationRepository::activeForParticipant((int) $user['id'])) !== null) {
            return $this->redirect("/participant/applications/{$active['id']}");
        }
        return $this->form($user, null, 1, [], []);
    }

    public function store(Request $r): Response
    {
        $user = $this->user();
        $input = $this->draftInput($r);
        try {
            $id = ApplicationService::createDraft($user, $input);
        } catch (ValidationException $e) {
            return $this->form($user, null, 1, $e->fields, $input, 422);
        } catch (HttpException $e) {
            Flash::error($e->getMessage());
            return $this->redirect('/participant/applications');
        }
        Flash::success('Draf tersimpan. Lanjutkan dengan mengunggah berkas.');
        return $this->redirect("/participant/applications/{$id}/edit?step=3");
    }

    public function show(Request $r, int $id): Response
    {
        $user = $this->user();
        $app = $this->ownApplication($user, $id);
        $v = (int) $app['current_submission_version'];
        $submission = $v > 0 ? Db::one('SELECT * FROM application_submissions WHERE application_id = ? AND submission_version = ?', [$id, $v]) : null;
        return $this->view('participant/application-show', [
            'title'        => 'Lamaran saya',
            'nav'          => 'lamaran',
            'app'          => $app,
            'snapshot'     => $submission ? json_decode($submission['profile_snapshot'], true) : null,
            'profile'      => ProfileRepository::find((int) $user['id']),
            'requirements' => DocumentRepository::requirementsFor($app),
            'documents'    => DocumentRepository::forVersion($id, $v),
            'history'      => DocumentRepository::history($id),
            'reviewLog'    => ReviewRepository::history($id),
            'reviews'      => $v > 0 ? ReviewRepository::forVersion($id, 'document', $v) : [],
            'previous'     => $v > 1 ? ReviewRepository::forVersion($id, 'document', $v - 1) : [],
            'canEdit'      => ApplicationPolicy::canEdit($user, $app),
            'canWithdraw'  => !in_array($app['status'], ['accepted', 'rejected', 'withdrawn'], true),
        ]);
    }

    public function edit(Request $r, int $id): Response
    {
        $user = $this->user();
        $app = $this->ownApplication($user, $id);
        if (!ApplicationPolicy::canEdit($user, $app)) {
            return $this->redirect("/participant/applications/{$id}");
        }
        $step = max(1, min(4, $r->int('step', 1)));
        return $this->form($user, $app, $step, [], []);
    }

    public function saveDraft(Request $r, int $id): Response
    {
        $user = $this->user();
        $input = $this->draftInput($r);
        try {
            ApplicationService::saveDraft($user, $id, $input, $this->expectedVersion($r));
        } catch (ValidationException $e) {
            return $this->form($user, $this->ownApplication($user, $id), 1, $e->fields, $input, 422);
        } catch (HttpException $e) {
            return $this->back($id, $e);
        }
        Flash::success('Data lamaran tersimpan.');
        return $this->redirect("/participant/applications/{$id}/edit?step=" . ($r->input('next') === 'stay' ? 1 : 3));
    }

    public function upload(Request $r, int $id): Response
    {
        $user = $this->user();
        $requirementId = $r->int('requirement_id');
        try {
            ApplicationService::uploadDocument($user, $id, $requirementId, $r->file('file'), $this->expectedVersion($r));
        } catch (ValidationException $e) {
            $fields = [];
            foreach ($e->fields as $k => $msg) {
                $fields[str_starts_with($k, 'file_') ? $k : 'file_' . $requirementId] = $msg;
            }
            return $this->form($user, $this->ownApplication($user, $id), 3, $fields, [], 422);
        } catch (HttpException $e) {
            return $this->back($id, $e, 3);
        }
        Flash::success('Berkas berhasil diunggah.');
        return $this->redirect("/participant/applications/{$id}/edit?step=3");
    }

    public function submit(Request $r, int $id): Response
    {
        $user = $this->user();
        if ($r->input('confirm') !== '1') {
            return $this->form($user, $this->ownApplication($user, $id), 4, ['confirm' => 'Centang pernyataan terlebih dahulu.'], [], 422);
        }
        try {
            ApplicationService::submit($user, $id, $this->expectedVersion($r), (string) $r->input('operation_key', ''));
        } catch (ValidationException $e) {
            return $this->form($user, $this->ownApplication($user, $id), 4, $e->fields, [], 422);
        } catch (HttpException $e) {
            if ($e->errorCode === 'INVALID_TRANSITION') {
                // Klik ganda setelah terkirim: tampilkan detail, bukan error.
                return $this->redirect("/participant/applications/{$id}");
            }
            return $this->back($id, $e, 4);
        }
        Flash::success('Lamaran terkirim. HR dan departemen akan meninjau berkasmu.');
        return $this->redirect("/participant/applications/{$id}");
    }

    public function withdraw(Request $r, int $id): Response
    {
        $user = $this->user();
        try {
            ApplicationService::withdraw($user, $id, (string) $r->input('reason', ''), $this->expectedVersion($r), (string) $r->input('operation_key', ''));
        } catch (ValidationException $e) {
            Flash::error($e->fields['reason'] ?? $e->getMessage());
            return $this->redirect("/participant/applications/{$id}");
        } catch (HttpException $e) {
            Flash::error($e->getMessage());
            return $this->redirect("/participant/applications/{$id}");
        }
        Flash::success('Lamaran dibatalkan.');
        return $this->redirect("/participant/applications/{$id}");
    }

    // ------------------------------------------------------------------

    private function ownApplication(array $user, int $id): array
    {
        $app = ApplicationRepository::find($id);
        if ($app === null || !ApplicationPolicy::canView($user, $app)) {
            throw HttpException::notFound('Lamaran tidak ditemukan.');
        }
        return $app;
    }

    private function draftInput(Request $r): array
    {
        $keys = ['name', 'phone', 'institution', 'study_program', 'education_level', 'department_id', 'proposed_start_date', 'proposed_end_date', 'motivation'];
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = (string) $r->input($k, '');
        }
        return $out;
    }

    /** Konflik/versi basi: kembali ke form dengan pesan, bukan halaman error. */
    private function back(int $id, HttpException $e, int $step = 1): Response
    {
        Flash::error($e->getMessage());
        return $this->redirect("/participant/applications/{$id}/edit?step={$step}");
    }

    private function form(array $user, ?array $app, int $step, array $errors, array $old, int $status = 200): Response
    {
        $profile = ProfileRepository::find((int) $user['id']);
        $data = [
            'title'        => 'Form lamaran',
            'nav'          => 'lamaran',
            'app'          => $app,
            'step'         => $step,
            'errors'       => $errors,
            'old'          => $old,
            'user'         => $user,
            'profile'      => $profile,
            'departments'  => DepartmentRepository::active(),
            'quotaYear'    => QuotaRepository::defaultYear(),
            'levels'       => ApplicationService::EDUCATION_LEVELS,
        ];
        if ($app !== null) {
            $v = (int) $app['current_submission_version'];
            $draftV = ApplicationService::draftVersion($app);
            $data += [
                'requirements' => DocumentRepository::requirementsFor($app),
                'draftDocs'    => DocumentRepository::forVersion((int) $app['id'], $draftV),
                'currentDocs'  => $v > 0 ? DocumentRepository::forVersion((int) $app['id'], $v) : [],
                'revisionNotes'=> $app['status'] === 'revision_requested' ? array_filter(ReviewRepository::forVersion((int) $app['id'], 'document', $v), static fn ($rv) => $rv['decision'] === 'revision_requested') : [],
            ];
        }
        $remaining = [];
        if ($data['quotaYear'] !== null) {
            foreach (QuotaRepository::departments((int) $data['quotaYear']) as $q) {
                $remaining[(int) $q['department_id']] = (int) $q['remaining'];
            }
        }
        $data['remaining'] = $remaining;
        return $this->view('participant/application-form', $data, $status);
    }
}
