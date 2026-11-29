<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\MeetingPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/**
 * Pertemuan seleksi (BR-09…BR-12, docs/08 §6).
 * Waktu diinput lokal (Asia/Jakarta) lalu disimpan UTC. Setiap perubahan jadwal menaikkan versi
 * dan membuat baris peserta rapat baru dengan respons pending.
 */
final class MeetingService
{
    public const MODES = ['online', 'onsite'];

    /** Validasi jadwal dari form. Mengembalikan [startsAt, endsAt, mode, location, url, note] siap simpan. */
    private static function validateSchedule(array $in): array
    {
        $v = new Validator($in);
        $v->required('date', 'Tanggal wajib diisi.')->date('date', 'Tanggal tidak valid.')
          ->required('start_time', 'Jam mulai wajib diisi.')->regex('start_time', '/^\d{2}:\d{2}$/', 'Jam mulai tidak valid.')
          ->required('end_time', 'Jam selesai wajib diisi.')->regex('end_time', '/^\d{2}:\d{2}$/', 'Jam selesai tidak valid.')
          ->in('mode', self::MODES, 'Pilih cara pertemuan.')
          ->length('public_note', 0, 2000, 'Catatan maksimal 2.000 karakter.');
        $mode = $v->value('mode');
        if ($mode === 'online') {
            $v->required('meeting_url', 'Tautan rapat wajib diisi untuk pertemuan daring.')
              ->regex('meeting_url', '#^https://[^\s<>"]{3,2000}$#i', 'Tautan harus diawali https://.');
        } elseif ($mode === 'onsite') {
            $v->required('location', 'Lokasi wajib diisi untuk pertemuan luring.')->length('location', 2, 500, 'Lokasi 2–500 karakter.');
        }
        $start = Clock::localToDb($v->value('date'), $v->value('start_time'));
        $end = Clock::localToDb($v->value('date'), $v->value('end_time'));
        if ($v->errors() === []) {
            $v->check($start !== null && $end !== null, 'start_time', 'Waktu tidak valid.');
            $v->check($start === null || $end === null || $end > $start, 'end_time', 'Jam selesai harus setelah jam mulai.');
            $v->check($start === null || $start > Clock::nowDb(), 'date', 'Waktu pertemuan harus di masa depan.');
        }
        $v->validate();
        return [
            $start, $end, $mode,
            $mode === 'onsite' ? $v->value('location') : null,
            $mode === 'online' ? $v->value('meeting_url') : null,
            $v->value('public_note') !== '' ? $v->value('public_note') : null,
        ];
    }

    /** Pastikan tidak ada jadwal bentrok bagi akun-akun rapat (lock akun berurutan dulu, BR-10). */
    private static function assertNoConflict(array $userIds, string $start, string $end, int $excludeId = 0): void
    {
        sort($userIds);
        foreach ($userIds as $uid) {
            UserRepository::lock((int) $uid);
        }
        $clash = MeetingRepository::conflicts($userIds, $start, $end, $excludeId);
        if ($clash !== []) {
            $c = $clash[0];
            throw new ValidationException(
                ['start_time' => 'Bentrok dengan jadwal ' . $c['user_name'] . ' (' . $c['public_number'] . ', ' . fmt_dt($c['starts_at'], true) . ').'],
                'Jadwal bentrok. Pilih waktu lain.'
            );
        }
    }

    /** POST /hr/applications/{id}/meetings */
    public static function schedule(array $hr, int $applicationId, array $in): int
    {
        MeetingPolicy::assertHr($hr);
        [$start, $end, $mode, $location, $url, $note] = self::validateSchedule($in);

        return Db::transaction(static function () use ($hr, $applicationId, $in, $start, $end, $mode, $location, $url, $note): int {
            $app = ApplicationRepository::lock($applicationId);
            if ($app === null || $app['status'] === 'draft') {
                throw HttpException::notFound();
            }
            if ((int) $app['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if ($app['status'] !== 'document_approved') {
                throw HttpException::conflict('INVALID_TRANSITION', 'Pertemuan hanya dapat dijadwalkan setelah berkas disetujui HR dan departemen.');
            }
            $attendees = self::attendees($hr, $app, $in);
            self::assertNoConflict($attendees, $start, $end);

            $id = Db::insert(
                'INSERT INTO meetings (application_id, status, starts_at, ends_at, timezone, mode, location, meeting_url, public_note, created_by, created_at, updated_at)
                 VALUES (?, \'scheduled\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$applicationId, $start, $end, Clock::localZone()->getName(), $mode, $location, $url, $note, $hr['id'], Clock::nowDb(), Clock::nowDb()]
            );
            MeetingRepository::addParticipants($id, 1, $attendees);
            Db::exec("UPDATE applications SET status = 'meeting_scheduled', version = version + 1 WHERE id = ?", [$applicationId]);
            AuditService::record((int) $hr['id'], 'meeting.scheduled', 'application', $applicationId, ['status' => 'document_approved'], ['status' => 'meeting_scheduled', 'meeting_id' => $id, 'starts_at' => $start]);
            AuditService::record((int) $hr['id'], 'meeting.scheduled', 'meeting', $id, null, ['version' => 1, 'starts_at' => $start, 'ends_at' => $end]);
            NotificationService::send(
                array_diff($attendees, [(int) $hr['id']]),
                "meeting:{$id}:v1",
                'meeting_scheduled',
                'Pertemuan seleksi dijadwalkan',
                'Pertemuan untuk lamaran ' . $app['public_number'] . ' pada ' . fmt_dt($start) . '. Mohon konfirmasi kehadiran.',
                'meeting',
                $id
            );
            return $id;
        });
    }

    /** Peserta rapat: peserta lamaran + HR terpilih (min. 1) + akun departemen lamaran (min. 1). */
    private static function attendees(array $hr, array $app, array $in): array
    {
        $hrIds = array_map('intval', (array) ($in['hr_user_ids'] ?? []));
        $deptIds = array_map('intval', (array) ($in['department_user_ids'] ?? []));
        if ($hrIds === []) {
            $hrIds = [(int) $hr['id']];
        }
        $validHr = array_map('intval', array_column(UserRepository::activeList('hr'), 'id'));
        $validDept = array_map('intval', array_column(UserRepository::activeList('department', (int) $app['department_id']), 'id'));
        $errors = [];
        if (array_diff($hrIds, $validHr) !== []) {
            $errors['hr_user_ids'] = 'Pilih akun HR yang aktif.';
        }
        if ($deptIds === []) {
            $errors['department_user_ids'] = 'Pilih minimal satu perwakilan departemen.';
        } elseif (array_diff($deptIds, $validDept) !== []) {
            $errors['department_user_ids'] = 'Perwakilan harus akun aktif dari departemen lamaran.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return array_values(array_unique(array_merge([(int) $app['participant_id']], $hrIds, $deptIds)));
    }

    /** POST /hr/meetings/{id}/reschedule — versi naik, semua respons kembali pending. */
    public static function reschedule(array $hr, int $meetingId, array $in): void
    {
        MeetingPolicy::assertHr($hr);
        [$start, $end, $mode, $location, $url, $note] = self::validateSchedule($in);
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan perubahan jadwal wajib diisi.')->length('reason', 5, 2000, 'Alasan 5–2.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $meetingId, $in, $start, $end, $mode, $location, $url, $note, $reason): void {
            $m = MeetingRepository::lock($meetingId);
            if ($m === null) {
                throw HttpException::notFound();
            }
            ApplicationRepository::lock((int) $m['application_id']);
            if ((int) $m['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if ($m['status'] !== 'scheduled') {
                throw HttpException::conflict('INVALID_TRANSITION', 'Hanya pertemuan yang masih terjadwal yang dapat diubah.');
            }
            $old = (int) $m['version'];
            $users = array_map('intval', array_column(MeetingRepository::participants($meetingId, $old), 'user_id'));
            self::assertNoConflict($users, $start, $end, $meetingId);
            $new = $old + 1;
            Db::exec(
                'UPDATE meetings SET starts_at = ?, ends_at = ?, mode = ?, location = ?, meeting_url = ?, public_note = ?, version = ?, updated_at = ? WHERE id = ?',
                [$start, $end, $mode, $location, $url, $note, $new, Clock::nowDb(), $meetingId]
            );
            MeetingRepository::addParticipants($meetingId, $new, $users);
            Db::exec('UPDATE applications SET version = version + 1 WHERE id = ?', [$m['application_id']]);
            AuditService::record((int) $hr['id'], 'meeting.rescheduled', 'meeting', $meetingId, ['version' => $old, 'starts_at' => $m['starts_at']], ['version' => $new, 'starts_at' => $start], $reason);
            AuditService::record((int) $hr['id'], 'meeting.rescheduled', 'application', (int) $m['application_id'], null, ['meeting_id' => $meetingId, 'starts_at' => $start], $reason);
            NotificationService::send(
                array_diff($users, [(int) $hr['id']]),
                "meeting:{$meetingId}:v{$new}",
                'meeting_rescheduled',
                'Jadwal pertemuan diubah',
                'Jadwal baru: ' . fmt_dt($start) . '. Alasan: ' . $reason . ' Mohon konfirmasi ulang kehadiran.',
                'meeting',
                $meetingId
            );
        });
    }

    /** POST /meetings/{id}/response — peserta rapat pada versi aktif. */
    public static function respond(array $user, int $meetingId, string $response, string $note, int $expectedVersion): void
    {
        $v = new Validator(['response' => $response, 'response_note' => $note]);
        $v->in('response', ['confirmed', 'reschedule_requested'], 'Pilih respons.')->length('response_note', 0, 1000, 'Catatan maksimal 1.000 karakter.');
        if ($response === 'reschedule_requested') {
            $v->required('response_note', 'Tuliskan alasan dan usulan waktu lain.')->length('response_note', 5, 1000, 'Alasan 5–1.000 karakter.');
        }
        $v->validate();

        Db::transaction(static function () use ($user, $meetingId, $response, $note, $expectedVersion): void {
            $m = MeetingRepository::lock($meetingId);
            $row = $m ? MeetingRepository::participantRow($meetingId, (int) $m['version'], (int) $user['id']) : null;
            if ($m === null || $row === null) {
                throw HttpException::notFound();
            }
            if ((int) $m['version'] !== $expectedVersion) {
                throw HttpException::conflict('STALE_VERSION', 'Jadwal pertemuan sudah diubah. Periksa jadwal terbaru lalu konfirmasi ulang.');
            }
            if ($m['status'] !== 'scheduled') {
                throw HttpException::conflict('INVALID_TRANSITION', 'Pertemuan ini tidak lagi terjadwal.');
            }
            Db::exec('UPDATE meeting_participants SET response = ?, response_note = ?, responded_at = ? WHERE id = ?', [$response, $note !== '' ? $note : null, Clock::nowDb(), $row['id']]);
            AuditService::record((int) $user['id'], 'meeting.response', 'meeting', $meetingId, ['response' => $row['response']], ['response' => $response, 'version' => (int) $m['version']], $note !== '' ? $note : null);
            if ($response === 'reschedule_requested') {
                $app = ApplicationRepository::find((int) $m['application_id']);
                NotificationService::send(
                    UserRepository::activeIds('hr'),
                    "meeting:{$meetingId}:v{$m['version']}:resched:{$user['id']}",
                    'meeting_reschedule',
                    'Permintaan jadwal lain',
                    $user['name'] . ' meminta jadwal lain untuk pertemuan ' . $app['public_number'] . ': ' . $note,
                    'meeting',
                    $meetingId
                );
            }
        });
    }

    /**
     * POST /hr/meetings/{id}/complete — setelah waktu mulai, wajib catatan hasil.
     * Default semua peserta rapat sudah konfirmasi; pengecualian wajib alasan (BR-11).
     * Membuat dua review fase final pending (BR-12).
     */
    public static function complete(array $hr, int $meetingId, array $in): void
    {
        MeetingPolicy::assertHr($hr);
        $outcome = trim((string) ($in['internal_outcome'] ?? ''));
        $override = trim((string) ($in['override_reason'] ?? ''));
        (new Validator(['internal_outcome' => $outcome]))->required('internal_outcome', 'Catatan hasil pertemuan wajib diisi.')
            ->length('internal_outcome', 10, 4000, 'Catatan hasil 10–4.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $meetingId, $in, $outcome, $override): void {
            OperationService::once((int) $hr['id'], 'meeting.complete', (string) ($in['operation_key'] ?? ''), ['meeting_id' => $meetingId], static function () use ($hr, $meetingId, $in, $outcome, $override): array {
                $m = MeetingRepository::lock($meetingId);
                if ($m === null) {
                    throw HttpException::notFound();
                }
                $app = ApplicationRepository::lock((int) $m['application_id']);
                if ((int) $m['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($m['status'] !== 'scheduled' || $app['status'] !== 'meeting_scheduled') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Pertemuan ini tidak dapat ditandai selesai.');
                }
                if ($m['starts_at'] > Clock::nowDb()) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Pertemuan belum dimulai. Tandai selesai setelah waktu mulai.');
                }
                $counts = MeetingRepository::responseCounts($meetingId, (int) $m['version']);
                $unconfirmed = $counts['pending'] + $counts['reschedule_requested'];
                if ($unconfirmed > 0 && mb_strlen($override) < 10) {
                    throw new ValidationException(['override_reason' => "Masih ada {$unconfirmed} peserta rapat yang belum konfirmasi. Tuliskan alasan pengecualian (min. 10 karakter)."]);
                }
                $finalVersion = (int) ($app['current_final_version'] ?? 0) + 1;
                Db::exec("UPDATE meetings SET status = 'completed', internal_outcome = ?, completed_at = ?, updated_at = ? WHERE id = ?", [$outcome, Clock::nowDb(), Clock::nowDb(), $meetingId]);
                Db::exec("UPDATE applications SET status = 'awaiting_final_decision', current_final_version = ?, version = version + 1 WHERE id = ?", [$finalVersion, $app['id']]);
                ReviewRepository::createPending((int) $app['id'], 'final', $finalVersion);
                AuditService::record((int) $hr['id'], 'meeting.completed', 'meeting', $meetingId, ['status' => 'scheduled'], ['status' => 'completed', 'unconfirmed' => $unconfirmed], $unconfirmed > 0 ? $override : null);
                AuditService::record((int) $hr['id'], 'meeting.completed', 'application', (int) $app['id'], ['status' => 'meeting_scheduled'], ['status' => 'awaiting_final_decision', 'final_version' => $finalVersion]);
                $full = ApplicationRepository::find((int) $app['id']);
                NotificationService::send(
                    NotificationService::reviewersOf($full),
                    "application:{$app['id']}:final-needed:v{$finalVersion}",
                    'review_needed',
                    'Keputusan akhir diperlukan',
                    'Pertemuan dengan ' . $full['participant_name'] . ' (' . $full['public_number'] . ') selesai. Berikan keputusan akhir.',
                    'application',
                    (int) $app['id']
                );
                NotificationService::send(
                    [(int) $app['participant_id']],
                    "application:{$app['id']}:meeting-done:{$meetingId}",
                    'meeting_completed',
                    'Pertemuan selesai',
                    'Terima kasih sudah mengikuti pertemuan. HR dan departemen akan memberikan keputusan akhir.',
                    'application',
                    (int) $app['id']
                );
                return ['meeting', $meetingId];
            });
        });
    }

    /** POST /hr/meetings/{id}/cancel — lamaran kembali ke document_approved, tidak auto-reject. */
    public static function cancel(array $hr, int $meetingId, array $in): void
    {
        self::close($hr, $meetingId, $in, 'cancelled');
    }

    /** POST /hr/meetings/{id}/no-show — setelah waktu mulai; lamaran kembali ke document_approved. */
    public static function noShow(array $hr, int $meetingId, array $in): void
    {
        self::close($hr, $meetingId, $in, 'no_show');
    }

    private static function close(array $hr, int $meetingId, array $in, string $to): void
    {
        MeetingPolicy::assertHr($hr);
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $meetingId, $in, $reason, $to): void {
            $m = MeetingRepository::lock($meetingId);
            if ($m === null) {
                throw HttpException::notFound();
            }
            $app = ApplicationRepository::lock((int) $m['application_id']);
            if ((int) $m['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if ($m['status'] !== 'scheduled') {
                throw HttpException::conflict('INVALID_TRANSITION', 'Pertemuan ini sudah tidak terjadwal.');
            }
            $absent = [];
            if ($to === 'no_show') {
                if ($m['starts_at'] > Clock::nowDb()) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Ketidakhadiran hanya dapat dicatat setelah waktu mulai.');
                }
                $valid = array_map('intval', array_column(MeetingRepository::participants($meetingId, (int) $m['version']), 'user_id'));
                $absent = array_values(array_intersect($valid, array_map('intval', (array) ($in['absent_user_ids'] ?? []))));
                if ($absent === []) {
                    throw new ValidationException(['absent_user_ids' => 'Pilih siapa yang tidak hadir.']);
                }
            }
            Db::exec('UPDATE meetings SET status = ?, updated_at = ? WHERE id = ?', [$to, Clock::nowDb(), $meetingId]);
            if ($app['status'] === 'meeting_scheduled') {
                Db::exec("UPDATE applications SET status = 'document_approved', version = version + 1 WHERE id = ?", [$app['id']]);
            }
            $event = $to === 'no_show' ? 'meeting.no_show' : 'meeting.cancelled';
            AuditService::record((int) $hr['id'], $event, 'meeting', $meetingId, ['status' => 'scheduled'], ['status' => $to, 'absent_user_ids' => $absent], $reason);
            AuditService::record((int) $hr['id'], $event, 'application', (int) $app['id'], ['status' => $app['status']], ['status' => 'document_approved'], $reason);
            $users = array_map('intval', array_column(MeetingRepository::participants($meetingId, (int) $m['version']), 'user_id'));
            NotificationService::send(
                array_diff($users, [(int) $hr['id']]),
                "meeting:{$meetingId}:{$to}",
                'meeting_cancelled',
                $to === 'no_show' ? 'Pertemuan dicatat tidak hadir' : 'Pertemuan dibatalkan',
                ($to === 'no_show' ? 'Pertemuan ' : 'Pertemuan dibatalkan. ') . 'Alasan: ' . $reason . ' HR akan menjadwalkan ulang bila diperlukan.',
                'meeting',
                $meetingId
            );
        });
    }
}
