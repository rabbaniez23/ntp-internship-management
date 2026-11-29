<?php
declare(strict_types=1);

/*
 * Membuat akun HR pengelola pertama (registrasi publik tidak pernah bisa membuat HR).
 *   php scripts/create-hr.php --name="Nama HR" --email=hr@perusahaan.co.id
 * Password ditanyakan interaktif (tidak masuk riwayat shell).
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Repositories\UserRepository;
use App\Services\AuditService;

if (PHP_SAPI !== 'cli') {
    exit("Hanya dari command line.\n");
}

$opts = getopt('', ['name:', 'email:']);
$ask = static function (string $label): string {
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
};

$name = trim((string) ($opts['name'] ?? '')) ?: $ask('Nama lengkap: ');
$email = UserRepository::normalizeEmail((string) ($opts['email'] ?? '') ?: $ask('Email: '));

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    exit("Nama atau email tidak valid.\n");
}
if (UserRepository::findByEmail($email) !== null) {
    exit("Email sudah terdaftar.\n");
}

if (stripos(PHP_OS, 'WIN') !== 0) {
    system('stty -echo');
}
$password = $ask('Password (min. 12 karakter): ');
fwrite(STDOUT, "\n");
$confirm = $ask('Ulangi password: ');
if (stripos(PHP_OS, 'WIN') !== 0) {
    system('stty echo');
}
fwrite(STDOUT, "\n");

if (mb_strlen($password) < 12 || strlen($password) > 72) {
    exit("Password HR minimal 12 karakter (maks. 72 byte).\n");
}
if (!hash_equals($password, $confirm)) {
    exit("Konfirmasi password tidak sama.\n");
}

$id = UserRepository::create([
    'name'                => $name,
    'email'               => $email,
    'password_hash'       => password_hash($password, PASSWORD_DEFAULT),
    'role'                => 'hr',
    'can_manage_accounts' => 1,
]);
AuditService::record(null, 'user.hr_created_cli', 'user', $id);
echo "Akun HR pengelola dibuat (id {$id}, {$email}).\n";
