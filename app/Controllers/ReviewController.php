<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\QuotaRepository;
use App\Repositories\ReviewRepository;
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

    private function render(int $id, array $errors, array $old, int $status = 200): Response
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
        ], $status);
    }
}
