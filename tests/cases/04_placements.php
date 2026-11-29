<?php
declare(strict_types=1);

/* Fase 4 — kuota & penempatan (BR-14…BR-24, BR-28). Di-require oleh tests/run.php. */

use App\Repositories\ApplicationRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\PlacementRepository;
use App\Services\ApplicationService;
use App\Services\MeetingService;
use App\Services\PlacementService;
use App\Services\QuotaService;
use App\Support\Clock;
use App\Support\Config;
use App\Support\Db;

$quota = static function (int $year, int $cap, array $alloc, int $open = 1) use ($hrUser): void {
    $row = Db::one('SELECT version FROM annual_quotas WHERE year = ?', [$year]);
    QuotaService::save($hrUser, $year, ['capacity' => (string) $cap, 'is_open' => $open ? '1' : '', 'allocations' => $alloc,
        'reason' => 'Konfigurasi untuk pengujian.', 'expected_version' => (string) ($row['version'] ?? 0), 'operation_key' => op()]);
};
/** Lamaran sampai lolos seleksi (final_approved). */
$finalApproved = static function (string $email, int $dept, array $deptReviewer) use ($approvedApp, $scheduleFor, $confirmAll, $after, $finalDecide, $hrUser): array {
    static $day = 40;
    [$u, $id] = $approvedApp($email, $dept, $deptReviewer);
    $mid = $scheduleFor($id, Clock::nowUtc()->modify('+' . ($day++) . ' days')->setTimezone(Clock::localZone())->format('Y-m-d'));
    $confirmAll($mid);
    $after(MeetingRepository::find($mid));
    MeetingService::complete($hrUser, $mid, ['internal_outcome' => 'Kandidat cocok dengan kebutuhan.', 'expected_version' => '1', 'operation_key' => op()]);
    Clock::freeze(null);
    $finalDecide($hrUser, $id, 'approved');
    $finalDecide($deptReviewer, $id, 'approved');
    return [$u, $id];
};
$acceptIn = static fn (int $id, array $extra = []) => $extra + ['start_date' => '2027-01-04', 'end_date' => '2027-04-03', 'supervisor_user_id' => '0',
    'expected_version' => (string) ApplicationRepository::find($id)['version'], 'operation_key' => op()];
$used = static fn (int $year, int $dept) => [(int) Db::value('SELECT used_count FROM annual_quotas WHERE year = ?', [$year]), (int) Db::value('SELECT used_count FROM department_quotas WHERE quota_year = ? AND department_id = ?', [$year, $dept])];
$pv = static fn (int $pid) => (string) PlacementRepository::find($pid)['version'];

$test('kuota: alokasi tidak boleh melebihi kapasitas global, versi diperiksa', function () use ($hrUser, $deptIt, $deptKeu, $quota) {
    throws(422, fn () => QuotaService::save($hrUser, 2027, ['capacity' => '3', 'is_open' => '1', 'allocations' => [$deptIt => '3', $deptKeu => '1'], 'reason' => 'Uji kelebihan alokasi.', 'expected_version' => '0', 'operation_key' => op()]), 'total > global');
    throws(422, fn () => QuotaService::save($hrUser, 2027, ['capacity' => '-1', 'allocations' => [], 'reason' => 'Uji angka negatif.', 'expected_version' => '0', 'operation_key' => op()]), 'negatif');
    throws(409, fn () => QuotaService::save($hrUser, 2027, ['capacity' => '3', 'allocations' => [], 'reason' => 'Uji versi salah.', 'expected_version' => '5', 'operation_key' => op()]), 'buat dengan versi bukan 0');
    $quota(2027, 3, [$deptIt => '2', $deptKeu => '1']);
    same(3, (int) Db::value('SELECT capacity FROM annual_quotas WHERE year = 2027'), 'kapasitas');
    throws(409, fn () => QuotaService::save($hrUser, 2027, ['capacity' => '4', 'allocations' => [], 'reason' => 'Versi lama dipakai.', 'expected_version' => '0', 'operation_key' => op()]), 'versi basi');
    throws(403, fn () => QuotaService::save($GLOBALS['deptUserForTest'] ?? ['role' => 'department'], 2027, []), 'departemen tidak boleh');
});

$test('pengesahan: kuota dipakai saat disahkan, assignment laporan dibuat', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $acceptIn, $used) {
    [$u, $id] = $finalApproved('p-ok@test.local', $deptIt, $deptUser);
    same('final_approved', ApplicationRepository::find($id)['status'], 'lolos seleksi');
    throws(422, fn () => PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => '999999'])), 'pembimbing tidak valid');
    throws(422, fn () => PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id'], 'end_date' => '2027-03-01'])), 'durasi kurang');
    [$g0, $d0] = $used(2027, $deptIt);
    $pid = PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id']]));
    same('accepted', ApplicationRepository::find($id)['status'], 'accepted');
    same('pending_confirmation', PlacementRepository::find($pid)['status'], 'menunggu konfirmasi');
    same([$g0 + 1, $d0 + 1], $used(2027, $deptIt), 'kuota global & departemen +1');
    same(13, (int) Db::value("SELECT COUNT(*) FROM report_assignments WHERE placement_id = ? AND kind = 'weekly'", [$pid]), '13 minggu (4 Jan–3 Apr = 90 hari)');
    same(1, (int) Db::value("SELECT COUNT(*) FROM report_assignments WHERE placement_id = ? AND kind = 'final'", [$pid]), 'laporan akhir');
    $last = Db::one("SELECT * FROM report_assignments WHERE placement_id = ? AND kind = 'weekly' ORDER BY week_index DESC LIMIT 1", [$pid]);
    same(['2027-03-29', '2027-04-03'], [$last['period_start'], $last['period_end']], 'minggu terakhir parsial');
    same('2027-04-05 16:59:59.999999', $last['due_at'], 'deadline +2 hari 23.59.59 WIB (UTC)');
    $GLOBALS['placementOk'] = [$u, $id, $pid];
});

$test('pengesahan: kuota penuh -> tetap lolos seleksi, tanpa pemotongan parsial', function () use ($finalApproved, $deptKeu, $keu, $hrUser, $acceptIn, $used) {
    [, $a] = $finalApproved('p-keu1@test.local', $deptKeu, $keu);
    [, $b] = $finalApproved('p-keu2@test.local', $deptKeu, $keu);
    PlacementService::accept($hrUser, $a, $acceptIn($a, ['supervisor_user_id' => (string) $keu['id']]));
    [$g, $d] = $used(2027, $deptKeu);
    $e = throws(409, fn () => PlacementService::accept($hrUser, $b, $acceptIn($b, ['supervisor_user_id' => (string) $keu['id']])), 'departemen penuh');
    same('QUOTA_FULL', $e->errorCode, 'kode');
    same('final_approved', ApplicationRepository::find($b)['status'], 'tetap final_approved');
    same([$g, $d], $used(2027, $deptKeu), 'kuota tidak berubah');
    same(null, PlacementRepository::forApplication($b), 'tidak ada placement');
    $GLOBALS['keuWaiting'] = $b;
});

$test('pengesahan: klik ganda tidak membuat placement ganda', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $acceptIn, $quota, $deptKeu) {
    $quota(2027, 6, [$deptIt => '4', $deptKeu => '1']);
    [, $id] = $finalApproved('p-dbl@test.local', $deptIt, $deptUser);
    $in = $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id']]);
    $p1 = PlacementService::accept($hrUser, $id, $in);
    $p2 = PlacementService::accept($hrUser, $id, $in);
    same($p1, $p2, 'replay mengembalikan placement yang sama');
    same(1, (int) Db::value('SELECT COUNT(*) FROM quota_allocations WHERE placement_id = ?', [$p1]), 'satu alokasi');
});

$test('rebutan sisa kuota terakhir: dua proses paralel, hanya satu diterima', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $quota, $deptKeu, $used) {
    [$g, $d] = $used(2027, $deptIt);
    $quota(2027, max($g + 1, 6), [$deptIt => (string) ($d + 1), $deptKeu => '1']); // sisa IT tepat 1
    [, $a] = $finalApproved('p-race1@test.local', $deptIt, $deptUser);
    [, $b] = $finalApproved('p-race2@test.local', $deptIt, $deptUser);
    $storage = (string) Config::get('paths.storage');
    @unlink($storage . '/go.flag');
    $php = PHP_BINARY;
    $worker = dirname(__DIR__) . '/helpers/accept-worker.php';
    $procs = [];
    foreach ([$a, $b] as $appId) {
        $cmd = [$php, $worker, (string) Config::get('db.name'), (string) $hrUser['id'], (string) $appId, '2027-01-04', '2027-04-03', (string) $deptUser['id'], $storage];
        $procs[] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $outs[] = $pipes;
    }
    usleep(300000);
    touch($storage . '/go.flag');
    $results = [];
    foreach ($procs as $i => $proc) {
        $results[] = trim(stream_get_contents($outs[$i][1]) . stream_get_contents($outs[$i][2]));
        proc_close($proc);
    }
    @unlink($storage . '/go.flag');
    $ok = count(array_filter($results, static fn ($r) => str_starts_with($r, 'OK')));
    same(1, $ok, 'tepat satu berhasil: ' . implode(' | ', $results));
    check((bool) array_filter($results, static fn ($r) => str_contains($r, 'QUOTA_FULL')), 'yang lain QUOTA_FULL: ' . implode(' | ', $results));
    same([$g + 1, $d + 1], $used(2027, $deptIt), 'kuota bertambah tepat 1');
    same((int) Db::value('SELECT COUNT(*) FROM quota_allocations WHERE quota_year = 2027 AND released_at IS NULL'), (int) Db::value('SELECT used_count FROM annual_quotas WHERE year = 2027'), 'cache = ledger');
});

$test('konfirmasi peserta -> mulai (HR) -> batal ditolak, hentikan tidak mengembalikan kuota', function () use ($hrUser, $deptIt, $used, $pv) {
    [$u, , $pid] = $GLOBALS['placementOk'];
    throws(409, fn () => PlacementService::start($hrUser, $pid, ['actual_start_date' => Clock::todayLocal(), 'expected_version' => $pv($pid), 'operation_key' => op()]), 'mulai sebelum konfirmasi');
    throws(404, fn () => PlacementService::confirm(['id' => 999999, 'role' => 'participant'], $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]), 'peserta lain');
    PlacementService::confirm($u, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]);
    same('scheduled', PlacementRepository::find($pid)['status'], 'terjadwal');
    Clock::freeze(new DateTimeImmutable('2027-01-05 03:00:00', new DateTimeZone('UTC')));
    throws(422, fn () => PlacementService::start($hrUser, $pid, ['actual_start_date' => '2027-01-04', 'expected_version' => $pv($pid), 'operation_key' => op()]), 'tanggal mundur tanpa alasan');
    PlacementService::start($hrUser, $pid, ['actual_start_date' => '2027-01-04', 'reason' => 'Dicatat terlambat sehari oleh HR.', 'expected_version' => $pv($pid), 'operation_key' => op()]);
    same('active', PlacementRepository::find($pid)['status'], 'aktif');
    throws(409, fn () => PlacementService::cancel($hrUser, $pid, ['reason' => 'Mencoba batal setelah mulai.', 'expected_version' => $pv($pid), 'operation_key' => op()]), 'batal setelah mulai');
    $before = $used(2027, $deptIt);
    throws(409, fn () => PlacementService::complete($hrUser, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]), 'selesai saat masih aktif');
    PlacementService::terminate($hrUser, $pid, ['effective_end_date' => '2027-02-10', 'reason' => 'Peserta mengundurkan diri karena alasan kesehatan.', 'expected_version' => $pv($pid), 'operation_key' => op()]);
    Clock::freeze(null);
    same('terminated', PlacementRepository::find($pid)['status'], 'dihentikan');
    same($before, $used(2027, $deptIt), 'kuota tetap terpakai');
    throws(409, fn () => ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-06-01', 'proposed_end_date' => '2027-08-31']), 'pernah mulai: tidak bisa melamar lagi (D-19)');
});

$test('batal sebelum mulai melepas kuota tepat sekali; peserta boleh melamar lagi', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $acceptIn, $used, $pv, $quota, $deptKeu) {
    [$g, $d] = $used(2027, $deptIt);
    $quota(2027, max($g + 2, 7), [$deptIt => (string) ($d + 1), $deptKeu => '1']);
    [$u, $id] = $finalApproved('p-cancel@test.local', $deptIt, $deptUser);
    $pid = PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id']]));
    $mid = $used(2027, $deptIt);
    throws(422, fn () => PlacementService::cancel($hrUser, $pid, ['reason' => 'pendek', 'expected_version' => $pv($pid), 'operation_key' => op()]), 'alasan pendek');
    $key = op();
    PlacementService::cancel($hrUser, $pid, ['reason' => 'Peserta diterima kerja penuh waktu.', 'expected_version' => $pv($pid), 'operation_key' => $key]);
    same([$mid[0] - 1, $mid[1] - 1], $used(2027, $deptIt), 'kuota kembali');
    same('cancelled', PlacementRepository::find($pid)['status'], 'dibatalkan');
    same('accepted', ApplicationRepository::find($id)['status'], 'riwayat lamaran tetap accepted');
    same('cancel_before_start', Db::value('SELECT release_kind FROM quota_allocations WHERE placement_id = ?', [$pid]), 'jenis release');
    check(ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-06-01', 'proposed_end_date' => '2027-08-31']) > 0, 'boleh melamar lagi');
});

$test('perubahan periode: tiga persetujuan, pindah tahun kuota atomik', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $acceptIn, $used, $pv, $quota, $deptKeu) {
    [$g, $d] = $used(2027, $deptIt);
    $quota(2027, max($g + 2, 8), [$deptIt => (string) ($d + 1), $deptKeu => '1']);
    $quota(2028, 5, [$deptIt => '2']);
    [$u, $id] = $finalApproved('p-change@test.local', $deptIt, $deptUser);
    $pid = PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id'], 'start_date' => '2027-12-01', 'end_date' => '2028-02-29']));
    same(2027, (int) PlacementRepository::find($pid)['quota_year'], 'tahun kuota = tahun mulai (lintas tahun)');
    throws(422, fn () => PlacementService::requestChange($u, $pid, ['proposed_start_date' => '2028-01-03', 'proposed_end_date' => '2028-02-29', 'reason' => 'Menyesuaikan jadwal kuliah semester.', 'expected_version' => $pv($pid)]), 'durasi kurang');
    $cid = PlacementService::requestChange($u, $pid, ['proposed_start_date' => '2028-01-03', 'proposed_end_date' => '2028-04-02', 'reason' => 'Menyesuaikan jadwal kuliah semester.', 'expected_version' => $pv($pid)]);
    $cv = static fn () => (string) Db::value('SELECT version FROM placement_change_requests WHERE id = ?', [$cid]);
    throws(409, fn () => PlacementService::applyChange($hrUser, $cid, ['expected_version' => $cv(), 'operation_key' => op()]), 'belum disetujui semua');
    PlacementService::decideChange($u, $cid, ['decision' => 'approved', 'expected_version' => $cv(), 'operation_key' => op()]);
    PlacementService::decideChange($hrUser, $cid, ['decision' => 'approved', 'expected_version' => $cv(), 'operation_key' => op()]);
    same('pending', Db::value('SELECT status FROM placement_change_requests WHERE id = ?', [$cid]), 'menunggu departemen');
    PlacementService::decideChange($deptUser, $cid, ['decision' => 'approved', 'expected_version' => $cv(), 'operation_key' => op()]);
    $before27 = $used(2027, $deptIt);
    PlacementService::applyChange($hrUser, $cid, ['expected_version' => $cv(), 'operation_key' => op()]);
    $p = PlacementRepository::find($pid);
    same(['2028-01-03', '2028-04-02', 2028], [$p['start_date'], $p['end_date'], (int) $p['quota_year']], 'periode & tahun baru');
    same([$before27[0] - 1, $before27[1] - 1], $used(2027, $deptIt), 'jatah 2027 dilepas');
    same([1, 1], $used(2028, $deptIt), 'jatah 2028 dipakai');
    same('year_transfer', Db::value("SELECT release_kind FROM quota_allocations WHERE placement_id = ? AND released_at IS NOT NULL", [$pid]), 'release transfer');
    same(13, (int) Db::value("SELECT COUNT(*) FROM report_assignments WHERE placement_id = ? AND kind = 'weekly'", [$pid]), 'minggu diregenerasi');
    same('2028-01-03', Db::value("SELECT period_start FROM report_assignments WHERE placement_id = ? AND week_index = 1 AND kind = 'weekly'", [$pid]), 'minggu 1 baru');
});

$test('sinkronisasi harian: aktif melewati akhir -> menunggu penyelesaian; rekonsiliasi kuota', function () use ($finalApproved, $deptKeu, $keu, $hrUser, $acceptIn, $pv, $quota, $deptIt) {
    $quota(2027, 10, [$deptIt => '6', $deptKeu => '3']);
    [$u, $id] = $finalApproved('p-sync@test.local', $deptKeu, $keu);
    $pid = PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $keu['id']]));
    PlacementService::confirm($u, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]);
    Clock::freeze(new DateTimeImmutable('2027-01-04 02:00:00', new DateTimeZone('UTC')));
    PlacementService::start($hrUser, $pid, ['actual_start_date' => '2027-01-04', 'expected_version' => $pv($pid), 'operation_key' => op()]);
    Clock::freeze(new DateTimeImmutable('2027-04-05 02:00:00', new DateTimeZone('UTC')));
    check(PlacementService::sync() >= 1, 'ada yang disinkronkan');
    same('pending_completion', PlacementRepository::find($pid)['status'], 'menunggu penyelesaian');
    same(0, PlacementService::sync(), 'idempoten');
    throws(409, fn () => PlacementService::complete($hrUser, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]), 'laporan belum disetujui');
    Clock::freeze(null);
    Db::exec('UPDATE annual_quotas SET used_count = used_count + 1 WHERE year = 2027 AND used_count < capacity');
    check(QuotaService::reconcile(2027) !== [], 'selisih terdeteksi');
    same([], QuotaService::reconcile(2027), 'setelah rekonsiliasi cocok');
    $GLOBALS['placementPending'] = [$u, $id, $pid];
});
