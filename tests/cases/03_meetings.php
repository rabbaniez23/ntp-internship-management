<?php
declare(strict_types=1);

/* Fase 3 — pertemuan & keputusan akhir (BR-09…BR-13). Di-require oleh tests/run.php. */

use App\Repositories\ApplicationRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\ReviewRepository;
use App\Services\ApplicationService;
use App\Services\MeetingService;
use App\Services\ReviewService;
use App\Support\Clock;
use App\Support\Db;

/** Input jadwal pada tanggal lokal tertentu. */
$slot = static function (string $date, string $start = '09:00', string $end = '10:00', array $extra = []): array {
    return $extra + ['date' => $date, 'start_time' => $start, 'end_time' => $end, 'mode' => 'online', 'meeting_url' => 'https://meet.example.com/abc', 'location' => '', 'public_note' => ''];
};
$future = static fn (int $days) => Clock::nowUtc()->modify("+{$days} days")->setTimezone(Clock::localZone())->format('Y-m-d');
/** Majukan jam aplikasi ke setelah pertemuan dimulai. */
$after = static function (array $m): void {
    Clock::freeze((new DateTimeImmutable($m['starts_at'], new DateTimeZone('UTC')))->modify('+2 hours'));
};
$scheduleFor = static function (int $appId, string $date, string $start = '09:00', string $end = '10:00') use ($hrUser, $deptUser, $slot): int {
    $app = ApplicationRepository::find($appId);
    return MeetingService::schedule($hrUser, $appId, $slot($date, $start, $end, ['expected_version' => (string) $app['version'], 'hr_user_ids' => [(string) $hrUser['id']], 'department_user_ids' => [(string) \App\Repositories\UserRepository::activeList('department', (int) $app['department_id'])[0]['id']]]));
};
$confirmAll = static function (int $mid): void {
    $m = MeetingRepository::find($mid);
    foreach (MeetingRepository::participants($mid, (int) $m['version']) as $p) {
        MeetingService::respond(\App\Repositories\UserRepository::find((int) $p['user_id']), $mid, 'confirmed', '', (int) $m['version']);
    }
};
$finalDecide = static function (array $actor, int $id, string $decision, string $reason = ''): string {
    $app = ApplicationRepository::find($id);
    return ReviewService::decideFinal($actor, $id, ['decision' => $decision, 'public_reason' => $reason, 'internal_note' => '',
        'phase_version' => (string) $app['current_final_version'], 'expected_version' => (string) $app['version'], 'operation_key' => op()]);
};

$test('pertemuan: hanya setelah berkas disetujui, wajib dept dari departemen lamaran', function () use ($participantWithDraft, $approvedApp, $deptIt, $deptUser, $hrUser, $keu, $slot, $future, $version) {
    [$u, $id] = $participantWithDraft('m-early@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    throws(409, fn () => MeetingService::schedule($hrUser, $id, $slot($future(5), '09:00', '10:00', ['expected_version' => (string) $version($id), 'department_user_ids' => [(string) $deptUser['id']]])), 'belum disetujui');
    [, $ok] = $approvedApp('m-ok@test.local', $deptIt, $deptUser);
    throws(422, fn () => MeetingService::schedule($hrUser, $ok, $slot($future(5), '09:00', '10:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => [(string) $keu['id']]])), 'dept lain');
    throws(422, fn () => MeetingService::schedule($hrUser, $ok, $slot($future(5), '09:00', '10:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => []])), 'tanpa dept');
    throws(422, fn () => MeetingService::schedule($hrUser, $ok, $slot($future(5), '09:00', '10:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => [(string) $deptUser['id']], 'meeting_url' => 'http://tidak-aman'])), 'url bukan https');
    throws(422, fn () => MeetingService::schedule($hrUser, $ok, $slot($future(5), '10:00', '09:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => [(string) $deptUser['id']]])), 'selesai sebelum mulai');
    throws(422, fn () => MeetingService::schedule($hrUser, $ok, $slot('2020-01-01', '09:00', '10:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => [(string) $deptUser['id']]])), 'masa lalu');
    throws(403, fn () => MeetingService::schedule($deptUser, $ok, $slot($future(5), '09:00', '10:00', ['expected_version' => (string) $version($ok), 'department_user_ids' => [(string) $deptUser['id']]])), 'departemen tidak boleh menjadwalkan');
});

$test('pertemuan: jadwal bentrok untuk akun yang sama ditolak', function () use ($approvedApp, $deptIt, $deptUser, $scheduleFor, $future) {
    [, $a] = $approvedApp('m-c1@test.local', $deptIt, $deptUser);
    [, $b] = $approvedApp('m-c2@test.local', $deptIt, $deptUser);
    $scheduleFor($a, $future(10), '09:00', '10:00');
    throws(422, fn () => $scheduleFor($b, $future(10), '09:30', '10:30'), 'beririsan');
    check($scheduleFor($b, $future(10), '10:00', '11:00') > 0, 'bersambung tanpa irisan boleh');
    same('meeting_scheduled', ApplicationRepository::find($a)['status'], 'status lamaran');
    throws(409, fn () => $scheduleFor($a, $future(12)), 'tidak boleh dua jadwal aktif');
});

$test('pertemuan: reschedule menaikkan versi, respons lama tidak berlaku', function () use ($approvedApp, $deptIt, $deptUser, $hrUser, $scheduleFor, $future, $slot) {
    [$u, $id] = $approvedApp('m-rs@test.local', $deptIt, $deptUser);
    $mid = $scheduleFor($id, $future(15));
    MeetingService::respond($u, $mid, 'confirmed', '', 1);
    MeetingService::reschedule($hrUser, $mid, $slot($future(16), '13:00', '14:00', ['expected_version' => '1', 'reason' => 'Ruang rapat dipakai.']));
    $m = MeetingRepository::find($mid);
    same(2, (int) $m['version'], 'versi 2');
    same('pending', MeetingRepository::participantRow($mid, 2, (int) $u['id'])['response'], 'respons reset');
    same('confirmed', MeetingRepository::participantRow($mid, 1, (int) $u['id'])['response'], 'riwayat v1 tetap');
    throws(409, fn () => MeetingService::respond($u, $mid, 'confirmed', '', 1), 'respons pakai versi lama');
    MeetingService::respond($u, $mid, 'reschedule_requested', 'Bentrok jadwal kuliah.', 2);
    throws(422, fn () => MeetingService::respond($u, $mid, 'reschedule_requested', '', 2), 'alasan wajib');
});

$test('keputusan akhir tidak bisa sebelum pertemuan selesai', function () use ($approvedApp, $deptIt, $deptUser, $hrUser, $scheduleFor, $future, $finalDecide, $after) {
    [, $id] = $approvedApp('m-early-final@test.local', $deptIt, $deptUser);
    $mid = $scheduleFor($id, $future(20));
    throws(409, fn () => $finalDecide($hrUser, $id, 'approved'), 'final sebelum selesai');
    $m = MeetingRepository::find($mid);
    throws(409, fn () => MeetingService::complete($hrUser, $mid, ['internal_outcome' => 'Kandidat komunikatif dan siap.', 'expected_version' => '1', 'operation_key' => op()]), 'selesai sebelum mulai');
    $after($m);
    throws(422, fn () => MeetingService::complete($hrUser, $mid, ['internal_outcome' => 'Kandidat komunikatif dan siap.', 'expected_version' => '1', 'operation_key' => op()]), 'belum semua konfirmasi tanpa alasan');
    MeetingService::complete($hrUser, $mid, ['internal_outcome' => 'Kandidat komunikatif dan siap.', 'override_reason' => 'Semua hadir walau belum konfirmasi di sistem.', 'expected_version' => '1', 'operation_key' => op()]);
    Clock::freeze(null);
    $app = ApplicationRepository::find($id);
    same('awaiting_final_decision', $app['status'], 'menunggu keputusan akhir');
    same(['department' => 'pending', 'hr' => 'pending'], (function ($d) { ksort($d); return $d; })(ReviewRepository::decisions($id, 'final', (int) $app['current_final_version'])), 'dua review final');
});

$test('keputusan akhir: dua setuju -> final_approved (tanpa kuota), satu tolak -> rejected', function () use ($approvedApp, $deptIt, $deptUser, $hrUser, $scheduleFor, $future, $finalDecide, $after, $confirmAll) {
    $usedBefore = (int) Db::value('SELECT COUNT(*) FROM quota_allocations');
    foreach (['ok' => ['approved', 'approved', 'final_approved'], 'no' => ['approved', 'rejected', 'rejected']] as $k => [$h, $d, $expect]) {
        [, $id] = $approvedApp("m-final-{$k}@test.local", $deptIt, $deptUser);
        $mid = $scheduleFor($id, $future($k === 'ok' ? 25 : 26));
        $confirmAll($mid);
        $after(MeetingRepository::find($mid));
        MeetingService::complete($hrUser, $mid, ['internal_outcome' => 'Pertemuan berjalan baik.', 'expected_version' => '1', 'operation_key' => op()]);
        Clock::freeze(null);
        $finalDecide($hrUser, $id, $h, $h === 'rejected' ? 'Tidak sesuai kebutuhan.' : '');
        throws(422, fn () => $finalDecide($deptUser, $id, 'rejected', ''), 'tolak tanpa alasan');
        same($expect, $finalDecide($deptUser, $id, $d, $d === 'rejected' ? 'Kompetensi belum sesuai kebutuhan tim.' : ''), "hasil {$k}");
        throws(409, fn () => $finalDecide($hrUser, $id, 'approved'), 'tidak bisa memutus lagi');
    }
    same($usedBefore, (int) Db::value('SELECT COUNT(*) FROM quota_allocations'), 'final_approved tidak memakai kuota');
});

$test('pertemuan dibatalkan/tidak hadir -> kembali berkas disetujui, bisa dijadwal ulang', function () use ($approvedApp, $deptIt, $deptUser, $hrUser, $scheduleFor, $future, $after) {
    [$u, $id] = $approvedApp('m-cancel@test.local', $deptIt, $deptUser);
    $mid = $scheduleFor($id, $future(30));
    throws(422, fn () => MeetingService::cancel($hrUser, $mid, ['reason' => 'x', 'expected_version' => '1']), 'alasan pendek');
    MeetingService::cancel($hrUser, $mid, ['reason' => 'HR berhalangan hadir.', 'expected_version' => '1']);
    same('document_approved', ApplicationRepository::find($id)['status'], 'kembali disetujui');
    $mid2 = $scheduleFor($id, $future(31));
    throws(409, fn () => MeetingService::noShow($hrUser, $mid2, ['reason' => 'Peserta tidak datang.', 'expected_version' => '1', 'absent_user_ids' => [(string) $u['id']]]), 'no-show sebelum mulai');
    $after(MeetingRepository::find($mid2));
    MeetingService::noShow($hrUser, $mid2, ['reason' => 'Peserta tidak datang tanpa kabar.', 'expected_version' => '1', 'absent_user_ids' => [(string) $u['id']]]);
    Clock::freeze(null);
    same('no_show', MeetingRepository::find($mid2)['status'], 'no_show');
    same('document_approved', ApplicationRepository::find($id)['status'], 'tidak auto-reject');
});

$test('HR menghentikan seleksi sebelum penempatan; rapat ikut batal', function () use ($approvedApp, $deptIt, $deptUser, $hrUser, $scheduleFor, $future, $version) {
    [, $id] = $approvedApp('m-stop@test.local', $deptIt, $deptUser);
    $mid = $scheduleFor($id, $future(35));
    throws(403, fn () => ReviewService::rejectBeforePlacement($deptUser, $id, ['reason' => 'Mencoba sebagai departemen.', 'expected_version' => (string) $version($id), 'operation_key' => op()]), 'departemen tidak boleh');
    ReviewService::rejectBeforePlacement($hrUser, $id, ['reason' => 'Kuota tahun ini tidak mencukupi untuk bidang ini.', 'expected_version' => (string) $version($id), 'operation_key' => op()]);
    same('rejected', ApplicationRepository::find($id)['status'], 'ditolak');
    same('cancelled', MeetingRepository::find($mid)['status'], 'rapat batal');
    same('approved', ReviewRepository::decisions($id, 'document', 1)['hr'], 'review historis tetap');
});
