<?php
declare(strict_types=1);

namespace App\Support;

use PDO;
use Throwable;

/**
 * Akses database lewat PDO + prepared statements.
 * Kompatibel MySQL 8.4 dan MariaDB 10.11: sesi selalu UTC, utf8mb4_unicode_ci, mode strict.
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                Config::get('db.host'),
                (int) Config::get('db.port'),
                Config::get('db.name')
            );
            self::$pdo = new PDO($dsn, (string) Config::get('db.user'), (string) Config::get('db.pass'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
            self::$pdo->exec("SET time_zone = '+00:00'");
            self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            self::$pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        }
        return self::$pdo;
    }

    /** Menutup koneksi (dipakai test & script yang berganti database). */
    public static function reset(): void
    {
        self::$pdo = null;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $v = $stmt->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Menjalankan UPDATE/DELETE; mengembalikan jumlah baris terpengaruh. */
    public static function exec(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** Menjalankan INSERT; mengembalikan id baru. */
    public static function insert(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * Menjalankan $fn dalam satu transaksi. Error apa pun → rollback dan dilempar ulang.
     * Transaksi bersarang memakai transaksi luar.
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn();
        }
        // Deadlock/serialization failure (SQLSTATE 40001, MySQL 1213) diulang hingga 3 kali:
        // seluruh transaksi di-rollback oleh server sehingga aman dijalankan ulang dari awal.
        for ($attempt = 1; ; $attempt++) {
            $pdo->beginTransaction();
            try {
                $result = $fn();
                $pdo->commit();
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $retry = $e instanceof \PDOException && ($e->getCode() === '40001' || (int) ($e->errorInfo[1] ?? 0) === 1213);
                if (!$retry || $attempt >= 3) {
                    throw $e;
                }
                usleep(random_int(20000, 80000) * $attempt);
            }
        }
    }

    /** Placeholder IN (?, ?, ?) untuk daftar nilai. */
    public static function in(array $values): string
    {
        return implode(',', array_fill(0, max(1, count($values)), '?'));
    }
}
