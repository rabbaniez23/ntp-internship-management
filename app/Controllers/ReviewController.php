<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\QuotaRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Services\MeetingService;
use App\Services\ReviewService;
use App\Services\TimelineService;
use App\Support\Db;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** H-03 / D-02: detail kandidat & keputusan berkas untuk HR dan departemen. */
final class ReviewController extends Controller
{
    public function show(Request $r, int $id): Response
    {
        return $this->render($id, [], []);
    }

    public function decideDocument(Request $r, int $id): Response
    {
        $user = $this->user();
        $input = [
            'decision'         => (string) $r->input('decision', ''),
            'public_reason'    => (string) $r->input('public_reason', ''),
            'internal_note'    => (string) $r->input('internal_note', ''),
            'phase_version'    => (string) $r->input('phase_version', ''),
            'expected_version' => (string) $r->input('expected_version', ''),
            'operation_key'    => (string) $r->input('operation_key', ''),
        ];
        try {
            $status = ReviewService::decideDocument($user, $id, $input);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $input, 422);
        } catch (HttpException $e) {
            if ($e->status === 404) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/applications/{$id}");
        }
        Flash::success(match ($input['decision']) {
            'approved'           => $status === 'document_approved' ? 'Berkas disetujui. Kedua pihak sudah setuju — lamaran siap dijadwalkan pertemuan.' : 'Berkas disetujui. Menunggu keputusan pihak lainnya.',
            'revision_requested' => 'Permintaan revisi dikirim ke peserta.',
            default              => 'Lamaran ditolak. Peserta menerima notifikasi beserta alasannya.',
        });
        return $this->redirect("/applications/{$id}");
    }

    /** POST /hr/applications/{id}/meetings */
    public function scheduleMeeting(Request $r, int $id): Response
    {
        $in = MeetingController::scheduleInput($r);
        try {
            $mid = MeetingService::schedule($this->user(), $id, $in);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $in, 422, 'schedule');
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/applications/{$id}");
        }
        Flash::success('Pertemuan dijadwalkan. Undangan dikirim ke peserta dan departemen.');
        return $this->redirect("/meetings/{$mid}");
    }

    /** POST /applications/{id}/final-decision */
    public function decideFinal(Request $r, int $id): Response
    {
        $input = [
            'decision'         => (string) $r->input('decision', ''),
            'public_reason'    => (string) $r->input('public_reason', ''),
            'internal_note'    => (string) $r->input('internal_note', ''),
            'phase_version'    => (string) $r->input('phase_version', ''),
            'expected_version' => (string) $r->input('expected_version', ''),
            'operation_key'    => (string) $r->input('operation_key', ''),
        ];
        try {
            $status = ReviewService::decideFinal($this->user(), $id, $input);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $input, 422, 'final');
        } catch (HttpException $e) {
            if ($e->status === 404) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/applications/{$id}");
        }
        Flash::success(match ($status) {
            'final_approved' => 'Keputusan tersimpan. Kandidat lolos seleksi dan siap disahkan penempatannya.',
            'rejected'       => 'Keputusan tersimpan. Lamaran ditolak dan peserta menerima notifikasi.',
            default          => 'Keputusan tersimpan. Menunggu keputusan pihak lainnya.',
        });
        return $this->redirect("/applications/{$id}");
    }

    /** POST /hr/applications/{id}/reject-before-placement */
    public function rejectBeforePlacement(Request $r, int $id): Response
    {
        $input = ['reason' => (string) $r->input('reason', ''), 'expected_version' => (string) $r->input('expected_version', ''), 'operation_key' => (string) $r->input('operation_key', '')];
        try {
            ReviewService::rejectBeforePlacement($this->user(), $id, $input);
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $input, 422, 'stop');
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/applications/{$id}");
        }
        Flash::success('Proses seleksi dihentikan. Peserta menerima notifikasi beserta alasannya.');
        return $this->redirect("/applications/{$id}");
    }

    private function render(int $id, array $errors, array $old, int $status = 200, ?string $openForm = null): Response
    {
        $user = $this->user();
        $app = ApplicationRepository::find($id);
        if ($app === null || !ApplicationPolicy::canView($user, $app)) {
            throw HttpException::notFound('Lamaran tidak ditemukan.');
        }
        $v = (int) $app['current_submission_version'];
        $role = ApplicationPolicy::reviewerRole($user);
        $reviews = ReviewRepository::forVersion($id, 'document', $v);
        $mine = $reviews[$role] ?? null;
        $submission = Db::one('SELECT * FROM application_submissions WHERE application_id = ? AND submission_version = ?', [$id, $v]);
        $year = (int) substr((string) $app['proposed_start_date'], 0, 4);

        return $this->view('review/show', [
            'title'      => 'Detail kandidat',
            'nav'        => $user['role'] === 'hr' ? 'lamaran' : 'kandidat',
            'backUrl'    => $user['role'] === 'hr' ? '/hr/applications' : '/department/applications',
            'app'        => $app,
            'snapshot'   => $submission ? json_decode($submission['profile_snapshot'], true) : [],
            'requirements' => DocumentRepository::requirementsFor($app),
            'documents'  => DocumentRepository::forVersion($id, $v),
            'history'    => DocumentRepository::history($id),
            'reviews'    => $reviews,
            'previous'   => $v > 1 ? ReviewRepository::forVersion($id, 'document', $v - 1) : [],
            'notes'      => array_values(array_filter(ReviewRepository::history($id), static fn ($rv) => !empty($rv['internal_note']))),
            'timeline'   => TimelineService::forApplication($app),
            'myRole'     => $role,
            'myReview'   => $mine,
            'canDecide'  => ApplicationPolicy::canReview($user, $app) && $mine !== null && $mine['decision'] === 'pending'
                            && in_array($app['status'], ['submitted', 'under_review', 'revision_requested'], true),
            'onlyReject' => $app['status'] === 'revision_requested',
            'quotaYear'  => $year,
            'deptQuota'  => QuotaRepository::department($year, (int) $app['department_id']),
            'annual'     => QuotaRepository::annual($year),
            'errors'     => $errors,
            'old'        => $old,
            'openForm'   => $openForm,
            'isHr'       => $user['role'] === 'hr',
            'meeting'    => MeetingRepository::scheduledForApplication($id),
            'meetings'   => MeetingRepository::forApplication($id),
            'hrUsers'    => UserRepository::activeList('hr'),
            'deptUsers'  => UserRepository::activeList('department', (int) $app['department_id']),
            'finalVersion' => (int) ($app['current_final_version'] ?? 0),
            'finalReviews' => $fv = ((int) ($app['current_final_version'] ?? 0) > 0 ? ReviewRepository::forVersion($id, 'final', (int) $app['current_final_version']) : []),
            'canFinal'   => $app['status'] === 'awaiting_final_decision' && ApplicationPolicy::canReview($user, $app) && (($fv[$role]['decision'] ?? '') === 'pending'),
        ] + $this->placementData($user, $app), $status);
    }

    /** Data penempatan untuk panel HR (fase 4). */
    private function placementData(array $user, array $app): array
    {
        return ['placement' => \App\Repositories\PlacementRepository::forApplication((int) $app['id'])];
    }
}
