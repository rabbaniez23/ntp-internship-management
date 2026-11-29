<?php
declare(strict_types=1);

/*
 * Bagian seed demo untuk fase 3–5: pertemuan, keputusan akhir, penempatan, magang aktif,
 * laporan, dan penyelesaian. Di-require oleh scripts/seed-demo.php (variabel dari sana dipakai).
 * Semua lewat service aplikasi dengan jam yang dibekukan, sehingga riwayat & audit konsisten.
 * Acuan "hari ini" cerita demo: 29 November 2026.
 */

use App\Repositories\ApplicationRepository;
use App\Repositories\MeetingRepository;
use App\Repositories\PlacementRepository;
use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;
use App\Services\MeetingService;
use App\Services\PlacementService;
use App\Services\QuotaService;
use App\Services\ReportService;
use App\Services\ReviewService;
use App\Support\Clock;
use App\Support\Db;

/** @var callable $at @var callable $participant @var callable $draft @var callable $submit @var callable $decide @var callable $version */
/** @var array $hr @var array $bayu @var array $rahmat @var array $sinta @var array $nadia @var array $dimas @var array $depts @var array $later */

$k = static fn () => bin2hex(random_bytes(16));
$local = static fn (string $dt) => (new DateTimeImmutable($dt, Clock::localZone()));

// ---------- Kuota 2026 (untuk magang yang sudah berjalan/selesai) ----------
$at('2026-05-02 09:00');
QuotaService::save($hr, 2026, ['capacity' => '50', 'is_open' => '1', 'reason' => 'Pembukaan kuota penerimaan 2026.', 'expected_version' => '0', 'operation_key' => $k(),
    'allocations' => [$depts['IT'] => '15', $depts['KEU'] => '10', $depts['PMS'] => '12', $depts['SDM'] => '8']]);

/** Jadwalkan pertemuan pada waktu lokal; jam dibekukan 3 hari sebelumnya. */
$meet = static function (int $appId, string $startLocal, string $endLocal, array $deptUser, string $mode = 'online') use ($at, $hr, $k): int {
    $at($local = (new DateTimeImmutable($startLocal))->modify('-3 days')->format('Y-m-d 09:00'));
    $s = new DateTimeImmutable($startLocal);
    $e = new DateTimeImmutable($endLocal);
    return MeetingService::schedule($hr, $appId, [
        'date' => $s->format('Y-m-d'), 'start_time' => $s->format('H:i'), 'end_time' => $e->format('H:i'), 'mode' => $mode,
        'meeting_url' => $mode === 'online' ? 'https://meet.google.com/ntp-' . substr($k(), 0, 3) . '-' . substr($k(), 0, 4) : '',
        'location' => $mode === 'onsite' ? 'Ruang Rapat 2, Gedung Utama' : '', 'public_note' => 'Siapkan portofolio dan pastikan kamera aktif.',
        'hr_user_ids' => [(string) $hr['id']], 'department_user_ids' => [(string) $deptUser['id']],
        'expected_version' => (string) ApplicationRepository::find($appId)['version'],
    ]);
};
$confirmAll = static function (int $mid, array $except = []): void {
    $m = MeetingRepository::find($mid);
    foreach (MeetingRepository::participants($mid, (int) $m['version']) as $p) {
        if (!in_array((int) $p['user_id'], $except, true)) {
            MeetingService::respond(UserRepository::find((int) $p['user_id']), $mid, 'confirmed', '', (int) $m['version']);
        }
    }
};
$completeMeeting = static function (int $mid, string $outcome) use ($hr, $k): void {
    $m = MeetingRepository::find($mid);
    Clock::freeze((new DateTimeImmutable($m['ends_at'], new DateTimeZone('UTC')))->modify('+30 minutes'));
    MeetingService::complete($hr, $mid, ['internal_outcome' => $outcome, 'expected_version' => (string) $m['version'], 'operation_key' => $k()]);
};
$final = static function (array $actor, int $id, string $decision, string $when, string $note = '') use ($at, $k): void {
    $at($when);
    $a = ApplicationRepository::find($id);
    ReviewService::decideFinal($actor, $id, ['decision' => $decision, 'public_reason' => '', 'internal_note' => $note,
        'phase_version' => (string) $a['current_final_version'], 'expected_version' => (string) $a['version'], 'operation_key' => $k()]);
};
$accept = static function (int $id, string $start, string $end, array $sup, string $when) use ($at, $hr, $k): int {
    $at($when);
    return PlacementService::accept($hr, $id, ['start_date' => $start, 'end_date' => $end, 'supervisor_user_id' => (string) $sup['id'],
        'expected_version' => (string) ApplicationRepository::find($id)['version'], 'operation_key' => $k(), 'note' => '']);
};
$pv = static fn (int $pid) => (string) PlacementRepository::find($pid)['version'];
$confirmP = static function (array $u, int $pid, string $when) use ($at, $pv, $k): void {
    $at($when);
    PlacementService::confirm($u, $pid, ['expected_version' => $pv($pid), 'operation_key' => $k()]);
};
$startP = static function (int $pid, string $date) use ($at, $hr, $pv, $k): void {
    $at($date . ' 09:30');
    PlacementService::start($hr, $pid, ['actual_start_date' => $date, 'expected_version' => $pv($pid), 'operation_key' => $k()]);
};

/** Unggah + kirim laporan (file PDF contoh) pada waktu lokal tertentu. */
$sendReport = static function (array $u, int $rid, string $when, string $summary) use ($at, $k): void {
    $at($when);
    $a = ReportRepository::find($rid);
    $label = $a['kind'] === 'final' ? 'Laporan akhir' : 'Laporan minggu ' . $a['week_index'];
    $tmp = tempnam(sys_get_temp_dir(), 'ntpdemo');
    file_put_contents($tmp, demo_pdf($label . ' - ' . $u['name']));
    $name = str_replace(' ', '_', $label) . '_' . explode(' ', $u['name'])[0] . '.pdf';
    ReportService::saveDraft($u, $rid, ['summary' => $summary, 'expected_version' => (string) $a['version']], ['name' => $name, 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)]);
    ReportService::submit($u, $rid, ['expected_version' => (string) ReportRepository::find($rid)['version'], 'operation_key' => $k()]);
    @unlink($tmp);
};
$reviewReport = static function (array $sup, int $rid, string $when, string $decision = 'approved', string $note = '') use ($at, $k): void {
    $at($when);
    $a = ReportRepository::find($rid);
    ReportService::review($sup, $rid, ['decision' => $decision, 'public_reason' => $note, 'submitted_revision_id' => (string) $a['submitted_revision_id'],
        'expected_version' => (string) $a['version'], 'operation_key' => $k()]);
};
$summaries = [
    'Orientasi, pengenalan tim, dan penyiapan perangkat kerja.', 'Mempelajari alur kerja dan dokumentasi sistem yang ada.',
    'Mengerjakan tugas pertama bersama mentor dan menulis catatan teknis.', 'Menyelesaikan perbaikan kecil dan mengikuti rapat mingguan tim.',
    'Menyusun draf laporan analisis untuk pembimbing.', 'Melanjutkan pengerjaan tugas utama dan uji coba hasil.',
    'Presentasi progres ke tim dan revisi berdasarkan masukan.', 'Menyempurnakan dokumentasi dan merapikan hasil kerja.',
];
/** Jalankan laporan mingguan: <= $approveUntil disetujui, lalu daftar status khusus per minggu. */
$runWeeks = static function (array $u, array $sup, int $pid, int $approveUntil, array $special = []) use ($sendReport, $reviewReport, $summaries): void {
    foreach (ReportRepository::forPlacement($pid, 'weekly') as $w) {
        $i = (int) $w['week_index'];
        $end = new DateTimeImmutable($w['period_end']);
        $spec = $special[$i] ?? ($i <= $approveUntil ? 'approved' : null);
        if ($spec === null) {
            continue;
        }
        $sendAt = $spec === 'late' ? $end->modify('+4 days')->format('Y-m-d 20:15') : $end->modify('+1 day')->format('Y-m-d 19:40');
        $sendReport($u, (int) $w['id'], $sendAt, $summaries[($i - 1) % count($summaries)]);
        if ($spec === 'submitted') {
            continue;
        }
        $reviewAt = (new DateTimeImmutable($sendAt))->modify('+1 day')->format('Y-m-d 10:15');
        if ($spec === 'revision') {
            $reviewReport($sup, (int) $w['id'], $reviewAt, 'revision_requested', 'Tambahkan tangkapan layar hasil pengujian dan jelaskan kendala yang ditemui.');
            continue;
        }
        $reviewReport($sup, (int) $w['id'], $reviewAt, 'approved', $i % 4 === 0 ? 'Progres bagus, pertahankan.' : '');
    }
};

/** Peserta baru dengan lamaran yang langsung disetujui berkasnya + pertemuan selesai + lolos. */
$selected = static function (string $name, string $email, array $profile, string $dept, string $start, string $end, string $applyAt, array $deptReviewer) use ($at, $participant, $draft, $submit, $decide, $hr, $meet, $confirmAll, $completeMeeting, $final): array {
    $at((new DateTimeImmutable($applyAt))->modify('-3 days')->format('Y-m-d H:i'));
    $u = $participant($name, $email, $profile);
    $at($applyAt);
    $id = $draft($u, $dept, $start, $end, 'Ingin mendapatkan pengalaman kerja nyata sesuai bidang studi.');
    $submit($u, $id);
    $base = new DateTimeImmutable($applyAt);
    $at($base->modify('+2 days')->format('Y-m-d 10:00'));
    $decide($hr, $id, 'approved');
    $at($base->modify('+3 days')->format('Y-m-d 14:00'));
    $decide($deptReviewer, $id, 'approved');
    $mid = $meet($id, $base->modify('+9 days')->format('Y-m-d 10:00'), $base->modify('+9 days')->format('Y-m-d 11:00'), $deptReviewer);
    $confirmAll($mid);
    $completeMeeting($mid, 'Kandidat komunikatif, memahami bidang, dan siap mengikuti jadwal kerja.');
    $final($hr, $id, 'approved', $base->modify('+10 days')->format('Y-m-d 09:00'));
    $final($deptReviewer, $id, 'approved', $base->modify('+10 days')->format('Y-m-d 15:00'), 'Cocok untuk tim.');
    return [UserRepository::find((int) $u['id']), $id];
};

// ---------- Reza — magang selesai (Jun–Agu 2026), semua laporan disetujui ----------
[$reza, $rz] = $selected('Reza Fahlevi', 'reza@demo.test', ['0812-3434-0021', 'Universitas Nusantara Raya', 'S1 Akuntansi', 'S1'], 'KEU', '2026-06-01', '2026-08-31', '2026-04-20 10:00', $sinta);
$pReza = $accept($rz, '2026-06-01', '2026-08-31', $sinta, '2026-05-06 10:00');
$confirmP($reza, $pReza, '2026-05-07 08:30');
$startP($pReza, '2026-06-01');
$runWeeks($reza, $sinta, $pReza, 99);
$sendReport($reza, (int) ReportRepository::finalFor($pReza)['id'], '2026-09-02 16:00', 'Rangkuman kegiatan magang di Departemen Keuangan: rekonsiliasi, pelaporan, dan analisis biaya.');
$reviewReport($sinta, (int) ReportRepository::finalFor($pReza)['id'], '2026-09-03 10:00', 'approved', 'Laporan akhir lengkap. Terima kasih atas kontribusinya.');
$at('2026-09-04 09:00');
PlacementService::sync();
PlacementService::complete($hr, $pReza, ['expected_version' => $pv($pReza), 'operation_key' => $k()]);

// ---------- Putri — periode berakhir 2 Nov 2026, laporan akhir menunggu review pembimbing ----------
[$putri, $pt] = $selected('Putri Ayu', 'putri@demo.test', ['0812-4545-0022', 'Universitas Tunas Harapan', 'S1 Psikologi', 'S1'], 'SDM', '2026-08-03', '2026-11-02', '2026-06-22 10:00', $dimas);
$pPutri = $accept($pt, '2026-08-03', '2026-11-02', $dimas, '2026-07-06 10:00');
$confirmP($putri, $pPutri, '2026-07-07 09:00');
$startP($pPutri, '2026-08-03');
$runWeeks($putri, $dimas, $pPutri, 99, [4 => 'late']);
$sendReport($putri, (int) ReportRepository::finalFor($pPutri)['id'], '2026-11-25 15:30', 'Rangkuman magang di Departemen SDM: rekrutmen, administrasi karyawan, dan program pelatihan.');

// ---------- Hadi — magang aktif (14 Sep – 13 Des 2026) dibimbing Bayu ----------
[$hadi, $hd] = $selected('Hadi Saputra', 'hadi@demo.test', ['0812-5656-0023', 'Institut Teknologi Cendekia', 'S1 Teknik Informatika', 'S1'], 'IT', '2026-09-14', '2026-12-13', '2026-07-27 10:00', $bayu);
$pHadi = $accept($hd, '2026-09-14', '2026-12-13', $bayu, '2026-08-10 10:00');
$confirmP($hadi, $pHadi, '2026-08-11 09:00');
$startP($pHadi, '2026-09-14');
$runWeeks($hadi, $bayu, $pHadi, 8, [3 => 'late', 9 => 'revision', 10 => 'submitted']);

// ---------- Indah — magang aktif (5 Okt 2026 – 4 Jan 2027) dibimbing Nadia ----------
[$indah, $in] = $selected('Indah Purnama', 'indah@demo.test', ['0812-6767-0024', 'Politeknik Cendekia Nusantara', 'D4 Bisnis Digital', 'D4'], 'PMS', '2026-10-05', '2027-01-04', '2026-08-24 10:00', $nadia);
$pIndah = $accept($in, '2026-10-05', '2027-01-04', $nadia, '2026-09-07 10:00');
$confirmP($indah, $pIndah, '2026-09-08 09:00');
$startP($pIndah, '2026-10-05');
$runWeeks($indah, $nadia, $pIndah, 6, [7 => 'submitted']);

// ---------- Eko — diterima 2027, sudah konfirmasi (terjadwal), pembimbing Rahmat ----------
[$eko, $ek] = $selected('Eko Wijaya', 'eko@demo.test', ['0812-7878-0025', 'Universitas Pelita Bangsa', 'S1 Sistem Informasi', 'S1'], 'IT', '2027-01-04', '2027-04-03', '2026-10-15 10:00', $rahmat);
$pEko = $accept($ek, '2027-01-04', '2027-04-03', $rahmat, '2026-11-02 10:00');
$confirmP($eko, $pEko, '2026-11-03 08:00');

// ---------- Kandidat demo lama dilanjutkan ke tahap berikutnya ----------
[$maya, $my] = $later['maya@demo.test'];
[$kartika, $kt] = $later['kartika@demo.test'];
[$gita, $gt] = $later['gita@demo.test'];

// Maya — pertemuan selesai, lolos, penempatan disahkan, menunggu konfirmasi Maya.
$m = $meet($my, '2026-11-05 13:00', '2026-11-05 14:00', $bayu, 'onsite');
$confirmAll($m);
$completeMeeting($m, 'Kemampuan teknis baik, antusias pada pengembangan web.');
$final($hr, $my, 'approved', '2026-11-06 09:00');
$final($bayu, $my, 'approved', '2026-11-06 14:00', 'Cocok untuk tim frontend.');
$accept($my, '2027-01-18', '2027-04-17', $bayu, '2026-11-20 10:00');

// Kartika — lolos seleksi, menunggu HR mengesahkan penempatan.
$m = $meet($kt, '2026-11-12 10:00', '2026-11-12 11:00', $nadia);
$confirmAll($m);
$completeMeeting($m, 'Portofolio konten kuat; komunikasi baik.');
$final($hr, $kt, 'approved', '2026-11-13 09:00');
$final($nadia, $kt, 'approved', '2026-11-13 15:00');

// Gita — pertemuan selesai, HR sudah setuju, menunggu keputusan akhir Keuangan.
$m = $meet($gt, '2026-11-19 10:00', '2026-11-19 11:00', $sinta);
$confirmAll($m);
$completeMeeting($m, 'Teliti dan memahami dasar akuntansi.');
$final($hr, $gt, 'approved', '2026-11-20 09:00');

// Rina (akun demo peserta) — pertemuan 2 Des 2026; HR & Bayu sudah konfirmasi, Rina belum.
$m = $meet($a, '2026-12-02 10:00', '2026-12-02 11:00', $bayu);
$confirmAll($m, [(int) $rina['id']]);

// Job harian berjalan sehari setelah periode Putri berakhir.
$at('2026-11-03 00:15');
PlacementService::sync();
Clock::freeze(null);
PlacementService::sync();
QuotaService::reconcile();
