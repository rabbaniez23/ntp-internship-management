<?php
declare(strict_types=1);

/* Memeriksa versi PHP, extension, folder storage, dan koneksi database.  php scripts/check-env.php */

require __DIR__ . '/../app/bootstrap.php';

use App\Support\Config;
use App\Support\Db;

$ok = true;
$line = static function (bool $pass, string $label, string $detail = '') use (&$ok): void {
    $ok = $ok && $pass;
    printf("  [%s] %s%s\n", $pass ? 'OK' : '!!', $label, $detail !== '' ? " — {$detail}" : '');
};

echo "Lingkungan NTP Internship Management\n";
$line(version_compare(PHP_VERSION, '8.3.0', '>='), 'PHP >= 8.3', PHP_VERSION);
foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'session', 'openssl', 'json'] as $ext) {
    $line(extension_loaded($ext), "extension {$ext}");
}

$storage = (string) Config::get('paths.storage');
foreach (['private', 'logs', 'sessions'] as $sub) {
    $dir = $storage . '/' . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $line(is_dir($dir) && is_writable($dir), "folder storage/{$sub} dapat ditulis");
}
$line(!str_starts_with(realpath($storage) ?: '', realpath(BASE_PATH . '/public') ?: '#'), 'storage berada di luar public/');

$line(is_file(BASE_PATH . '/config/config.local.php'), 'config/config.local.php ada', 'salin dari config.example.php bila belum');
$line(!(bool) Config::get('app.debug') || Config::get('app.env') !== 'production', 'debug mati di produksi');

$maxUpload = ini_get('upload_max_filesize');
$maxPost = ini_get('post_max_size');
echo "  [..] upload_max_filesize={$maxUpload}, post_max_size={$maxPost} (butuh ≥ 11M untuk berkas 10 MB)\n";

try {
    $version = (string) Db::value('SELECT VERSION()');
    $line(true, 'koneksi database', $version . ' · ' . Config::get('db.name'));
    $tables = (int) Db::value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()');
    echo "  [..] jumlah tabel: {$tables}\n";
} catch (Throwable $e) {
    $line(false, 'koneksi database', $e->getMessage());
}

echo $ok ? "Semua pemeriksaan lulus.\n" : "Ada pemeriksaan yang gagal.\n";
exit($ok ? 0 : 1);
