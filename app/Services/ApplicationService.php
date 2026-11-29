<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/**
 * Lamaran & berkas (docs/02 BR-01…BR-08, docs/08 §4).
 * Semua perubahan status lewat service ini, dalam transaksi, dengan expected_version.
 */
final class ApplicationService
{
    public const EDUCATION_LEVELS = ['SMK', 'D3', 'D4', 'S1', 'S2'];

    /** Validasi data diri + departemen + periode dari form langkah 1–2. */
    private static function validateDraft(array $input, bool $requireAll): Validator
    {
        $v = new Validator($input);
        $v->required('name', 'Nama wajib diisi.')->length('name', 2, 150, 'Nama 2–150 karakter.');
        if ($requireAll) {
            $v->required('phone', 'No. HP wajib diisi.')
              ->required('institution', 'Kampus wajib diisi.')
              ->required('study_program', 'Program studi wajib diisi.')
              ->required('education_level', 'Pilih jenjang pendidikan.');
        }
        $v->regex('phone', '/^[0-9+\-\s().]{8,30}$/', 'No. HP tidak valid.')
          ->length('institution', 2, 180, 'Nama kampus terlalu panjang.')
          ->length('study_program', 2, 150, 'Program studi terlalu panjang.')
          ->length('motivation', 0, 1000, 'Motivasi maksimal 1.000 karakter.');
        if ($v->value('education_level') !== '') {
            $v->in('education_level', self::EDUCATION_LEVELS, 'Pilih jenjang pendidikan.');
        }
        $v->required('department_id', 'Pilih departemen tujuan.')
          ->required('proposed_start_date', 'Tanggal mulai wajib diisi.')
          ->date('proposed_start_date', 'Tanggal mulai tidak valid.')
          ->required('proposed_end_date', 'Tanggal selesai wajib diisi.')
          ->date('proposed_end_date', 'Tanggal selesai tidak valid.');

        $start = $v->value('proposed_start_date');
        $end = $v->value('proposed_end_date');
        if ($v->errors() === [] || (!isset($v->errors()['proposed_start_date']) && !isset($v->errors()['proposed_end_date']))) {
            if ($start !== '' && $end !== '') {
                $v->check($end > $start, 'proposed_end_date', 'Tanggal selesai harus setelah tanggal mulai.');
                if ($end > $start) {
                    $v->check(
                        DatePeriodService::meetsMinimum($start, $end),
                        'proposed_end_date',
                        'Durasi minimal 3 bulan kalender. Tanggal selesai paling cepat ' . fmt_date(DatePeriodService::minimumEndDate($start)) . '.'
                    );
                }
                $v->check($start >= Clock::todayLocal(), 'proposed_start_date', 'Tanggal mulai tidak boleh sebelum hari ini.');
            }
        }
        $dept = DepartmentRepository::find((int) $v->value('department_id'));
        $v->check($v->value('department_id') === '' || ($dept !== null && (int) $dept['is_active'] === 1), 'department_id', 'Departemen tidak tersedia.');
        return $v;
    }

    private static function saveProfile(array $user, Validator $v): void
    {
        if ($v->value('name') !== $user['name']) {
            UserRepository::updateName((int) $user['id'], $v->value('name'));
        }
        ProfileRepository::upsert((int) $user['id'], [
            'phone'           => $v->value('phone'),
            'institution'     => $v->value('institution'),
            'study_program'   => $v->value('study_program'),
            'education_level' => $v->value('education_level'),
        ]);
    }

    /** POST /participant/applications — buat draf (satu lamaran aktif per peserta, BR-01). */
    public static function createDraft(array $user, array $input): int
    {
        $v = self::validateDraft($input, false);
        $v->validate();

        return Db::transaction(static function () use ($user, $v): int {
            UserRepository::lock((int) $user['id']);
            if (ApplicationRepository::activeForParticipant((int) $user['id']) !== null) {
                throw HttpException::conflict('DUPLICATE_APPLICATION', 'Kamu sudah memiliki lamaran aktif.');
            }
            if (\App\Repositories\PlacementRepository::participantEverStarted((int) $user['id'])) {
                throw HttpException::conflict('ALREADY_INTERNED', 'Kamu sudah pernah menjalani magang. Pengajuan baru belum didukung; hubungi HR.');
            }
            self::saveProfile($user, $v);
            $tmp = 'TMP-' . bin2hex(random_bytes(8));
            $id = Db::insert(
                'INSERT INTO applications (public_number, participant_id, department_id, status, proposed_start_date, proposed_end_date, motivation, created_at, updated_at)
                 VALUES (?, ?, ?, \'draft\', ?, ?, ?, ?, ?)',
                [$tmp, $user['id'], (int) $v->value('department_id'), $v->value('proposed_start_date'), $v->value('proposed_end_date'), $v->value('motivation') ?: null, Clock::nowDb(), Clock::nowDb()]
            );
            $number = sprintf('MAG-%s-%04d', substr(Clock::todayLocal(), 0, 4), $id);
            Db::exec('UPDATE applications SET public_number = ? WHERE id = ?', [$number, $id]);
            AuditService::record((int) $user['id'], 'application.draft_created', 'application', $id, null, ['status' => 'draft']);
            return $id;
        });
    }

    /** POST /participant/applications/{id}/draft — simpan data diri & periode. */
    public static function saveDraft(array $user, int $id, array $input, int $expectedVersion): void
    {
        $v = self::validateDraft($input, false);
        $v->validate();

        Db::transaction(static function () use ($user, $id, $v, $expectedVersion): void {
            UserRepository::lock((int) $user['id']);
            $app = self::lockEditable($user, $id, $expectedVersion);
            $dept = (int) $v->value('department_id');
            if ((int) $app['current_submission_version'] > 0 && $dept !== (int) $app['department_id']) {
                throw new ValidationException(['department_id' => 'Departemen tidak dapat diganti setelah lamaran pertama dikirim.']);
            }
            self::saveProfile($user, $v);
            Db::exec(
                'UPDATE applications SET department_id = ?, proposed_start_date = ?, proposed_end_date = ?, motivation = ?, version = version + 1 WHERE id = ?',
                [$dept, $v->value('proposed_start_date'), $v->value('proposed_end_date'), $v->value('motivation') ?: null, $id]
            );
        });
    }

    /** Versi tujuan upload: 0 untuk draf pertama, N+1 untuk revisi. */
    public static function draftVersion(array $app): int
    {
        $n = (int) $app['current_submission_version'];
        return $n === 0 ? 0 : $n + 1;
    }

    /** POST /participant/applications/{id}/documents — satu file per aksi, ke versi draf. */
    public static function uploadDocument(array $user, int $id, int $requirementId, ?array $upload, int $expectedVersion): void
    {
        $app = ApplicationRepository::find($id);
        if ($app === null || !ApplicationPolicy::canView($user, $app)) {
            throw HttpException::notFound();
        }
        $requirement = null;
        foreach (DocumentRepository::requirementsFor($app) as $r) {
            if ((int) $r['id'] === $requirementId) {
                $requirement = $r;
            }
        }
        if ($requirement === null) {
            throw new ValidationException(['requirement_id' => 'Jenis berkas tidak dikenal.']);
        }
        // File ditulis ke area privat dulu; relasi dicatat dalam transaksi (docs/07 §7).
        $fileId = FileService::storeUploadedPdf($upload, (int) $user['id'], 'file_' . $requirementId, (int) $requirement['max_size_bytes']);

        Db::transaction(static function () use ($user, $id, $requirementId, $fileId, $expectedVersion): void {
            $app = self::lockEditable($user, $id, $expectedVersion);
            DocumentRepository::putDraft($id, $requirementId, self::draftVersion($app), $fileId, (int) $user['id']);
            Db::exec('UPDATE applications SET version = version + 1 WHERE id = ?', [$id]);
        });
    }

    /** POST /participant/applications/{id}/submit — kirim (pertama atau revisi). */
    public static function submit(array $user, int $id, int $expectedVersion, string $operationKey): void
    {
        Db::transaction(static function () use ($user, $id, $expectedVersion, $operationKey): void {
            UserRepository::lock((int) $user['id']);
            OperationService::once((int) $user['id'], 'application.submit', $operationKey, ['application_id' => $id], static function () use ($user, $id, $expectedVersion): array {
                $app = self::lockEditable($user, $id, $expectedVersion);
                $fresh = UserRepository::find((int) $user['id']);
                $profile = ProfileRepository::find((int) $user['id']);

                $errors = [];
                foreach (ProfileRepository::missingFields($profile) as $field => $label) {
                    $errors[$field] = "{$label} wajib diisi sebelum mengirim.";
                }
                if (!DatePeriodService::meetsMinimum($app['proposed_start_date'], $app['proposed_end_date'])) {
                    $errors['proposed_end_date'] = 'Durasi minimal 3 bulan kalender.';
                }
                if ($app['proposed_start_date'] < Clock::todayLocal()) {
                    $errors['proposed_start_date'] = 'Tanggal mulai sudah lewat. Perbarui periode magang.';
                }
                $dept = DepartmentRepository::find((int) $app['department_id']);
                if ($dept === null || !(int) $dept['is_active']) {
                    $errors['department_id'] = 'Departemen tidak tersedia.';
                }

                $current = (int) $app['current_submission_version'];
                $newVersion = $current + 1;
                if ($current === 0) {
                    if (DocumentRepository::snapshots($id) === []) {
                        DocumentRepository::snapshotRequirements($id);
                    }
                    DocumentRepository::promoteFirstDraft($id);
                } else {
                    DocumentRepository::carryForward($id, $current, $newVersion);
                }
                $docs = DocumentRepository::forVersion($id, $newVersion);
                foreach (DocumentRepository::snapshots($id) as $req) {
                    if ((int) $req['is_required'] === 1 && !isset($docs[(int) $req['requirement_id']])) {
                        $errors['file_' . $req['requirement_id']] = $req['label'] . ' wajib diunggah.';
                    }
                }
                if ($errors !== []) {
                    throw new ValidationException($errors, 'Lamaran belum lengkap. Periksa isian yang ditandai.');
                }

                $now = Clock::nowDb();
                Db::insert(
                    'INSERT INTO application_submissions (application_id, submission_version, profile_snapshot, proposed_period_snapshot, submitted_at, submitted_by)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $id,
                        $newVersion,
                        json_encode([
                            'name' => $fresh['name'], 'email' => $fresh['email'], 'phone' => $profile['phone'],
                            'institution' => $profile['institution'], 'study_program' => $profile['study_program'],
                            'education_level' => $profile['education_level'],
                        ], JSON_UNESCAPED_UNICODE),
                        json_encode(['start' => $app['proposed_start_date'], 'end' => $app['proposed_end_date'], 'department_id' => (int) $app['department_id']]),
                        $now,
                        $user['id'],
                    ]
                );
                Db::exec(
                    "UPDATE applications SET status = 'submitted', current_submission_version = ?, submitted_at = COALESCE(submitted_at, ?), version = version + 1 WHERE id = ?",
                    [$newVersion, $now, $id]
                );
                ReviewRepository::createPending($id, 'document', $newVersion);

                AuditService::record((int) $user['id'], 'application.submitted', 'application', $id, ['status' => $app['status']], ['status' => 'submitted', 'submission_version' => $newVersion]);
                $label = $newVersion === 1 ? 'Lamaran baru' : 'Berkas revisi (versi ' . $newVersion . ')';
                NotificationService::send(
                    NotificationService::reviewersOf($app),
                    "application:{$id}:submitted:v{$newVersion}",
                    'review_needed',
                    $label . ' menunggu pemeriksaan',
                    $label . ' ' . $app['public_number'] . ' dari ' . $fresh['name'] . ' menunggu pemeriksaan berkas.',
                    'application',
                    $id
                );
                NotificationService::send(
                    [(int) $user['id']],
                    "application:{$id}:submitted-ack:v{$newVersion}",
                    'application_submitted',
                    'Lamaran berhasil dikirim',
                    'Lamaran ' . $app['public_number'] . ' (versi ' . $newVersion . ') berhasil dikirim. HR dan departemen akan meninjau berkasmu.',
                    'application',
                    $id
                );
                return ['application', $id];
            });
        });
    }

    /** POST /participant/applications/{id}/withdraw — hanya sebelum diterima & belum terminal. */
    public static function withdraw(array $user, int $id, string $reason, int $expectedVersion, string $operationKey): void
    {
        $v = new Validator(['reason' => $reason]);
        $v->required('reason', 'Alasan pembatalan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        Db::transaction(static function () use ($user, $id, $reason, $expectedVersion, $operationKey): void {
            UserRepository::lock((int) $user['id']);
            OperationService::once((int) $user['id'], 'application.withdraw', $operationKey, ['application_id' => $id], static function () use ($user, $id, $reason, $expectedVersion): array {
                $app = ApplicationRepository::lock($id);
                if ($app === null || (int) $app['participant_id'] !== (int) $user['id']) {
                    throw HttpException::notFound();
                }
                if ((int) $app['version'] !== $expectedVersion) {
                    throw HttpException::stale();
                }
                if (in_array($app['status'], ['accepted', 'rejected', 'withdrawn'], true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Lamaran ini tidak dapat dibatalkan lagi.');
                }
                Db::exec("UPDATE applications SET status = 'withdrawn', withdrawn_at = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $id]);
                AuditService::record((int) $user['id'], 'application.withdrawn', 'application', $id, ['status' => $app['status']], ['status' => 'withdrawn'], $reason);
                if ($app['status'] !== 'draft') {
                    $full = ApplicationRepository::find($id);
                    NotificationService::send(
                        NotificationService::reviewersOf($app),
                        "application:{$id}:withdrawn",
                        'application_withdrawn',
                        'Lamaran dibatalkan peserta',
                        'Lamaran ' . $app['public_number'] . ' dari ' . $full['participant_name'] . ' dibatalkan oleh peserta.',
                        'application',
                        $id
                    );
                }
                return ['application', $id];
            });
        });
    }

    /** Kunci lamaran milik peserta yang masih bisa diubah, dengan cek versi. */
    private static function lockEditable(array $user, int $id, int $expectedVersion): array
    {
        $app = ApplicationRepository::lock($id);
        if ($app === null || (int) $app['participant_id'] !== (int) $user['id']) {
            throw HttpException::notFound();
        }
        if (!in_array($app['status'], ['draft', 'revision_requested'], true)) {
            throw HttpException::conflict('INVALID_TRANSITION', 'Lamaran sedang ditinjau dan tidak dapat diubah.');
        }
        if ((int) $app['version'] !== $expectedVersion) {
            throw HttpException::stale();
        }
        return $app;
    }
}
