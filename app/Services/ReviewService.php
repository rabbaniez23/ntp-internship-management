<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\ReviewRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;

/**
 * Keputusan berkas HR & departemen (docs/02 BR-04…BR-08):
 *  - keduanya approved pada versi aktif → document_approved
 *  - salah satu rejected → rejected (terminal)
 *  - ada revision_requested tanpa rejection → revision_requested
 *  - selebihnya → under_review
 * Selama revision_requested, reviewer yang masih pending hanya boleh menolak (BR-06).
 */
final class ReviewService
{
    public const DECISIONS = ['approved', 'revision_requested', 'rejected'];

    public static function decideDocument(array $user, int $applicationId, array $input): string
    {
        $decision = (string) ($input['decision'] ?? '');
        $reason = trim((string) ($input['public_reason'] ?? ''));
        $note = trim((string) ($input['internal_note'] ?? ''));

        $v = new Validator($input);
        $v->in('decision', self::DECISIONS, 'Pilih keputusan.');
        if ($decision !== 'approved') {
            $v->required('public_reason', 'Alasan wajib diisi untuk revisi atau penolakan.');
        }
        $v->length('public_reason', 10, 2000, 'Alasan 10–2.000 karakter.')
          ->length('internal_note', 0, 2000, 'Catatan internal maksimal 2.000 karakter.')
          ->validate();

        $phaseVersion = (int) ($input['phase_version'] ?? 0);
        $expectedVersion = (int) ($input['expected_version'] ?? 0);
        $operationKey = (string) ($input['operation_key'] ?? '');

        return Db::transaction(static function () use ($user, $applicationId, $decision, $reason, $note, $phaseVersion, $expectedVersion, $operationKey): string {
            $result = OperationService::once(
                (int) $user['id'],
                'application.document_decision',
                $operationKey,
                ['application_id' => $applicationId, 'decision' => $decision, 'phase_version' => $phaseVersion],
                static function () use ($user, $applicationId, $decision, $reason, $note, $phaseVersion, $expectedVersion): array {
                    $app = ApplicationRepository::lock($applicationId);
                    if ($app === null || !ApplicationPolicy::canView($user, $app) || !ApplicationPolicy::canReview($user, $app)) {
                        throw HttpException::notFound();
                    }
                    if ((int) $app['version'] !== $expectedVersion || (int) $app['current_submission_version'] !== $phaseVersion) {
                        throw HttpException::stale();
                    }
                    if (!in_array($app['status'], ['submitted', 'under_review', 'revision_requested'], true)) {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Lamaran ini tidak sedang dalam tahap pemeriksaan berkas.');
                    }
                    if ($app['status'] === 'revision_requested' && $decision !== 'rejected') {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Menunggu peserta mengirim berkas revisi. Saat ini hanya penolakan yang dapat diberikan.');
                    }

                    $role = ApplicationPolicy::reviewerRole($user);
                    $review = ReviewRepository::lockFor($applicationId, 'document', $phaseVersion, $role);
                    if ($review === null) {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Review untuk versi ini tidak ditemukan.');
                    }
                    if ($review['decision'] !== 'pending') {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Keputusan untuk versi berkas ini sudah diberikan.');
                    }

                    ReviewRepository::decide((int) $review['id'], $decision, (int) $user['id'], $reason !== '' ? $reason : null, $note !== '' ? $note : null);

                    $decisions = ReviewRepository::decisions($applicationId, 'document', $phaseVersion);
                    $newStatus = self::derive($decisions);
                    $now = Clock::nowDb();
                    if ($newStatus === 'rejected') {
                        Db::exec(
                            "UPDATE applications SET status = 'rejected', rejected_at = ?, rejected_by = ?, public_rejection_reason = ?, version = version + 1 WHERE id = ?",
                            [$now, $user['id'], $reason, $applicationId]
                        );
                    } else {
                        Db::exec('UPDATE applications SET status = ?, version = version + 1 WHERE id = ?', [$newStatus, $applicationId]);
                    }

                    AuditService::record(
                        (int) $user['id'],
                        'application.document_decision',
                        'application',
                        $applicationId,
                        ['status' => $app['status']],
                        ['status' => $newStatus, 'reviewer_role' => $role, 'decision' => $decision, 'phase_version' => $phaseVersion],
                        $reason !== '' ? $reason : null
                    );
                    self::notify($app, $role, $decision, $newStatus, $reason, $phaseVersion);
                    return ['status', null];
                }
            );
            if ($result['replayed']) {
                return (string) (ApplicationRepository::find($applicationId)['status'] ?? '');
            }
            return (string) ApplicationRepository::find($applicationId)['status'];
        });
    }

    /** Status lamaran dari keputusan dua pihak pada versi aktif. */
    public static function derive(array $decisions): string
    {
        $values = array_values($decisions);
        if (in_array('rejected', $values, true)) {
            return 'rejected';
        }
        if (($decisions['hr'] ?? '') === 'approved' && ($decisions['department'] ?? '') === 'approved') {
            return 'document_approved';
        }
        if (in_array('revision_requested', $values, true)) {
            return 'revision_requested';
        }
        return 'under_review';
    }

    private static function notify(array $app, string $role, string $decision, string $newStatus, string $reason, int $version): void
    {
        $id = (int) $app['id'];
        $who = $role === 'hr' ? 'HR' : 'Departemen';
        $participant = [(int) $app['participant_id']];
        $num = $app['public_number'];

        if ($newStatus === 'rejected') {
            NotificationService::send($participant, "application:{$id}:rejected", 'application_rejected', 'Lamaran tidak dapat dilanjutkan',
                "{$who} menolak lamaran {$num}. Alasan: {$reason}", 'application', $id);
            return;
        }
        if ($newStatus === 'document_approved') {
            NotificationService::send($participant, "application:{$id}:document-approved:v{$version}", 'document_approved', 'Berkas disetujui HR & departemen',
                "Berkas lamaran {$num} versi {$version} disetujui. Tahap berikutnya adalah pertemuan.", 'application', $id);
            NotificationService::send(\App\Repositories\UserRepository::activeIds('hr'), "application:{$id}:ready-meeting:v{$version}", 'document_approved',
                'Lamaran siap dijadwalkan pertemuan', "Berkas lamaran {$num} disetujui kedua pihak dan siap dijadwalkan pertemuan.", 'application', $id);
            return;
        }
        if ($decision === 'revision_requested') {
            NotificationService::send($participant, "application:{$id}:revision:{$role}:v{$version}", 'review_revision', 'Berkas perlu revisi',
                "{$who} meminta revisi berkas {$num}: {$reason}", 'application', $id);
            return;
        }
        NotificationService::send($participant, "application:{$id}:approved:{$role}:v{$version}", 'review_approved', "{$who} menyetujui berkasmu",
            "{$who} menyetujui berkas lamaran {$num} versi {$version}. Menunggu keputusan pihak lainnya.", 'application', $id);
    }
}
