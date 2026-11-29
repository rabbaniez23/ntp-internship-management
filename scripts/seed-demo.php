<?php
declare(strict_types=1);

/*
 * Data DEMO (hanya bila app.demo_mode = true). Semua akun demo memakai domain @demo.test.
 * Lamaran dibuat lewat service yang sama dengan aplikasi, jadi status, review, audit,
 * dan notifikasi konsisten dengan aturan bisnis.
 *   php scripts/seed-demo.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Repositories\ApplicationRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\UserRepository;
use App\Services\ApplicationService;
use App\Services\AuditService;
use App\Services\FileService;
use App\Services\ReviewService;
use App\Support\Clock;
use App\Support\Config;
use App\Support\Db;

if (!(bool) Config::get('app.demo_mode')) {
    exit("Seed demo hanya berjalan bila app.demo_mode = true di config.local.php.\n");
}
if (UserRepository::findByEmail('hr@demo.test') !== null) {
    exit("Data demo sudah ada (hr@demo.test). Tidak ada yang diubah.\n");
}
if (Db::value('SELECT COUNT(*) FROM document_requirements') == 0) {
    exit("Jalankan dulu: php scripts/seed-base.php\n");
}

const DEMO_PASSWORD = 'Demo1234!';
$hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);
$at = static fn (string $local) => Clock::freeze((new DateTimeImmutable($local, new DateTimeZone('Asia/Jakarta')))->setTimezone(new DateTimeZone('UTC')));
$op = static fn () => bin2hex(random_bytes(16));

/** PDF valid minimal berisi satu baris teks. */
function demo_pdf(string $title): string
{
    $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title);
    $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj 0 -28 Td /F1 11 Tf (Dokumen contoh - NTP Internship Management) Tj ET";
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objs as $i => $o) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n{$o}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) {
        $pdf .= sprintf("%010d 00000 n \n", $off);
    }
    return $pdf . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

echo "Membuat data demo...\n";
$at('2026-09-01 09:00');

// ---------- Departemen & kuota 2027 ----------
$depts = [];
foreach ([['IT', 'Departemen IT', 20], ['KEU', 'Keuangan', 12], ['PMS', 'Pemasaran', 13], ['SDM', 'SDM', 10]] as [$code, $name, $cap]) {
    $id = Db::value('SELECT id FROM departments WHERE code = ?', [$code]);
    $depts[$code] = $id !== null ? (int) $id : Db::insert('INSERT INTO departments (code, name) VALUES (?, ?)', [$code, $name]);
    $depts[$code . '_cap'] = $cap;
}
if (Db::value('SELECT year FROM annual_quotas WHERE year = 2027') === null) {
    Db::insert('INSERT INTO annual_quotas (year, capacity, is_open) VALUES (2027, 60, 1)');
    foreach (['IT', 'KEU', 'PMS', 'SDM'] as $code) {
        Db::insert('INSERT INTO department_quotas (quota_year, department_id, capacity) VALUES (2027, ?, ?)', [$depts[$code], $depts[$code . '_cap']]);
    }
}

// ---------- Akun internal ----------
$mk = static function (string $name, string $email, string $role, ?int $dept = null, int $manage = 0) use ($hash): array {
    $id = UserRepository::create(['name' => $name, 'email' => $email, 'password_hash' => $hash, 'role' => $role, 'department_id' => $dept, 'can_manage_accounts' => $manage]);
    return UserRepository::find($id);
};
$hr     = $mk('Admin HR', 'hr@demo.test', 'hr', null, 1);
$bayu   = $mk('Bayu Pratama', 'dept@demo.test', 'department', $depts['IT']);
$rahmat = $mk('Rahmat Hidayat', 'rahmat@demo.test', 'department', $depts['IT']);
$sinta  = $mk('Sinta Maharani', 'sinta@demo.test', 'department', $depts['KEU']);
$nadia  = $mk('Nadia Rahma', 'nadia@demo.test', 'department', $depts['PMS']);
$dimas  = $mk('Dimas Arya', 'dimas@demo.test', 'department', $depts['SDM']);
$reviewerOf = ['IT' => $bayu, 'KEU' => $sinta, 'PMS' => $nadia, 'SDM' => $dimas];

// ---------- Peserta & lamaran ----------
$reqs = [];
foreach (DocumentRepository::activeRequirements() as $r) {
    $reqs[$r['code']] = (int) $r['id'];
}

$participant = static function (string $name, string $email, array $profile) use ($hash): array {
    $id = UserRepository::create(['name' => $name, 'email' => $email, 'password_hash' => $hash, 'role' => 'participant']);
    Db::exec('INSERT INTO participant_profiles (user_id, phone, institution, study_program, education_level) VALUES (?, ?, ?, ?, ?)',
        [$id, $profile[0], $profile[1], $profile[2], $profile[3]]);
    AuditService::record($id, 'user.registered', 'user', $id);
    return UserRepository::find($id);
};

/** Buat draf + unggah berkas wajib (+ opsional) lalu kembalikan id lamaran. */
$draft = static function (array $user, string $dept, string $start, string $end, string $motivation) use ($depts, $reqs): int {
    $p = Db::one('SELECT * FROM participant_profiles WHERE user_id = ?', [$user['id']]);
    $id = ApplicationService::createDraft($user, [
        'name' => $user['name'], 'phone' => $p['phone'], 'institution' => $p['institution'], 'study_program' => $p['study_program'],
        'education_level' => $p['education_level'], 'department_id' => (string) $depts[$dept],
        'proposed_start_date' => $start, 'proposed_end_date' => $end, 'motivation' => $motivation,
    ]);
    $slug = str_replace(' ', '_', $user['name']);
    foreach (['CV' => "CV_{$slug}.pdf", 'SURAT_PENGANTAR' => 'Surat_Pengantar_Kampus.pdf', 'TRANSKRIP' => 'Transkrip_Nilai.pdf'] as $code => $file) {
        $fileId = FileService::storeBytes(demo_pdf(str_replace('_', ' ', basename($file, '.pdf')) . ' - ' . $user['name']), $file, (int) $user['id']);
        DocumentRepository::putDraft($id, $reqs[$code], 0, $fileId, (int) $user['id']);
    }
    return $id;
};
$version = static fn (int $id) => (int) ApplicationRepository::find($id)['version'];
$submit = static fn (array $user, int $id) => ApplicationService::submit($user, $id, $version($id), bin2hex(random_bytes(16)));
$decide = static function (array $actor, int $id, string $decision, string $reason = '', string $note = '') use ($version): void {
    $app = ApplicationRepository::find($id);
    ReviewService::decideDocument($actor, $id, [
        'decision' => $decision, 'public_reason' => $reason, 'internal_note' => $note,
        'phase_version' => (string) $app['current_submission_version'], 'expected_version' => (string) $version($id),
        'operation_key' => bin2hex(random_bytes(16)),
    ]);
};
$replace = static function (array $user, int $id, string $code, string $file) use ($reqs, $version): void {
    $app = ApplicationRepository::find($id);
    $fileId = FileService::storeBytes(demo_pdf(str_replace('_', ' ', basename($file, '.pdf')) . ' (revisi) - ' . $user['name']), $file, (int) $user['id']);
    DocumentRepository::putDraft($id, $reqs[$code], ApplicationService::draftVersion($app), $fileId, (int) $user['id']);
    Db::exec('UPDATE applications SET version = version + 1 WHERE id = ?', [$id]);
};

// Rina — cerita utama: revisi v1 lalu berkas v2 disetujui dua pihak.
$at('2026-10-20 10:00');
$rina = $participant('Rina Maharani', 'peserta@demo.test', ['0812-0000-0042', 'Universitas Nusantara Raya', 'S1 Teknik Informatika', 'S1']);
$at('2026-10-27 14:12');
$a = $draft($rina, 'IT', '2027-01-04', '2027-04-03', 'Ingin memperdalam pengembangan backend dan praktik kerja tim di lingkungan profesional.');
$submit($rina, $a);
$at('2026-10-29 10:05');
$decide($hr, $a, 'revision_requested', 'Surat pengantar kampus belum ditandatangani. Mohon unggah ulang.');
$at('2026-11-03 19:40');
$replace($rina, $a, 'SURAT_PENGANTAR', 'Surat_Pengantar_Kampus.pdf');
$submit($rina, $a);
$at('2026-11-05 11:30');
$decide($hr, $a, 'approved');
$at('2026-11-09 15:20');
$decide($bayu, $a, 'approved', '', 'Kandidat cocok untuk tim backend.');

// Sari — revisi dari HR, v2 sudah disetujui HR, menunggu departemen IT.
$at('2026-10-22 08:00');
$sari = $participant('Sari Anggraini', 'sari@demo.test', ['0813-1111-0049', 'Universitas Nusantara Raya', 'S1 Sistem Informasi', 'S1']);
$at('2026-10-30 09:15');
$s = $draft($sari, 'IT', '2027-02-01', '2027-04-30', 'Ingin terlibat dalam pengembangan sistem informasi internal dan analisis kebutuhan pengguna.');
$submit($sari, $s);
$at('2026-11-02 13:00');
$decide($hr, $s, 'revision_requested', 'Surat pengantar belum bercap kampus. Mohon unggah versi yang sudah dicap.');
$at('2026-11-06 16:45');
$replace($sari, $s, 'SURAT_PENGANTAR', 'Surat_Pengantar.pdf');
$submit($sari, $s);
$at('2026-11-08 10:20');
$decide($hr, $s, 'approved');

// Andi — departemen sudah setuju, menunggu HR.
$at('2026-10-28 11:00');
$andi = $participant('Andi Kurniawan', 'andi@demo.test', ['0813-0000-0047', 'Politeknik Cendekia Nusantara', 'D4 Bisnis Digital', 'D4']);
$at('2026-11-05 16:02');
$n = $draft($andi, 'PMS', '2027-02-01', '2027-04-30', 'Tertarik mempelajari strategi konten digital dan analitik kampanye pada perusahaan berskala nasional.');
$submit($andi, $n);
$at('2026-11-08 10:12');
$decide($nadia, $n, 'approved', '', 'Portofolio konten media sosialnya cukup kuat, cocok untuk tim konten.');

// Budi & Lukman — baru dikirim.
$at('2026-11-01 09:00');
$budi = $participant('Budi Santoso', 'budi@demo.test', ['0812-2222-0051', 'Universitas Pelita Bangsa', 'S1 Akuntansi', 'S1']);
$at('2026-11-08 13:30');
$submit($budi, $draft($budi, 'KEU', '2027-03-01', '2027-05-31', 'Ingin mempraktikkan akuntansi manajemen dan pelaporan keuangan perusahaan.'));
$at('2026-10-30 09:00');
$lukman = $participant('Lukman Hakim', 'lukman@demo.test', ['0812-3333-0046', 'Universitas Tunas Harapan', 'S1 Psikologi', 'S1']);
$at('2026-11-04 15:10');
$submit($lukman, $draft($lukman, 'SDM', '2027-02-01', '2027-04-30', 'Ingin belajar proses rekrutmen dan pengembangan karyawan.'));

// Citra — departemen minta revisi.
$at('2026-10-25 09:00');
$citra = $participant('Citra Dewi', 'citra@demo.test', ['0812-4444-0045', 'Universitas Tunas Harapan', 'S1 Manajemen SDM', 'S1']);
$at('2026-10-31 10:00');
$c = $draft($citra, 'SDM', '2027-01-11', '2027-04-10', 'Tertarik pada administrasi HR dan pengelolaan data karyawan.');
$submit($citra, $c);
$at('2026-11-02 14:00');
$decide($dimas, $c, 'revision_requested', 'Transkrip nilai belum dilegalisir kampus. Mohon unggah transkrip resmi.');

// Maya, Kartika, Gita — berkas disetujui dua pihak.
foreach ([
    ['Maya Putri', 'maya@demo.test', ['0812-5555-0044', 'Institut Teknologi Cendekia', 'S1 Informatika', 'S1'], 'IT', '2027-01-18', '2027-04-17', '2026-10-28 09:30', $bayu],
    ['Kartika Sari', 'kartika@demo.test', ['0812-6666-0041', 'Universitas Pelita Bangsa', 'S1 Ilmu Komunikasi', 'S1'], 'PMS', '2027-02-08', '2027-05-07', '2026-10-26 10:00', $nadia],
    ['Gita Permata', 'gita@demo.test', ['0812-7777-0040', 'Politeknik Cendekia Nusantara', 'D3 Akuntansi', 'D3'], 'KEU', '2027-01-25', '2027-04-24', '2026-10-24 08:45', $sinta],
] as [$name, $email, $profile, $dept, $start, $end, $when, $reviewer]) {
    $later ??= [];
    $at((new DateTimeImmutable($when))->modify('-5 days')->format('Y-m-d H:i'));
    $u = $participant($name, $email, $profile);
    $at($when);
    $id = $draft($u, $dept, $start, $end, 'Ingin mendapatkan pengalaman kerja nyata sesuai bidang studi.');
    $submit($u, $id);
    $at((new DateTimeImmutable($when))->modify('+2 days')->format('Y-m-d H:i'));
    $decide($hr, $id, 'approved');
    $at((new DateTimeImmutable($when))->modify('+3 days')->format('Y-m-d H:i'));
    $decide($reviewer, $id, 'approved');
    $later[$email] = [$u, $id];
}

// Fina — ditolak HR. Galih — membatalkan lamaran. Dewi — masih draf.
$at('2026-10-01 09:00');
$fina = $participant('Fina Rahmawati', 'fina@demo.test', ['0812-8888-0030', 'Universitas Pelita Bangsa', 'S1 Desain Komunikasi Visual', 'S1']);
$at('2026-10-08 11:00');
$f = $draft($fina, 'PMS', '2027-01-04', '2027-04-03', 'Ingin mengembangkan kemampuan desain untuk kampanye pemasaran.');
$submit($fina, $f);
$at('2026-10-12 09:30');
$decide($hr, $f, 'rejected', 'Periode magang bentrok dengan jadwal kuliah wajib yang tercantum di surat pengantar.');

$at('2026-10-02 09:00');
$galih = $participant('Galih Prakoso', 'galih@demo.test', ['0812-9999-0028', 'Universitas Nusantara Raya', 'S1 Ekonomi', 'S1']);
$at('2026-10-05 10:00');
$g = $draft($galih, 'KEU', '2027-01-04', '2027-04-03', 'Ingin belajar analisis keuangan.');
$submit($galih, $g);
$at('2026-10-09 08:00');
ApplicationService::withdraw($galih, $g, 'Saya diterima magang di instansi lain sesuai arahan kampus.', $version($g), $op());

$at('2026-11-10 09:00');
$dewi = $participant('Dewi Lestari', 'dewi@demo.test', ['0812-1212-0038', 'Institut Teknologi Cendekia', 'S1 Teknik Informatika', 'S1']);
$draft($dewi, 'IT', '2027-03-01', '2027-05-31', 'Ingin belajar DevOps dan infrastruktur.');

// Fase 3–5: pertemuan, penempatan, magang aktif, laporan, penyelesaian.
require __DIR__ . '/demo/lifecycle.php';

Clock::freeze(null);

$count = (int) Db::value('SELECT COUNT(*) FROM applications');
echo "Selesai: {$count} lamaran, akun demo @demo.test (password: " . DEMO_PASSWORD . ").\n";
echo "  HR          : hr@demo.test\n  Departemen  : dept@demo.test (IT), rahmat@demo.test, nadia@demo.test, sinta@demo.test, dimas@demo.test\n";
echo "  Peserta     : peserta@demo.test (Rina, pertemuan terjadwal), hadi@demo.test (magang aktif), putri@demo.test (menunggu penyelesaian),\n";
echo "                maya@demo.test (konfirmasi penempatan), reza@demo.test (selesai), dan lainnya\n";
