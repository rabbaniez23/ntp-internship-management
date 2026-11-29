<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ApplicationRepository;
use App\Repositories\PlacementRepository;
use App\Repositories\UserRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/**
 * Penempatan & ledger kuota (BR-14, BR-15, BR-18…BR-24, BR-28, BR-36, BR-37).
 * Urutan lock tetap: application → annual_quotas → department_quotas → placement.
 */
final class PlacementService
{
    private static function assertHr(array $user): void
    {
        if ($user['role'] !== 'hr') {
            throw HttpException::forbidden();
        }
    }

    /** Validasi periode final (DATE lokal, inklusif, minimal 3 bulan kalender). */
    private static function validatePeriod(string $start, string $end, bool $allowPastStart = false): void
    {
        $v = new Validator(['start_date' => $start, 'end_date' => $end]);
        $v->required('start_date', 'Tanggal mulai wajib diisi.')->date('start_date', 'Tanggal mulai tidak valid.')
          ->required('end_date', 'Tanggal selesai wajib diisi.')->date('end_date', 'Tanggal selesai tidak valid.');
        if ($v->errors() === []) {
            $v->check($end > $start, 'end_date', 'Tanggal selesai harus setelah tanggal mulai.');
            if ($end > $start) {
                $v->check(DatePeriodService::meetsMinimum($start, $end), 'end_date', 'Durasi minimal 3 bulan kalender. Tanggal selesai paling cepat ' . fmt_date(DatePeriodService::minimumEndDate($start)) . '.');
            }
            if (!$allowPastStart) {
                $v->check($start >= Clock::todayLocal(), 'start_date', 'Tanggal mulai tidak boleh sebelum hari ini.');
            }
        }
        $v->validate();
    }

    /** Kunci baris kuota tahun & departemen lalu pastikan masih tersedia; mengembalikan baris department_quotas. */
    private static function lockQuota(int $year, int $departmentId): array
    {
        $annual = Db::one('SELECT * FROM annual_quotas WHERE year = ? FOR UPDATE', [$year]);
        if ($annual === null) {
            throw HttpException::conflict('QUOTA_NOT_CONFIGURED', "Kuota tahun {$year} belum diatur. Atur kuota tahunan terlebih dahulu.");
        }
        if ((int) $annual['integrity_blocked'] === 1) {
            throw HttpException::conflict('QUOTA_INTEGRITY', "Kuota tahun {$year} sedang diblokir untuk rekonsiliasi.");
        }
        if ((int) $annual['is_open'] !== 1) {
            throw HttpException::conflict('QUOTA_CLOSED', "Penerimaan tahun kuota {$year} sedang ditutup.");
        }
        $dept = Db::one('SELECT * FROM department_quotas WHERE quota_year = ? AND department_id = ? FOR UPDATE', [$year, $departmentId]);
        if ($dept === null) {
            throw HttpException::conflict('QUOTA_NOT_CONFIGURED', "Departemen ini belum mendapat alokasi kuota {$year}.");
        }
        if ((int) $annual['used_count'] >= (int) $annual['capacity']) {
            throw HttpException::conflict('QUOTA_FULL', "Kuota global {$year} sudah penuh ({$annual['used_count']}/{$annual['capacity']}). Kandidat tetap “Lolos seleksi · menunggu kuota”.");
        }
        if ((int) $dept['used_count'] >= (int) $dept['capacity']) {
            throw HttpException::conflict('QUOTA_FULL', "Kuota departemen {$year} sudah penuh ({$dept['used_count']}/{$dept['capacity']}). Kandidat tetap “Lolos seleksi · menunggu kuota”.");
        }
        return $dept;
    }

    private static function allocate(int $placementId, int $participantId, int $year, array $dept, int $actorId, ?int $fromId = null): void
    {
        try {
            Db::insert(
                'INSERT INTO quota_allocations (placement_id, participant_id, quota_year, department_quota_id, allocated_at, allocated_by, transferred_from_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$placementId, $participantId, $year, $dept['id'], Clock::nowDb(), $actorId, $fromId]
            );
        } catch (\PDOException $e) {
            throw HttpException::conflict('DUPLICATE_ACCEPTANCE', "Peserta ini sudah memiliki penerimaan pada tahun kuota {$year}.");
        }
        Db::exec('UPDATE annual_quotas SET used_count = used_count + 1, updated_at = ? WHERE year = ?', [Clock::nowDb(), $year]);
        Db::exec('UPDATE department_quotas SET used_count = used_count + 1, updated_at = ? WHERE id = ?', [Clock::nowDb(), $dept['id']]);
    }

    private static function release(array $alloc, int $actorId, string $reason, string $kind): void
    {
        Db::exec('UPDATE quota_allocations SET released_at = ?, released_by = ?, release_reason = ?, release_kind = ? WHERE id = ? AND released_at IS NULL',
            [Clock::nowDb(), $actorId, mb_substr($reason, 0, 500), $kind, $alloc['id']]);
        Db::exec('UPDATE annual_quotas SET used_count = used_count - 1, updated_at = ? WHERE year = ? AND used_count > 0', [Clock::nowDb(), $alloc['quota_year']]);
        Db::exec('UPDATE department_quotas SET used_count = used_count - 1, updated_at = ? WHERE id = ? AND used_count > 0', [Clock::nowDb(), $alloc['department_quota_id']]);
    }

    /**
     * POST /hr/applications/{id}/accept — sahkan penerimaan dengan validasi kuota atomik (BR-14).
     * Berhasil: application accepted + placement pending_confirmation + ledger. Gagal kuota: tidak ada perubahan.
     */
    public static function accept(array $hr, int $applicationId, array $in): int
    {
        self::assertHr($hr);
        $start = trim((string) ($in['start_date'] ?? ''));
        $end = trim((string) ($in['end_date'] ?? ''));
        self::validatePeriod($start, $end);
        $note = trim((string) ($in['note'] ?? ''));
        if (mb_strlen($note) > 1000) {
            throw new ValidationException(['note' => 'Catatan maksimal 1.000 karakter.']);
        }

        return Db::transaction(static function () use ($hr, $applicationId, $in, $start, $end, $note): int {
            $res = OperationService::once((int) $hr['id'], 'placement.accept', (string) ($in['operation_key'] ?? ''), ['application_id' => $applicationId], static function () use ($hr, $applicationId, $in, $start, $end, $note): array {
                $app = ApplicationRepository::lock($applicationId);
                if ($app === null || $app['status'] === 'draft') {
                    throw HttpException::notFound();
                }
                if ((int) $app['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($app['status'] !== 'final_approved') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penempatan hanya dapat disahkan untuk kandidat yang lolos seleksi.');
                }
                $sup = UserRepository::find((int) ($in['supervisor_user_id'] ?? 0));
                if ($sup === null || $sup['role'] !== 'department' || (int) $sup['is_active'] !== 1 || (int) $sup['department_id'] !== (int) $app['department_id']) {
                    throw new ValidationException(['supervisor_user_id' => 'Pilih pembimbing aktif dari departemen yang sama.']);
                }
                $year = (int) substr($start, 0, 4);
                $dept = self::lockQuota($year, (int) $app['department_id']);
                $now = Clock::nowDb();
                $pid = Db::insert(
                    "INSERT INTO placements (application_id, participant_id, department_id, supervisor_user_id, quota_year, start_date, end_date, status, accepted_at, accepted_by, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_confirmation', ?, ?, ?, ?)",
                    [$applicationId, $app['participant_id'], $app['department_id'], $sup['id'], $year, $start, $end, $now, $hr['id'], $now, $now]
                );
                self::allocate($pid, (int) $app['participant_id'], $year, $dept, (int) $hr['id']);
                Db::exec("UPDATE applications SET status = 'accepted', version = version + 1 WHERE id = ?", [$applicationId]);
                ReportScheduleService::generate($pid, $start, $end);

                AuditService::record((int) $hr['id'], 'placement.accepted', 'application', $applicationId, ['status' => 'final_approved'], ['status' => 'accepted', 'placement_id' => $pid, 'quota_year' => $year], $note !== '' ? $note : null);
                AuditService::record((int) $hr['id'], 'placement.accepted', 'placement', $pid, null, ['status' => 'pending_confirmation', 'start' => $start, 'end' => $end, 'supervisor' => (int) $sup['id'], 'quota_year' => $year], $note !== '' ? $note : null);
                $period = fmt_date($start) . ' – ' . fmt_date($end);
                NotificationService::send([(int) $app['participant_id']], "placement:{$pid}:accepted", 'placement_accepted', 'Penempatan magang disahkan',
                    "Kamu diterima magang. Periode {$period}, pembimbing {$sup['name']}. Mohon konfirmasi penempatan." . ($note !== '' ? " Catatan HR: {$note}" : ''), 'placement', $pid);
                NotificationService::send([(int) $sup['id']], "placement:{$pid}:supervisor", 'placement_accepted', 'Peserta bimbingan baru',
                    'Kamu ditetapkan sebagai pembimbing ' . ApplicationRepository::find($applicationId)['participant_name'] . " ({$period}).", 'placement', $pid);
                return ['placement', $pid];
            });
            return (int) $res['result_id'];
        });
    }

    /** POST /participant/placements/{id}/confirm — pending_confirmation → scheduled (BR-15). */
    public static function confirm(array $user, int $placementId, array $in): void
    {
        Db::transaction(static function () use ($user, $placementId, $in): void {
            OperationService::once((int) $user['id'], 'placement.confirm', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($user, $placementId, $in): array {
                $p = PlacementRepository::lock($placementId);
                if ($p === null || (int) $p['participant_id'] !== (int) $user['id']) {
                    throw HttpException::notFound();
                }
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($p['status'] !== 'pending_confirmation') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penempatan ini sudah dikonfirmasi atau tidak lagi menunggu konfirmasi.');
                }
                Db::exec("UPDATE placements SET status = 'scheduled', participant_confirmed_at = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $placementId]);
                AuditService::record((int) $user['id'], 'placement.confirmed', 'placement', $placementId, ['status' => 'pending_confirmation'], ['status' => 'scheduled']);
                AuditService::record((int) $user['id'], 'placement.confirmed', 'application', (int) $p['application_id'], null, ['placement_status' => 'scheduled']);
                NotificationService::send(array_merge(UserRepository::activeIds('hr'), [(int) $p['supervisor_user_id']]), "placement:{$placementId}:confirmed", 'placement_confirmed',
                    'Peserta mengonfirmasi penempatan', $user['name'] . ' mengonfirmasi penempatan mulai ' . fmt_date($p['start_date']) . '.', 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /** POST /participant/placements/{id}/cancellation-request — hanya audit + notifikasi HR; jatah tidak dilepas. */
    public static function requestCancellation(array $user, int $placementId, array $in): void
    {
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();
        Db::transaction(static function () use ($user, $placementId, $in, $reason): void {
            OperationService::once((int) $user['id'], 'placement.cancel_request', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($user, $placementId, $in, $reason): array {
                $p = PlacementRepository::lock($placementId);
                if ($p === null || (int) $p['participant_id'] !== (int) $user['id']) {
                    throw HttpException::notFound();
                }
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if (!in_array($p['status'], ['pending_confirmation', 'scheduled'], true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Pembatalan hanya dapat diminta sebelum magang dimulai. Hubungi HR.');
                }
                AuditService::record((int) $user['id'], 'placement.cancellation_requested', 'placement', $placementId, null, ['status' => $p['status']], $reason);
                NotificationService::send(UserRepository::activeIds('hr'), "placement:{$placementId}:cancel-request:" . Clock::nowUtc()->format('YmdHis'), 'placement_cancel_request',
                    'Permintaan pembatalan penempatan', $user['name'] . ' meminta membatalkan penempatan. Alasan: ' . $reason, 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /**
     * POST /hr/placements/{id}/start — HR mengonfirmasi peserta benar-benar mulai (BR-37).
     * Tanggal mundur (backdate) wajib alasan. Bila periode sudah lewat → langsung pending_completion.
     */
    public static function start(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        $date = trim((string) ($in['actual_start_date'] ?? ''));
        $reason = trim((string) ($in['reason'] ?? ''));
        $v = new Validator(['actual_start_date' => $date]);
        $v->required('actual_start_date', 'Tanggal mulai aktual wajib diisi.')->date('actual_start_date', 'Tanggal tidak valid.')->validate();
        $today = Clock::todayLocal();
        if ($date > $today) {
            throw new ValidationException(['actual_start_date' => 'Tanggal mulai aktual tidak boleh di masa depan.']);
        }
        if ($date < $today && mb_strlen($reason) < 10) {
            throw new ValidationException(['reason' => 'Tanggal mundur wajib disertai alasan (min. 10 karakter).']);
        }

        Db::transaction(static function () use ($hr, $placementId, $in, $date, $reason, $today): void {
            OperationService::once((int) $hr['id'], 'placement.start', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($hr, $placementId, $in, $date, $reason, $today): array {
                $p = PlacementRepository::lock($placementId);
                if ($p === null) {
                    throw HttpException::notFound();
                }
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($p['status'] !== 'scheduled') {
                    throw HttpException::conflict('INVALID_TRANSITION', $p['status'] === 'pending_confirmation' ? 'Peserta belum mengonfirmasi penempatan.' : 'Penempatan ini tidak dalam status terjadwal.');
                }
                if ($date < $p['start_date']) {
                    throw new ValidationException(['actual_start_date' => 'Tanggal mulai aktual tidak boleh sebelum tanggal mulai penempatan (' . fmt_date($p['start_date']) . ').']);
                }
                if ($date > $p['end_date']) {
                    throw new ValidationException(['actual_start_date' => 'Tanggal mulai aktual melewati akhir periode.']);
                }
                $at = Clock::localToDb($date, '08:00');
                $to = $today > $p['end_date'] ? 'pending_completion' : 'active';
                Db::exec('UPDATE placements SET status = ?, actual_started_at = ?, version = version + 1 WHERE id = ?', [$to, $at, $placementId]);
                AuditService::record((int) $hr['id'], 'placement.started', 'placement', $placementId, ['status' => 'scheduled'], ['status' => $to, 'actual_start_date' => $date], $reason !== '' ? $reason : null);
                AuditService::record((int) $hr['id'], 'placement.started', 'application', (int) $p['application_id'], null, ['placement_status' => $to]);
                NotificationService::send([(int) $p['participant_id'], (int) $p['supervisor_user_id']], "placement:{$placementId}:started", 'placement_started', 'Magang dimulai',
                    'Magang tercatat dimulai ' . fmt_date($date) . '. Laporan mingguan dapat diunggah dari dashboard.', 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /**
     * POST /hr/placements/{id}/cancel — pembatalan sebelum mulai; ledger dilepas tepat sekali (BR-22).
     * Bila tanggal mulai sudah tercapai, HR wajib menyatakan peserta tidak pernah mulai.
     */
    public static function cancel(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $placementId, $in, $reason): void {
            OperationService::once((int) $hr['id'], 'placement.cancel', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($hr, $placementId, $in, $reason): array {
                // Urutan lock: kuota tahun dulu, baru penempatan (sama dengan accept/applyChange).
                $year = Db::value('SELECT quota_year FROM placements WHERE id = ?', [$placementId]);
                if ($year === null) {
                    throw HttpException::notFound();
                }
                Db::one('SELECT year FROM annual_quotas WHERE year = ? FOR UPDATE', [$year]);
                $p = PlacementRepository::lock($placementId);
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($p['actual_started_at'] !== null || !in_array($p['status'], ['pending_confirmation', 'scheduled'], true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Magang sudah dimulai. Gunakan penghentian (terminasi); jatah kuota tidak dikembalikan.');
                }
                if (Clock::todayLocal() >= $p['start_date'] && empty($in['confirm_never_started'])) {
                    throw new ValidationException(['confirm_never_started' => 'Tanggal mulai sudah tercapai. Konfirmasi bahwa peserta tidak pernah mulai magang.']);
                }
                $alloc = PlacementRepository::activeAllocation($placementId);
                if ($alloc !== null) {
                    self::release($alloc, (int) $hr['id'], $reason, 'cancel_before_start');
                }
                Db::exec("UPDATE placements SET status = 'cancelled', cancelled_at = ?, closure_reason = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $reason, $placementId]);
                AuditService::record((int) $hr['id'], 'placement.cancelled', 'placement', $placementId, ['status' => $p['status']], ['status' => 'cancelled', 'quota_released' => $alloc !== null], $reason);
                AuditService::record((int) $hr['id'], 'placement.cancelled', 'application', (int) $p['application_id'], null, ['placement_status' => 'cancelled'], $reason);
                NotificationService::send([(int) $p['participant_id'], (int) $p['supervisor_user_id']], "placement:{$placementId}:cancelled", 'placement_cancelled', 'Penempatan dibatalkan',
                    'Penempatan magang dibatalkan oleh HR. Alasan: ' . $reason, 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /** POST /hr/placements/{id}/terminate — sudah mulai; status terminated, kuota tetap terpakai (BR-36). */
    public static function terminate(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        $reason = trim((string) ($in['reason'] ?? ''));
        $date = trim((string) ($in['effective_end_date'] ?? ''));
        $v = new Validator(['reason' => $reason, 'effective_end_date' => $date]);
        $v->required('effective_end_date', 'Tanggal berhenti wajib diisi.')->date('effective_end_date', 'Tanggal tidak valid.')
          ->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        Db::transaction(static function () use ($hr, $placementId, $in, $reason, $date): void {
            OperationService::once((int) $hr['id'], 'placement.terminate', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($hr, $placementId, $in, $reason, $date): array {
                $p = PlacementRepository::lock($placementId);
                if ($p === null) {
                    throw HttpException::notFound();
                }
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if (!in_array($p['status'], ['active', 'pending_completion'], true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penghentian hanya untuk magang yang sudah dimulai. Untuk yang belum mulai gunakan pembatalan.');
                }
                $started = Clock::toLocal((string) $p['actual_started_at'])->format('Y-m-d');
                if ($date < $started || $date > $p['end_date']) {
                    throw new ValidationException(['effective_end_date' => 'Tanggal berhenti harus di antara ' . fmt_date($started) . ' dan ' . fmt_date($p['end_date']) . '.']);
                }
                Db::exec("UPDATE placements SET status = 'terminated', terminated_at = ?, effective_end_date = ?, closure_reason = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $date, $reason, $placementId]);
                AuditService::record((int) $hr['id'], 'placement.terminated', 'placement', $placementId, ['status' => $p['status']], ['status' => 'terminated', 'effective_end_date' => $date], $reason);
                AuditService::record((int) $hr['id'], 'placement.terminated', 'application', (int) $p['application_id'], null, ['placement_status' => 'terminated'], $reason);
                NotificationService::send([(int) $p['participant_id'], (int) $p['supervisor_user_id']], "placement:{$placementId}:terminated", 'placement_cancelled', 'Magang dihentikan',
                    'Magang dihentikan per ' . fmt_date($date) . '. Alasan: ' . $reason, 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /** Syarat penyelesaian (BR-36): ['ok' => bool, 'items' => [[label, ok, detail]]]. */
    public static function completionChecklist(array $p): array
    {
        $weekly = Db::one("SELECT COUNT(*) AS n, SUM(status = 'approved') AS ok FROM report_assignments WHERE placement_id = ? AND kind = 'weekly'", [$p['id']]);
        $final = Db::one("SELECT status FROM report_assignments WHERE placement_id = ? AND kind = 'final'", [$p['id']]);
        $items = [
            ['Periode magang berakhir', Clock::todayLocal() > $p['end_date'], fmt_date($p['end_date'])],
            ['HR mengonfirmasi mulai magang', $p['actual_started_at'] !== null, $p['actual_started_at'] ? fmt_date(Clock::toLocal($p['actual_started_at'])->format('Y-m-d')) : 'belum'],
            ['Seluruh laporan mingguan disetujui', (int) $weekly['n'] > 0 && (int) $weekly['ok'] === (int) $weekly['n'], (int) $weekly['ok'] . '/' . (int) $weekly['n']],
            ['Laporan akhir disetujui', ($final['status'] ?? '') === 'approved', status_label((string) ($final['status'] ?? 'draft'))],
        ];
        return ['ok' => !in_array(false, array_column($items, 1), true), 'items' => $items];
    }

    /** POST /hr/placements/{id}/complete */
    public static function complete(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        Db::transaction(static function () use ($hr, $placementId, $in): void {
            OperationService::once((int) $hr['id'], 'placement.complete', (string) ($in['operation_key'] ?? ''), ['placement_id' => $placementId], static function () use ($hr, $placementId, $in): array {
                $p = PlacementRepository::lock($placementId);
                if ($p === null) {
                    throw HttpException::notFound();
                }
                if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($p['status'] !== 'pending_completion') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penyelesaian hanya untuk magang berstatus menunggu penyelesaian.');
                }
                $check = self::completionChecklist($p);
                if (!$check['ok']) {
                    $missing = array_map(static fn ($i) => $i[0], array_filter($check['items'], static fn ($i) => !$i[1]));
                    throw HttpException::conflict('COMPLETION_BLOCKED', 'Belum memenuhi syarat: ' . implode('; ', $missing) . '.');
                }
                Db::exec("UPDATE placements SET status = 'completed', completed_at = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $placementId]);
                AuditService::record((int) $hr['id'], 'placement.completed', 'placement', $placementId, ['status' => 'pending_completion'], ['status' => 'completed']);
                AuditService::record((int) $hr['id'], 'placement.completed', 'application', (int) $p['application_id'], null, ['placement_status' => 'completed']);
                NotificationService::send([(int) $p['participant_id'], (int) $p['supervisor_user_id']], "placement:{$placementId}:completed:" . Clock::nowUtc()->format('YmdHis'), 'placement_completed', 'Magang selesai',
                    'Selamat! Magang periode ' . fmt_date($p['start_date']) . ' – ' . fmt_date($p['end_date']) . ' dinyatakan selesai.', 'placement', $placementId);
                return ['placement', $placementId];
            });
        });
    }

    /** POST /hr/placements/{id}/reopen — completed → pending_completion untuk koreksi (BR-41). */
    public static function reopen(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();
        Db::transaction(static function () use ($hr, $placementId, $in, $reason): void {
            $p = PlacementRepository::lock($placementId);
            if ($p === null) {
                throw HttpException::notFound();
            }
            if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if ($p['status'] !== 'completed') {
                throw HttpException::conflict('INVALID_TRANSITION', 'Hanya magang yang sudah selesai yang dapat dibuka kembali.');
            }
            Db::exec("UPDATE placements SET status = 'pending_completion', completed_at = NULL, version = version + 1 WHERE id = ?", [$placementId]);
            AuditService::record((int) $hr['id'], 'placement.reopened', 'placement', $placementId, ['status' => 'completed'], ['status' => 'pending_completion'], $reason);
        });
    }

    /** POST /hr/placements/{id}/supervisor — ganti pembimbing (akun dept sama, aktif) dengan audit. */
    public static function changeSupervisor(array $hr, int $placementId, array $in): void
    {
        self::assertHr($hr);
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 5, 2000, 'Alasan 5–2.000 karakter.')->validate();
        Db::transaction(static function () use ($hr, $placementId, $in, $reason): void {
            $p = PlacementRepository::lock($placementId);
            if ($p === null) {
                throw HttpException::notFound();
            }
            if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if (!in_array($p['status'], PlacementRepository::OPEN, true)) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Pembimbing tidak dapat diganti pada penempatan yang sudah berakhir.');
            }
            $sup = UserRepository::find((int) ($in['supervisor_user_id'] ?? 0));
            if ($sup === null || $sup['role'] !== 'department' || (int) $sup['is_active'] !== 1 || (int) $sup['department_id'] !== (int) $p['department_id']) {
                throw new ValidationException(['supervisor_user_id' => 'Pilih pembimbing aktif dari departemen yang sama.']);
            }
            if ((int) $sup['id'] === (int) $p['supervisor_user_id']) {
                throw new ValidationException(['supervisor_user_id' => 'Pilih pembimbing yang berbeda.']);
            }
            Db::exec('UPDATE placements SET supervisor_user_id = ?, version = version + 1 WHERE id = ?', [$sup['id'], $placementId]);
            AuditService::record((int) $hr['id'], 'placement.supervisor_changed', 'placement', $placementId, ['supervisor' => (int) $p['supervisor_user_id']], ['supervisor' => (int) $sup['id']], $reason);
            NotificationService::send([(int) $sup['id'], (int) $p['participant_id']], "placement:{$placementId}:supervisor:{$sup['id']}", 'placement_accepted', 'Pembimbing magang diperbarui',
                'Pembimbing magang sekarang ' . $sup['name'] . '.', 'placement', $placementId);
        });
    }

    /**
     * Sinkronisasi harian idempoten (BR-37): active yang melewati akhir periode → pending_completion.
     * Tidak pernah auto-start, auto-reject, atau melepas kuota.
     */
    public static function sync(): int
    {
        $today = Clock::todayLocal();
        $ids = array_map('intval', array_column(Db::all("SELECT id FROM placements WHERE status = 'active' AND end_date < ?", [$today]), 'id'));
        foreach ($ids as $id) {
            Db::transaction(static function () use ($id, $today): void {
                $p = PlacementRepository::lock($id);
                if ($p !== null && $p['status'] === 'active' && $p['end_date'] < $today) {
                    Db::exec("UPDATE placements SET status = 'pending_completion', version = version + 1 WHERE id = ?", [$id]);
                    AuditService::record(null, 'placement.period_ended', 'placement', $id, ['status' => 'active'], ['status' => 'pending_completion']);
                }
            });
        }
        return count($ids);
    }

    // ---------- Perubahan periode (BR-28, BR-29) ----------

    /** Peran approver dari akun login untuk penempatan ini (null = tidak berhak). */
    public static function approverRole(array $user, array $p): ?string
    {
        return match ($user['role']) {
            'hr'          => 'hr',
            'department'  => (int) $user['department_id'] === (int) $p['department_id'] ? 'department' : null,
            'participant' => (int) $user['id'] === (int) $p['participant_id'] ? 'participant' : null,
            default       => null,
        };
    }

    /** POST /placements/{id}/change-requests */
    public static function requestChange(array $user, int $placementId, array $in): int
    {
        $start = trim((string) ($in['proposed_start_date'] ?? ''));
        $end = trim((string) ($in['proposed_end_date'] ?? ''));
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();

        return Db::transaction(static function () use ($user, $placementId, $in, $start, $end, $reason): int {
            $p = PlacementRepository::lock($placementId);
            if ($p === null || self::approverRole($user, $p) === null) {
                throw HttpException::notFound();
            }
            if ((int) $p['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if (!in_array($p['status'], PlacementRepository::OPEN, true)) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Periode tidak dapat diubah pada penempatan yang sudah berakhir.');
            }
            if ($p['actual_started_at'] !== null) {
                if ($start !== $p['start_date']) {
                    throw new ValidationException(['proposed_start_date' => 'Magang sudah dimulai: hanya tanggal selesai yang dapat diubah.']);
                }
                self::validatePeriod($start, $end, true);
            } else {
                self::validatePeriod($start, $end);
            }
            if ($start === $p['start_date'] && $end === $p['end_date']) {
                throw new ValidationException(['proposed_end_date' => 'Periode baru sama dengan periode saat ini.']);
            }
            if (PlacementRepository::pendingChange($placementId) !== null) {
                throw HttpException::conflict('CHANGE_PENDING', 'Masih ada permintaan perubahan yang belum selesai.');
            }
            $id = Db::insert(
                'INSERT INTO placement_change_requests (placement_id, proposed_start_date, proposed_end_date, previous_start_date, previous_end_date, placement_version, reason, requested_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$placementId, $start, $end, $p['start_date'], $p['end_date'], $p['version'], $reason, $user['id'], Clock::nowDb(), Clock::nowDb()]
            );
            foreach (['participant', 'hr', 'department'] as $role) {
                Db::insert('INSERT INTO placement_change_approvals (change_request_id, approver_role) VALUES (?, ?)', [$id, $role]);
            }
            AuditService::record((int) $user['id'], 'placement.change_requested', 'placement', $placementId, ['start' => $p['start_date'], 'end' => $p['end_date']], ['start' => $start, 'end' => $end, 'change_id' => $id], $reason);
            $recipients = array_merge(UserRepository::activeIds('hr'), [(int) $p['supervisor_user_id'], (int) $p['participant_id']]);
            NotificationService::send(array_diff($recipients, [(int) $user['id']]), "change:{$id}:created", 'change_request', 'Permintaan perubahan periode',
                $user['name'] . ' mengusulkan periode ' . fmt_date($start) . ' – ' . fmt_date($end) . '. Alasan: ' . $reason, 'change', $placementId);
            return $id;
        });
    }

    /** POST /change-requests/{id}/decision — tiap pihak memutuskan versi yang sama. */
    public static function decideChange(array $user, int $changeId, array $in): void
    {
        $decision = (string) ($in['decision'] ?? '');
        $reason = trim((string) ($in['reason'] ?? ''));
        $v = new Validator(['decision' => $decision, 'reason' => $reason]);
        $v->in('decision', ['approved', 'rejected'], 'Pilih keputusan.');
        if ($decision === 'rejected') {
            $v->required('reason', 'Alasan wajib diisi bila menolak.');
        }
        $v->length('reason', 5, 2000, 'Alasan 5–2.000 karakter.')->validate();

        Db::transaction(static function () use ($user, $changeId, $in, $decision, $reason): void {
            OperationService::once((int) $user['id'], 'placement.change_decision', (string) ($in['operation_key'] ?? ''), ['change_id' => $changeId, 'decision' => $decision], static function () use ($user, $changeId, $in, $decision, $reason): array {
                $c = PlacementRepository::lockChange($changeId);
                $p = $c ? PlacementRepository::lock((int) $c['placement_id']) : null;
                $role = $p ? self::approverRole($user, $p) : null;
                if ($c === null || $role === null) {
                    throw HttpException::notFound();
                }
                if ((int) $c['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($c['status'] !== 'pending') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Permintaan ini sudah tidak menunggu keputusan.');
                }
                $row = Db::one('SELECT * FROM placement_change_approvals WHERE change_request_id = ? AND approver_role = ? FOR UPDATE', [$changeId, $role]);
                if ($row === null || $row['decision'] !== 'pending') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Keputusanmu untuk permintaan ini sudah tercatat.');
                }
                Db::exec('UPDATE placement_change_approvals SET decision = ?, actor_user_id = ?, decided_at = ?, reason = ? WHERE id = ?', [$decision, $user['id'], Clock::nowDb(), $reason !== '' ? $reason : null, $row['id']]);
                $all = array_column(Db::all('SELECT decision FROM placement_change_approvals WHERE change_request_id = ?', [$changeId]), 'decision');
                $new = in_array('rejected', $all, true) ? 'rejected' : (count(array_unique($all)) === 1 && $all[0] === 'approved' ? 'approved' : 'pending');
                Db::exec('UPDATE placement_change_requests SET status = ?, version = version + 1, updated_at = ? WHERE id = ?', [$new, Clock::nowDb(), $changeId]);
                AuditService::record((int) $user['id'], 'placement.change_decision', 'placement', (int) $p['id'], null, ['change_id' => $changeId, 'role' => $role, 'decision' => $decision, 'status' => $new], $reason !== '' ? $reason : null);
                if ($new !== 'pending') {
                    NotificationService::send(array_merge(UserRepository::activeIds('hr'), [(int) $p['participant_id'], (int) $p['supervisor_user_id']]), "change:{$changeId}:{$new}", 'change_request',
                        $new === 'approved' ? 'Perubahan periode disetujui semua pihak' : 'Perubahan periode ditolak',
                        $new === 'approved' ? 'HR akan menerapkan periode baru.' : 'Permintaan perubahan periode tidak disetujui.' . ($reason !== '' ? " Alasan: {$reason}" : ''), 'change', (int) $p['id']);
                }
                return ['change', $changeId];
            });
        });
    }

    /** POST /change-requests/{id}/cancel — pemohon atau HR, hanya saat pending. */
    public static function cancelChange(array $user, int $changeId, array $in): void
    {
        Db::transaction(static function () use ($user, $changeId, $in): void {
            $c = PlacementRepository::lockChange($changeId);
            $p = $c ? PlacementRepository::find((int) $c['placement_id']) : null;
            if ($c === null || $p === null || self::approverRole($user, $p) === null) {
                throw HttpException::notFound();
            }
            if ($user['role'] !== 'hr' && (int) $c['requested_by'] !== (int) $user['id']) {
                throw HttpException::forbidden('Hanya pemohon atau HR yang dapat membatalkan permintaan ini.');
            }
            if ((int) $c['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if (!in_array($c['status'], ['pending', 'approved'], true)) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Permintaan ini sudah selesai.');
            }
            Db::exec("UPDATE placement_change_requests SET status = 'cancelled', version = version + 1, updated_at = ? WHERE id = ?", [Clock::nowDb(), $changeId]);
            AuditService::record((int) $user['id'], 'placement.change_cancelled', 'placement', (int) $p['id'], null, ['change_id' => $changeId], trim((string) ($in['reason'] ?? '')) ?: null);
        });
    }

    /**
     * POST /hr/change-requests/{id}/apply — semua pihak approved, versi penempatan cocok.
     * Ganti tahun kuota sebelum mulai: lock kuota lama & baru berurutan, release + alokasi baru atomik.
     */
    public static function applyChange(array $hr, int $changeId, array $in): void
    {
        self::assertHr($hr);
        Db::transaction(static function () use ($hr, $changeId, $in): void {
            OperationService::once((int) $hr['id'], 'placement.change_apply', (string) ($in['operation_key'] ?? ''), ['change_id' => $changeId], static function () use ($hr, $changeId, $in): array {
                $c = PlacementRepository::lockChange($changeId);
                if ($c === null) {
                    throw HttpException::notFound();
                }
                if ((int) $c['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                if ($c['status'] !== 'approved') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Perubahan hanya dapat diterapkan setelah disetujui peserta, HR, dan departemen.');
                }
                $pre = Db::one('SELECT quota_year, department_id FROM placements WHERE id = ?', [$c['placement_id']]);
                $newYear = (int) substr($c['proposed_start_date'], 0, 4);
                // Lock baris kuota berurutan (tahun kecil dulu) sebelum placement agar urutan lock konsisten.
                $years = array_unique([(int) $pre['quota_year'], $newYear]);
                sort($years);
                foreach ($years as $y) {
                    Db::one('SELECT year FROM annual_quotas WHERE year = ? FOR UPDATE', [$y]);
                }
                $p = PlacementRepository::lock((int) $c['placement_id']);
                if ((int) $p['version'] !== (int) $c['placement_version']) {
                    throw HttpException::conflict('STALE_VERSION', 'Penempatan sudah berubah sejak permintaan dibuat. Buat permintaan baru.');
                }
                if (!in_array($p['status'], PlacementRepository::OPEN, true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penempatan sudah berakhir.');
                }
                $start = $c['proposed_start_date'];
                $end = $c['proposed_end_date'];
                if ($p['actual_started_at'] !== null && $start !== $p['start_date']) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Magang sudah dimulai: tanggal mulai tidak dapat diubah.');
                }
                if (!DatePeriodService::meetsMinimum($start, $end)) {
                    throw HttpException::conflict('INVALID_PERIOD', 'Durasi baru kurang dari 3 bulan kalender.');
                }
                if ($newYear !== (int) $p['quota_year']) {
                    if ($p['actual_started_at'] !== null) {
                        throw HttpException::conflict('INVALID_TRANSITION', 'Tahun kuota tidak dapat berubah setelah magang dimulai.');
                    }
                    $old = PlacementRepository::activeAllocation((int) $p['id']);
                    $dept = self::lockQuota($newYear, (int) $p['department_id']);
                    if ($old !== null) {
                        self::release($old, (int) $hr['id'], "Pindah tahun kuota {$p['quota_year']} → {$newYear}", 'year_transfer');
                    }
                    self::allocate((int) $p['id'], (int) $p['participant_id'], $newYear, $dept, (int) $hr['id'], $old ? (int) $old['id'] : null);
                }
                ReportScheduleService::regenerate((int) $p['id'], $start, $end);
                $status = $p['status'];
                if ($status === 'pending_completion' && $end >= Clock::todayLocal()) {
                    $status = 'active';
                }
                Db::exec('UPDATE placements SET start_date = ?, end_date = ?, quota_year = ?, status = ?, version = version + 1 WHERE id = ?', [$start, $end, $newYear, $status, $p['id']]);
                Db::exec("UPDATE placement_change_requests SET status = 'applied', applied_at = ?, version = version + 1 WHERE id = ?", [Clock::nowDb(), $changeId]);
                AuditService::record((int) $hr['id'], 'placement.change_applied', 'placement', (int) $p['id'], ['start' => $p['start_date'], 'end' => $p['end_date'], 'quota_year' => (int) $p['quota_year']], ['start' => $start, 'end' => $end, 'quota_year' => $newYear], $c['reason']);
                NotificationService::send([(int) $p['participant_id'], (int) $p['supervisor_user_id']], "change:{$changeId}:applied", 'change_request', 'Periode magang diperbarui',
                    'Periode magang sekarang ' . fmt_date($start) . ' – ' . fmt_date($end) . '.', 'change', (int) $p['id']);
                return ['change', $changeId];
            });
        });
    }
}
