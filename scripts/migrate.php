<?php
declare(strict_types=1);

/*
 * Menjalankan migration SQL bernomor di database/migrations secara berurutan.
 * Versi yang sudah dijalankan dicatat di tabel schema_migrations (tidak diulang).
 *
 *   php scripts/migrate.php            # jalankan migration yang belum ada
 *   php scripts/migrate.php --create   # (lokal) buat database bila belum ada
 *   php scripts/migrate.php --status   # tampilkan status saja
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Support\Config;
use App\Support\Migrator;

if (PHP_SAPI !== 'cli') {
    exit("Hanya dari command line.\n");
}
$args = array_slice($argv, 1);

if (in_array('--create', $args, true)) {
    Migrator::createDatabase((string) Config::get('db.name'));
    echo 'Database ' . Config::get('db.name') . " siap.\n";
}

if (in_array('--status', $args, true)) {
    foreach (Migrator::status() as $version => $m) {
        echo '  [' . ($m['applied'] ? 'x' : ' ') . "] {$version}" . ($m['changed'] ? '  (PERINGATAN: isi berubah setelah dijalankan)' : '') . "\n";
    }
    exit(0);
}

try {
    $ran = Migrator::migrate(static function (string $msg): void {
        echo $msg;
    });
} catch (Throwable $e) {
    fwrite(STDERR, "\n" . $e->getMessage() . "\n");
    exit(1);
}
foreach (Migrator::status() as $version => $m) {
    if ($m['changed']) {
        fwrite(STDERR, "PERINGATAN: {$version} sudah dijalankan tetapi isinya berubah. Buat migration baru, jangan mengubah yang lama.\n");
    }
}
echo $ran === [] ? "Tidak ada migration baru.\n" : count($ran) . " migration dijalankan.\n";
