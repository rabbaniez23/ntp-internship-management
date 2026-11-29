<?php
declare(strict_types=1);

/*
 * Test otomatis tanpa framework (skenario dari docs/10_ACCEPTANCE_TESTS yang relevan untuk Fase 0–2).
 * Memakai database terpisah <db.name>_test yang dibuat ulang setiap run, dan folder storage sementara.
 *
 *   php tests/run.php            # semua test
 *   php tests/run.php review     # hanya test yang namanya mengandung "review"
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Controllers\FileController;
use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Services\ApplicationService;
use App\Services\AuthService;
use App\Services\DatePeriodService;
use App\Services\ReviewService;
use App\Support\Auth;
use App\Support\Config;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Migrator;
use App\Support\Request;
use App\Support\ValidationException;

if (PHP_SAPI !== 'cli') {
    exit("Hanya dari command line.\n");
}

// ---------- Lingkungan test ----------
$testDb = Config::get('db.name') . '_test';
Config::set('db.name', $testDb);
Config::set('app.demo_mode', false);
$storage = sys_get_temp_dir() . '/ntp-test-' . bin2hex(random_bytes(4));
Config::set('paths.storage', $storage);
mkdir($storage . '/private', 0700, true);

$admin = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=utf8mb4', Config::get('db.host'), (int) Config::get('db.port')),
    (string) Config::get('db.user'),
    (string) Config::get('db.pass'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$admin->exec("DROP DATABASE IF EXISTS `{$testDb}`");
Migrator::createDatabase($testDb);
Db::reset();
Migrator::migrate();
foreach ([['CV', 'CV', 1, 10], ['SURAT_PENGANTAR', 'Surat pengantar kampus', 1, 20], ['TRANSKRIP', 'Transkrip nilai', 1, 30], ['PORTOFOLIO', 'Portofolio', 0, 40]] as [$code, $label, $req, $order]) {
    Db::insert('INSERT INTO document_requirements (code, label, is_required, sort_order) VALUES (?, ?, ?, ?)', [$code, $label, $req, $order]);
}

// ---------- Mini framework ----------
$tests = [];
$test = static function (string $name, callable $fn) use (&$tests): void {
    $tests[$name] = $fn;
};
final class AssertionFailed extends RuntimeException {}
function check(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new AssertionFailed($msg);
    }
}
function same(mixed $expected, mixed $actual, string $msg): void
{
    check($expected === $actual, $msg . ' (diharapkan ' . var_export($expected, true) . ', didapat ' . var_export($actual, true) . ')');
}
/** Jalankan $fn dan pastikan melempar HttpException berstatus $status (atau ValidationException bila 422). */
function throws(int $status, callable $fn, string $msg): Throwable
{
    try {
        $fn();
    } catch (ValidationException $e) {
        same($status, 422, $msg . ' — dapat ValidationException');
        return $e;
    } catch (HttpException $e) {
        same($status, $e->status, $msg . ' — kode ' . $e->errorCode);
        return $e;
    }
    throw new AssertionFailed($msg . ' — tidak ada exception');
}
function op(): string
{
    return bin2hex(random_bytes(16));
}

// ---------- Fixture ----------
$hash = password_hash('Rahasia123!', PASSWORD_DEFAULT);
$deptIt = Db::insert("INSERT INTO departments (code, name) VALUES ('IT', 'Departemen IT')");
$deptKeu = Db::insert("INSERT INTO departments (code, name) VALUES ('KEU', 'Keuangan')");
$mkUser = static function (string $name, string $email, string $role, ?int $dept = null) use ($hash): array {
    return UserRepository::find(UserRepository::create(['name' => $name, 'email' => $email, 'password_hash' => $hash, 'role' => $role, 'department_id' => $dept, 'can_manage_accounts' => 0]));
};
$hr = $mkUser('HR Test', 'hr@test.local', 'hr');
$it = $mkUser('Reviewer IT', 'it@test.local', 'department', $deptIt);
$keu = $mkUser('Reviewer KEU', 'keu@test.local', 'department', $deptKeu);

$pdfFile = static function (string $content = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n") use ($storage): array {
    $tmp = $storage . '/upload-' . bin2hex(random_bytes(6));
    file_put_contents($tmp, $content);
    return ['name' => 'berkas.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
};
$reqId = static fn (string $code) => (int) Db::value('SELECT id FROM document_requirements WHERE code = ?', [$code]);
$version = static fn (int $id) => (int) ApplicationRepository::find($id)['version'];

/** Peserta baru dengan profil lengkap + draf + 3 berkas wajib. */
$participantWithDraft = static function (string $email, int $dept) use ($pdfFile, $reqId, $version): array {
    $user = AuthService::register(['name' => 'Peserta ' . $email, 'email' => $email, 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    $id = ApplicationService::createDraft($user, [
        'name' => $user['name'], 'phone' => '0812-0000-1111', 'institution' => 'Universitas Uji', 'study_program' => 'S1 Informatika',
        'education_level' => 'S1', 'department_id' => (string) $dept, 'proposed_start_date' => '2027-01-04', 'proposed_end_date' => '2027-04-03',
        'motivation' => 'Ingin belajar.',
    ]);
    $user = UserRepository::find((int) $user['id']);
    foreach (['CV', 'SURAT_PENGANTAR', 'TRANSKRIP'] as $code) {
        ApplicationService::uploadDocument($user, $id, $reqId($code), $pdfFile(), $version($id));
    }
    return [$user, $id];
};
$decide = static function (array $actor, int $id, string $decision, string $reason = '', ?string $key = null): string {
    $app = ApplicationRepository::find($id);
    return ReviewService::decideDocument($actor, $id, [
        'decision' => $decision, 'public_reason' => $reason, 'internal_note' => '',
        'phase_version' => (string) $app['current_submission_version'], 'expected_version' => (string) $app['version'],
        'operation_key' => $key ?? op(),
    ]);
};

// ---------- Auth ----------
$test('registrasi selalu membuat peserta walau role dikirim', function () {
    $u = AuthService::register(['name' => 'Coba HR', 'email' => 'Coba@Test.Local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1', 'role' => 'hr']);
    same('participant', $u['role'], 'role');
    same('coba@test.local', $u['email'], 'email dinormalisasi');
});
$test('registrasi email ganda ditolak dengan pesan generik', function () {
    $e = throws(422, fn () => AuthService::register(['name' => 'Lagi', 'email' => 'coba@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']), 'email ganda');
    check(!str_contains(strtolower(json_encode($e->fields ?? [])), 'sudah terdaftar'), 'pesan tidak membuka keberadaan akun');
});
$test('registrasi menolak password pendek', function () {
    throws(422, fn () => AuthService::register(['name' => 'Pendek', 'email' => 'pendek@test.local', 'password' => 'abc', 'password_confirmation' => 'abc', 'agree' => '1']), 'password pendek');
});
$test('login benar, password salah ditolak, akun nonaktif ditolak', function () use ($hr) {
    same((int) $hr['id'], (int) AuthService::attempt('hr@test.local', 'Rahasia123!', '10.0.0.1')['id'], 'login HR');
    throws(422, fn () => AuthService::attempt('hr@test.local', 'salah-password', '10.0.0.1'), 'password salah');
    $x = UserRepository::create(['name' => 'Nonaktif', 'email' => 'off@test.local', 'password_hash' => password_hash('Rahasia123!', PASSWORD_DEFAULT), 'role' => 'hr', 'department_id' => null, 'can_manage_accounts' => 0]);
    Db::exec('UPDATE users SET is_active = 0 WHERE id = ?', [$x]);
    throws(422, fn () => AuthService::attempt('off@test.local', 'Rahasia123!', '10.0.0.1'), 'akun nonaktif');
});
$test('rate limit: 5 gagal dalam 15 menit lalu 429', function () {
    for ($i = 0; $i < 5; $i++) {
        throws(422, fn () => AuthService::attempt('it@test.local', 'salah', '10.0.0.9'), "gagal ke-{$i}");
    }
    throws(429, fn () => AuthService::attempt('it@test.local', 'Rahasia123!', '10.0.0.9'), 'percobaan ke-6 diblokir');
    // IP lain tidak ikut terblokir.
    same('department', AuthService::attempt('it@test.local', 'Rahasia123!', '10.0.0.10')['role'], 'IP lain tetap bisa');
});
$test('masuk cepat ditolak saat DEMO_MODE mati', function () {
    throws(403, fn () => AuthService::demoLogin('hr@demo.test'), 'demo mati');
});
$test('ganti password menaikkan auth_version', function () {
    $u = UserRepository::findByEmail('coba@test.local');
    AuthService::changePassword($u, ['current_password' => 'Rahasia123!', 'new_password' => 'BaruSekali456!', 'new_password_confirmation' => 'BaruSekali456!']);
    same((int) $u['auth_version'] + 1, (int) UserRepository::find((int) $u['id'])['auth_version'], 'auth_version');
});

// ---------- Periode ----------
$test('durasi minimal 3 bulan kalender', function () {
    check(DatePeriodService::meetsMinimum('2027-01-04', '2027-04-03'), '4 Jan – 3 Apr cukup');
    check(!DatePeriodService::meetsMinimum('2027-01-04', '2027-04-02'), '4 Jan – 2 Apr kurang');
    same('2027-04-29', DatePeriodService::minimumEndDate('2027-01-31'), 'akhir bulan di-clamp');
});

// ---------- Lamaran ----------
$test('draf, upload, kirim: status submitted + 2 review pending', function () use ($participantWithDraft, $deptIt, $version) {
    [$u, $id] = $participantWithDraft('a@test.local', $deptIt);
    same('draft', ApplicationRepository::find($id)['status'], 'status draf');
    throws(409, fn () => ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-01-04', 'proposed_end_date' => '2027-04-03']), 'lamaran aktif kedua');
    ApplicationService::submit($u, $id, $version($id), op());
    $app = ApplicationRepository::find($id);
    same('submitted', $app['status'], 'status');
    same(1, (int) $app['current_submission_version'], 'versi 1');
    same(3, count(DocumentRepository::forVersion($id, 1)), 'dokumen v1');
    same(['department' => 'pending', 'hr' => 'pending'], (fn ($d) => (ksort($d) ? $d : $d))(ReviewRepository::decisions($id, 'document', 1)), 'review pending');
    same(4, count(DocumentRepository::snapshots($id)), 'snapshot persyaratan');
});
$test('kirim ditolak bila berkas wajib belum lengkap', function () use ($deptIt, $version) {
    $u = AuthService::register(['name' => 'Belum Lengkap', 'email' => 'b@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    $id = ApplicationService::createDraft($u, ['name' => $u['name'], 'phone' => '0812-0000-2222', 'institution' => 'Universitas Uji', 'study_program' => 'S1 X', 'education_level' => 'S1', 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-01-04', 'proposed_end_date' => '2027-04-03']);
    $e = throws(422, fn () => ApplicationService::submit(UserRepository::find((int) $u['id']), $id, $version($id), op()), 'tanpa berkas');
    check(count($e->fields ?? []) >= 1 || $e instanceof ValidationException, 'ada error per field');
    same('draft', ApplicationRepository::find($id)['status'], 'tetap draf');
    same(0, (int) Db::value('SELECT COUNT(*) FROM application_submissions WHERE application_id = ?', [$id]), 'tidak ada submission');
});
$test('periode kurang dari 3 bulan ditolak', function () use ($deptIt) {
    $u = AuthService::register(['name' => 'Pendek Periode', 'email' => 'p@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    throws(422, fn () => ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-01-04', 'proposed_end_date' => '2027-03-01']), 'periode pendek');
});
$test('upload menolak file bukan PDF', function () use ($deptKeu, $pdfFile, $reqId, $version) {
    $u = AuthService::register(['name' => 'Upload Salah', 'email' => 'u@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    $id = ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptKeu, 'proposed_start_date' => '2027-01-04', 'proposed_end_date' => '2027-04-03']);
    $u = UserRepository::find((int) $u['id']);
    throws(422, fn () => ApplicationService::uploadDocument($u, $id, $reqId('CV'), $pdfFile("<?php echo 'x'; ?>"), $version($id)), 'isi bukan PDF');
    $bad = $pdfFile();
    $bad['name'] = 'shell.php.pdf';
    throws(422, fn () => ApplicationService::uploadDocument($u, $id, $reqId('CV'), $bad, $version($id)), 'nama ganda .php.pdf');
    throws(409, fn () => ApplicationService::uploadDocument($u, $id, $reqId('CV'), $pdfFile(), $version($id) - 1), 'versi basi');
});
$test('klik ganda kirim tidak membuat dua submission', function () use ($participantWithDraft, $deptIt, $version) {
    [$u, $id] = $participantWithDraft('dbl@test.local', $deptIt);
    $v = $version($id);
    $key = op();
    ApplicationService::submit($u, $id, $v, $key);
    ApplicationService::submit($u, $id, $v, $key); // replay: aman
    same(1, (int) Db::value('SELECT COUNT(*) FROM application_submissions WHERE application_id = ?', [$id]), 'satu submission');
    same(2, (int) Db::value('SELECT COUNT(*) FROM application_reviews WHERE application_id = ?', [$id]), 'dua review');
    throws(409, fn () => ApplicationService::submit($u, $id, $v, op()), 'kunci baru + versi basi');
});

// ---------- Akses ----------
$test('peserta lain & departemen lain tidak bisa melihat lamaran (404)', function () use ($participantWithDraft, $deptIt, $hr, $it, $keu, $version) {
    [$a, $id] = $participantWithDraft('scope-a@test.local', $deptIt);
    $b = AuthService::register(['name' => 'Peserta B', 'email' => 'scope-b@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    $draft = ApplicationRepository::find($id);
    check(ApplicationPolicy::canView($a, $draft), 'pemilik melihat draf');
    check(!ApplicationPolicy::canView($b, $draft), 'peserta B tidak');
    check(!ApplicationPolicy::canView($hr, $draft), 'HR tidak melihat draf');
    check(!ApplicationPolicy::canView($it, $draft), 'departemen tidak melihat draf');
    ApplicationService::submit($a, $id, $version($id), op());
    $sent = ApplicationRepository::find($id);
    check(ApplicationPolicy::canView($hr, $sent), 'HR melihat setelah dikirim');
    check(ApplicationPolicy::canView($it, $sent), 'departemen tujuan melihat');
    check(!ApplicationPolicy::canView($keu, $sent), 'departemen lain tidak');
    throws(404, fn () => ApplicationService::uploadDocument(UserRepository::find((int) $b['id']), $id, 1, null, $version($id)), 'peserta B upload ke lamaran A');
});
$test('unduh berkas: pemilik boleh, peserta lain & departemen lain 404', function () use ($participantWithDraft, $deptIt, $hr, $it, $keu, $version) {
    [$a, $id] = $participantWithDraft('file-a@test.local', $deptIt);
    $b = AuthService::register(['name' => 'Peserta B2', 'email' => 'file-b@test.local', 'password' => 'Rahasia123!', 'password_confirmation' => 'Rahasia123!', 'agree' => '1']);
    $fileId = (int) array_values(DocumentRepository::forVersion($id, 0))[0]['file_id'];
    $download = static function (array $user, int $fileId) {
        Auth::actingAs($user);
        try {
            return (new FileController())->download(Request::fromGlobals(), $fileId);
        } finally {
            Auth::actingAs(null);
        }
    };
    check($download($a, $fileId) !== null, 'pemilik mengunduh draf');
    throws(404, fn () => $download($b, $fileId), 'peserta B');
    throws(404, fn () => $download($hr, $fileId), 'HR sebelum dikirim');
    ApplicationService::submit($a, $id, $version($id), op());
    check($download($hr, $fileId) !== null, 'HR setelah dikirim');
    check($download($it, $fileId) !== null, 'departemen tujuan');
    throws(404, fn () => $download($keu, $fileId), 'departemen lain');
    throws(404, fn () => $download($a, 999999), 'id tidak ada');
});

// ---------- Review berkas (BR-04…BR-08) ----------
$test('review: dua pihak setuju -> document_approved', function () use ($participantWithDraft, $deptIt, $hr, $it, $keu, $decide, $version) {
    [$u, $id] = $participantWithDraft('ok@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    same('under_review', $decide($hr, $id, 'approved'), 'HR setuju');
    throws(404, fn () => $decide($keu, $id, 'approved'), 'departemen lain memutus');
    throws(409, fn () => $decide($hr, $id, 'approved'), 'HR memutus dua kali');
    same('document_approved', $decide($it, $id, 'approved'), 'departemen setuju');
    same(2, (int) Db::value("SELECT COUNT(*) FROM audit_logs WHERE entity_type = 'application' AND entity_id = ? AND event_type = 'application.document_decision'", [$id]), 'audit');
});
$test('review: satu pihak menolak -> rejected (alasan wajib)', function () use ($participantWithDraft, $deptIt, $hr, $it, $decide, $version) {
    [$u, $id] = $participantWithDraft('tolak@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    throws(422, fn () => $decide($it, $id, 'rejected', ''), 'tanpa alasan');
    throws(422, fn () => $decide($it, $id, 'rejected', 'pendek'), 'alasan < 10');
    same('rejected', $decide($it, $id, 'rejected', 'Bidang studi tidak sesuai kebutuhan departemen.'), 'ditolak');
    throws(409, fn () => $decide($hr, $id, 'approved'), 'HR setelah ditolak');
    same('Bidang studi tidak sesuai kebutuhan departemen.', ApplicationRepository::find($id)['public_rejection_reason'], 'alasan publik');
});
$test('review: revisi -> versi 2 dengan review baru, berkas lama tidak tertimpa', function () use ($participantWithDraft, $deptIt, $hr, $it, $decide, $version, $pdfFile, $reqId) {
    [$u, $id] = $participantWithDraft('rev@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    $v1 = DocumentRepository::forVersion($id, 1);
    same('revision_requested', $decide($hr, $id, 'revision_requested', 'Surat pengantar belum ditandatangani.'), 'HR minta revisi');
    throws(409, fn () => $decide($it, $id, 'approved'), 'saat revisi pihak lain hanya boleh menolak');
    check(ApplicationPolicy::canEdit($u, ApplicationRepository::find($id)), 'peserta boleh mengubah');
    ApplicationService::uploadDocument($u, $id, $reqId('SURAT_PENGANTAR'), $pdfFile(), $version($id));
    ApplicationService::submit($u, $id, $version($id), op());
    $app = ApplicationRepository::find($id);
    same('submitted', $app['status'], 'dikirim ulang');
    same(2, (int) $app['current_submission_version'], 'versi 2');
    $v2 = DocumentRepository::forVersion($id, 2);
    same(3, count($v2), 'dokumen v2 lengkap (carry forward)');
    $surat = $reqId('SURAT_PENGANTAR');
    check($v2[$surat]['file_id'] !== $v1[$surat]['file_id'], 'surat diganti di v2');
    same($v1[$reqId('CV')]['file_id'], $v2[$reqId('CV')]['file_id'], 'CV dibawa dari v1');
    same($v1, DocumentRepository::forVersion($id, 1), 'v1 tidak berubah');
    same('under_review', $decide($it, $id, 'approved'), 'departemen setuju v2');
    same('document_approved', $decide($hr, $id, 'approved'), 'HR setuju v2');
    same('revision_requested', ReviewRepository::decisions($id, 'document', 1)['hr'], 'keputusan v1 tetap tercatat');
});
$test('review: keputusan dengan operation_key sama tidak dobel', function () use ($participantWithDraft, $deptIt, $hr, $decide, $version) {
    [$u, $id] = $participantWithDraft('opkey@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    $app = ApplicationRepository::find($id);
    $input = ['decision' => 'approved', 'public_reason' => '', 'internal_note' => '', 'phase_version' => (string) $app['current_submission_version'], 'expected_version' => (string) $app['version'], 'operation_key' => op()];
    same('under_review', ReviewService::decideDocument($hr, $id, $input), 'pertama');
    same('under_review', ReviewService::decideDocument($hr, $id, $input), 'replay');
    same(1, (int) Db::value("SELECT COUNT(*) FROM audit_logs WHERE entity_id = ? AND event_type = 'application.document_decision'", [$id]), 'satu audit');
    $input['decision'] = 'rejected';
    $input['public_reason'] = 'Mencoba memakai kunci yang sama.';
    throws(409, fn () => ReviewService::decideDocument($hr, $id, $input), 'kunci sama payload beda');
});
$test('pembatalan: alasan wajib, tidak bisa dibatalkan dua kali', function () use ($participantWithDraft, $deptIt, $version) {
    [$u, $id] = $participantWithDraft('batal@test.local', $deptIt);
    ApplicationService::submit($u, $id, $version($id), op());
    throws(422, fn () => ApplicationService::withdraw($u, $id, 'singkat', $version($id), op()), 'alasan pendek');
    ApplicationService::withdraw($u, $id, 'Saya diterima magang di tempat lain.', $version($id), op());
    same('withdrawn', ApplicationRepository::find($id)['status'], 'dibatalkan');
    throws(409, fn () => ApplicationService::withdraw($u, $id, 'Saya diterima magang di tempat lain.', $version($id), op()), 'batal lagi');
    // Setelah batal, boleh membuat lamaran baru.
    check(ApplicationService::createDraft($u, ['name' => $u['name'], 'department_id' => (string) $deptIt, 'proposed_start_date' => '2027-02-01', 'proposed_end_date' => '2027-04-30']) > $id, 'lamaran baru');
});
$test('derive status mengikuti BR-04…BR-08', function () {
    same('under_review', ReviewService::derive(['hr' => 'pending', 'department' => 'pending']), 'pending');
    same('under_review', ReviewService::derive(['hr' => 'approved', 'department' => 'pending']), 'satu setuju');
    same('document_approved', ReviewService::derive(['hr' => 'approved', 'department' => 'approved']), 'dua setuju');
    same('revision_requested', ReviewService::derive(['hr' => 'revision_requested', 'department' => 'approved']), 'revisi');
    same('rejected', ReviewService::derive(['hr' => 'revision_requested', 'department' => 'rejected']), 'tolak menang');
});

// ---------- Test per fase berikutnya (berbagi fixture di atas) ----------
$hrUser = $hr;
$deptUser = $it;
/** Lamaran yang berkasnya sudah disetujui dua pihak. */
$approvedApp = static function (string $email, int $dept, array $deptReviewer) use ($participantWithDraft, $version, $decide, $hr): array {
    [$u, $id] = $participantWithDraft($email, $dept);
    ApplicationService::submit($u, $id, $version($id), op());
    $decide($hr, $id, 'approved');
    $decide($deptReviewer, $id, 'approved');
    return [$u, $id];
};
foreach (glob(__DIR__ . '/cases/*.php') ?: [] as $caseFile) {
    require $caseFile;
}

// ---------- Jalankan ----------
\App\Support\Clock::freeze(null);
$filter = $argv[1] ?? '';
$pass = $fail = 0;
foreach ($tests as $name => $fn) {
    if ($filter !== '' && !str_contains($name, $filter)) {
        continue;
    }
    try {
        $fn();
        $pass++;
        echo "  \033[32m✓\033[0m {$name}\n";
    } catch (Throwable $e) {
        $fail++;
        $where = $e->getFile() . ':' . $e->getLine();
        foreach ($e->getTrace() as $t) {
            if (isset($t['file']) && str_contains($t['file'], 'tests')) {
                $where = basename($t['file']) . ':' . $t['line'];
                break;
            }
        }
        $fields = $e instanceof ValidationException ? ' ' . json_encode($e->fields, JSON_UNESCAPED_UNICODE) : '';
        echo "  \033[31m✗ {$name}\033[0m\n      " . get_class($e) . ': ' . $e->getMessage() . $fields . "\n      di " . $where . "\n";
    }
}

// Bersihkan storage sementara.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($storage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $f) {
    $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
}
rmdir($storage);

echo "\n{$pass} lulus, {$fail} gagal.\n";
exit($fail > 0 ? 1 : 0);
