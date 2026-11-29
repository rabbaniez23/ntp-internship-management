<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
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

    /**
     * POST /applications/{id}/final-decision — fase final hanya approved/rejected (BR-13).
     * Dua approved → final_approved (belum memakai kuota); satu rejected → rejected.
     */
    public static function decideFinal(array $user, int $applicationId, array $input): string
    {
        $decision = (string) ($input['decision'] ?? '');
        $reason = trim((string) ($input['public_reason'] ?? ''));
        $note = trim((string) ($input['internal_note'] ?? ''));
        $v = new Validator($input);
        $v->in('decision', ['approved', 'rejected'], 'Pilih keputusan.');
        if ($decision === 'rejected') {
            $v->required('public_reason', 'Alasan wajib diisi untuk penolakan.');
        }
        $v->length('public_reason', 10, 2000, 'Alasan 10–2.000 karakter.')
          ->length('internal_note', 0, 2000, 'Catatan internal maksimal 2.000 karakter.')
          ->validate();
        $phaseVersion = (int) ($input['phase_version'] ?? 0);
        $expected = (int) ($input['expected_version'] ?? 0);

        return Db::transaction(static function () use ($user, $applicationId, $decision, $reason, $note, $phaseVersion, $expected, $input): string {
            OperationService::once((int) $user['id'], 'application.final_decision', (string) ($input['operation_key'] ?? ''),
                ['application_id' => $applicationId, 'decision' => $decision, 'phase_version' => $phaseVersion],
                static function () use ($user, $applicationId, $decision, $reason, $note, $phaseVersion, $expected): array {
                    $app = ApplicationRepository::lock($applicationId);
                    if ($app === null || !ApplicationPolicy::canView($user, $app) || !ApplicationPolicy::canReview($user, $app)) {
                        throw HttpException::notFound();
                    }
                    if ((int) $app['version'] !== $expected || (int) $app['current_final_version'] !== $phaseVersion) {
                        throw HttpException::stale();
                    }
                    if ($app['status'] !== 'awaiting_final_decision') {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Keputusan akhir hanya dapat diberikan setelah pertemuan selesai.');
                    }
                    $role = ApplicationPolicy::reviewerRole($user);
                    $review = ReviewRepository::lockFor($applicationId, 'final', $phaseVersion, $role);
                    if ($review === null || $review['decision'] !== 'pending') {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Keputusan akhir untuk pihak ini sudah diberikan.');
                    }
                    ReviewRepository::decide((int) $review['id'], $decision, (int) $user['id'], $reason !== '' ? $reason : null, $note !== '' ? $note : null);
                    $d = ReviewRepository::decisions($applicationId, 'final', $phaseVersion);
                    $new = in_array('rejected', $d, true) ? 'rejected'
                        : ((($d['hr'] ?? '') === 'approved' && ($d['department'] ?? '') === 'approved') ? 'final_approved' : 'awaiting_final_decision');
                    if ($new === 'rejected') {
                        Db::exec("UPDATE applications SET status = 'rejected', rejected_at = ?, rejected_by = ?, public_rejection_reason = ?, version = version + 1 WHERE id = ?",
                            [Clock::nowDb(), $user['id'], $reason, $applicationId]);
                    } else {
                        Db::exec('UPDATE applications SET status = ?, version = version + 1 WHERE id = ?', [$new, $applicationId]);
                    }
                    AuditService::record((int) $user['id'], 'application.final_decision', 'application', $applicationId, ['status' => $app['status']],
                        ['status' => $new, 'reviewer_role' => $role, 'decision' => $decision, 'phase_version' => $phaseVersion], $reason !== '' ? $reason : null);

                    $full = ApplicationRepository::find($applicationId);
                    $num = $full['public_number'];
                    $who = $role === 'hr' ? 'HR' : 'Departemen';
                    if ($new === 'rejected') {
                        NotificationService::send([(int) $app['participant_id']], "application:{$applicationId}:final-rejected", 'application_rejected', 'Hasil seleksi: belum dapat diterima',
                            "{$who} memutuskan lamaran {$num} tidak dilanjutkan. Alasan: {$reason}", 'application', $applicationId);
                    } elseif ($new === 'final_approved') {
                        NotificationService::send([(int) $app['participant_id']], "application:{$applicationId}:final-approved:v{$phaseVersion}", 'document_approved', 'Selamat, kamu lolos seleksi',
                            "HR dan departemen menyetujui lamaran {$num}. HR akan menetapkan penempatan dan periode magang.", 'application', $applicationId);
                        NotificationService::send(UserRepository::activeIds('hr'), "application:{$applicationId}:ready-placement:v{$phaseVersion}", 'document_approved',
                            'Kandidat lolos seleksi', "{$full['participant_name']} ({$num}) lolos seleksi dan siap disahkan penempatannya.", 'application', $applicationId);
                    }
                    return ['status', null];
                }
            );
            return (string) ApplicationRepository::find($applicationId)['status'];
        });
    }

    /**
     * POST /hr/applications/{id}/reject-before-placement — penghentian administratif HR (BR-12),
     * sebelum accepted. Tidak menimpa review historis; rapat terjadwal ikut dibatalkan.
     */
    public static function rejectBeforePlacement(array $hr, int $applicationId, array $input): void
    {
        if ($hr['role'] !== 'hr') {
            throw HttpException::forbidden();
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $applicationId, $input, $reason): void {
            OperationService::once((int) $hr['id'], 'application.reject_before_placement', (string) ($input['operation_key'] ?? ''), ['application_id' => $applicationId],
                static function () use ($hr, $applicationId, $input, $reason): array {
                    $app = ApplicationRepository::lock($applicationId);
                    if ($app === null || $app['status'] === 'draft') {
                        throw HttpException::notFound();
                    }
                    if ((int) $app['version'] !== (int) ($input['expected_version'] ?? -1)) {
                        throw HttpException::stale();
                    }
                    if (in_array($app['status'], ['accepted', 'rejected', 'withdrawn'], true)) {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Lamaran ini sudah final. Untuk peserta yang diterima gunakan pembatalan penempatan.');
                    }
                    $m = MeetingRepository::scheduledForApplication($applicationId);
                    if ($m !== null) {
                        Db::exec("UPDATE meetings SET status = 'cancelled', updated_at = ? WHERE id = ?", [Clock::nowDb(), $m['id']]);
                        AuditService::record((int) $hr['id'], 'meeting.cancelled', 'meeting', (int) $m['id'], ['status' => 'scheduled'], ['status' => 'cancelled'], $reason);
                    }
                    Db::exec("UPDATE applications SET status = 'rejected', rejected_at = ?, rejected_by = ?, public_rejection_reason = ?, version = version + 1 WHERE id = ?",
                        [Clock::nowDb(), $hr['id'], $reason, $applicationId]);
                    AuditService::record((int) $hr['id'], 'application.rejected_by_hr', 'application', $applicationId, ['status' => $app['status']], ['status' => 'rejected'], $reason);
                    NotificationService::send([(int) $app['participant_id']], "application:{$applicationId}:hr-stopped", 'application_rejected', 'Lamaran tidak dapat dilanjutkan',
                        'HR menghentikan proses seleksi lamaran ' . $app['public_number'] . '. Alasan: ' . $reason, 'application', $applicationId);
                    return ['application', $applicationId];
                });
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
