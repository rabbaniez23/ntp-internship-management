<?php
declare(strict_types=1);

/* Fase 6 — kalender, ekspor, pengaturan & akun. Di-require oleh tests/run.php. */

use App\Controllers\CalendarController;
use App\Controllers\ExportController;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\SettingsService;
use App\Support\Db;

$test('CSV: nilai berbahaya dinetralkan (formula injection)', function () {
    same("'=HYPERLINK(\"x\")", ExportController::cell('=HYPERLINK("x")'), 'diawali =');
    same("'+1+2", ExportController::cell('+1+2'), 'diawali +');
    same("'@SUM(A1)", ExportController::cell('@SUM(A1)'), 'diawali @');
    same('-5', ExportController::cell('-5'), 'angka negatif tetap');
    same('Rina', ExportController::cell("Ri\x07na"), 'karakter kontrol dibuang');
});

$test('kalender: penempatan beririsan bulan, tanpa yang dibatalkan', function () {
    $rows = CalendarController::placements(2027, null);
    check($rows !== [], 'ada penempatan 2027');
    foreach ($rows as $p) {
        check($p['status'] !== 'cancelled', 'cancelled tidak tampil');
        check($p['start_date'] <= '2027-12-31' && ($p['effective_end_date'] ?? $p['end_date']) >= '2027-01-01', 'beririsan dengan tahun');
    }
    $cancelled = (int) Db::value("SELECT COUNT(*) FROM placements WHERE status = 'cancelled'");
    check($cancelled > 0, 'fixture punya penempatan batal');
});

$test('akun: hanya HR pengelola; akun baru aktif lewat tautan reset sekali pakai', function () use ($hrUser, $hash, $deptIt) {
    throws(403, fn () => SettingsService::createAccount($hrUser, ['name' => 'X', 'email' => 'x@test.local', 'role' => 'hr']), 'HR biasa ditolak');
    Db::exec('UPDATE users SET can_manage_accounts = 1 WHERE id = ?', [$hrUser['id']]);
    $mgr = UserRepository::find((int) $hrUser['id']);
    throws(422, fn () => SettingsService::createAccount($mgr, ['name' => 'Tanpa Dept', 'email' => 'nodept@test.local', 'role' => 'department', 'department_id' => '']), 'dept wajib');
    [$id, $token] = SettingsService::createAccount($mgr, ['name' => 'Pembimbing Baru', 'email' => 'Baru@Test.Local', 'role' => 'department', 'department_id' => (string) $deptIt]);
    check(strlen($token) === 64, 'token 64 hex');
    same(hash('sha256', $token), Db::value('SELECT token_hash FROM password_reset_tokens WHERE user_id = ?', [$id]), 'hanya hash yang disimpan');
    throws(422, fn () => AuthService::attempt('baru@test.local', 'apa-saja-123', '10.1.1.1'), 'belum bisa login sebelum set password');
    throws(422, fn () => SettingsService::useReset($token, 'pendek', 'pendek'), 'password lemah');
    SettingsService::useReset($token, 'PasswordBaru123', 'PasswordBaru123');
    same($id, (int) AuthService::attempt('baru@test.local', 'PasswordBaru123', '10.1.1.1')['id'], 'login dengan password baru');
    throws(409, fn () => SettingsService::useReset($token, 'LainLagi456', 'LainLagi456'), 'token sekali pakai');
    same(null, SettingsService::findReset($token), 'token tidak berlaku lagi');
});

$test('akun: nonaktifkan mengakhiri sesi; tidak boleh menonaktifkan diri sendiri', function () use ($hrUser) {
    $mgr = UserRepository::find((int) $hrUser['id']);
    $u = UserRepository::findByEmail('baru@test.local');
    throws(409, fn () => SettingsService::setActive($mgr, (int) $mgr['id'], false), 'diri sendiri');
    SettingsService::setActive($mgr, (int) $u['id'], false);
    $after = UserRepository::find((int) $u['id']);
    same(0, (int) $after['is_active'], 'nonaktif');
    same((int) $u['auth_version'] + 1, (int) $after['auth_version'], 'sesi lama tidak berlaku');
    throws(422, fn () => AuthService::attempt('baru@test.local', 'PasswordBaru123', '10.1.1.2'), 'tidak bisa login');
    throws(404, fn () => SettingsService::issueReset($mgr, (int) $u['id']), 'tidak bisa reset akun nonaktif');
});

$test('departemen & checklist: validasi kode unik, perubahan checklist tidak mengubah snapshot lama', function () use ($hrUser, $deptIt) {
    $mgr = UserRepository::find((int) $hrUser['id']);
    throws(422, fn () => SettingsService::saveDepartment($mgr, ['code' => 'IT', 'name' => 'Duplikat', 'is_active' => '1']), 'kode ganda');
    throws(422, fn () => SettingsService::saveDepartment($mgr, ['id' => (string) $deptIt, 'code' => 'IT', 'name' => 'Departemen IT', 'is_active' => '']), 'nonaktif saat masih ada peserta berjalan');
    $nid = SettingsService::saveDepartment($mgr, ['code' => 'OPS', 'name' => 'Operasional', 'is_active' => '1']);
    check($nid > 0, 'departemen baru');
    $snapBefore = (int) Db::value('SELECT COUNT(*) FROM application_requirement_snapshots');
    SettingsService::saveRequirement($mgr, ['code' => 'SERTIFIKAT', 'label' => 'Sertifikat pendukung', 'description' => '', 'is_required' => '', 'is_active' => '1', 'sort_order' => '50', 'max_mb' => '5']);
    same($snapBefore, (int) Db::value('SELECT COUNT(*) FROM application_requirement_snapshots'), 'snapshot lama tidak berubah');
    same(5 * 1048576, (int) Db::value("SELECT max_size_bytes FROM document_requirements WHERE code = 'SERTIFIKAT'"), 'ukuran maks');
});
