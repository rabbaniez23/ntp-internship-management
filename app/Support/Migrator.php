<?php
declare(strict_types=1);

namespace App\Support;

use PDOException;
use RuntimeException;

/** Menjalankan migration SQL bernomor; dipakai scripts/migrate.php dan tests/run.php. */
final class Migrator
{
    public static function ensureTable(): void
    {
        Db::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version    VARCHAR(100) NOT NULL PRIMARY KEY,
                checksum   CHAR(64)     NOT NULL,
                applied_at DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return array<string, array{file:string, checksum:string, applied:bool, changed:bool}> */
    public static function status(): array
    {
        self::ensureTable();
        $applied = [];
        foreach (Db::all('SELECT version, checksum FROM schema_migrations') as $row) {
            $applied[$row['version']] = $row['checksum'];
        }
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        sort($files, SORT_STRING);
        $out = [];
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            $sum = hash('sha256', (string) file_get_contents($file));
            $out[$version] = ['file' => $file, 'checksum' => $sum, 'applied' => isset($applied[$version]), 'changed' => isset($applied[$version]) && $applied[$version] !== $sum];
        }
        return $out;
    }

    /** Jalankan migration yang belum ada. Mengembalikan daftar versi yang dijalankan. */
    public static function migrate(?callable $log = null): array
    {
        $ran = [];
        foreach (self::status() as $version => $m) {
            if ($m['applied']) {
                continue;
            }
            $log && $log("Menjalankan {$version} ... ");
            foreach (self::split((string) file_get_contents($m['file'])) as $statement) {
                try {
                    Db::pdo()->exec($statement);
                } catch (PDOException $e) {
                    throw new RuntimeException("Migration {$version} gagal: " . $e->getMessage() . "\n" . substr($statement, 0, 400), 0, $e);
                }
            }
            Db::insert('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)', [$version, $m['checksum']]);
            $log && $log("OK\n");
            $ran[] = $version;
        }
        return $ran;
    }

    /** Pisahkan file SQL per statement (titik koma di akhir baris), abaikan komentar baris. */
    public static function split(string $sql): array
    {
        $lines = array_filter(preg_split('/\R/', $sql) ?: [], static fn (string $l) => !preg_match('/^\s*--/', $l));
        $parts = preg_split('/;\s*(\R|$)/', implode("\n", $lines)) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn (string $s) => $s !== ''));
    }

    /** Buat database bila belum ada (untuk lokal/test). Nama divalidasi. */
    public static function createDatabase(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new RuntimeException('Nama database tidak valid.');
        }
        $pdo = new \PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', Config::get('db.host'), (int) Config::get('db.port')),
            (string) Config::get('db.user'),
            (string) Config::get('db.pass'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
