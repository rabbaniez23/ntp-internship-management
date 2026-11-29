<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\OperationKeyRepository;
use App\Support\HttpException;
use PDOException;

/**
 * Idempotensi tindakan (docs/07 §4): klik ganda / retry dengan operation_key yang sama
 * mengembalikan hasil pertama; key sama dengan payload berbeda → 409.
 * Harus dipanggil DI DALAM transaksi bisnis yang sama.
 */
final class OperationService
{
    /**
     * @param callable():array{0:?string,1:?int} $fn  mengembalikan [result_type, result_id]
     * @return array{replayed:bool, result_type:?string, result_id:?int}
     */
    public static function once(int $actorId, string $action, string $key, array $payload, callable $fn): array
    {
        if (!preg_match('/^[a-f0-9]{32,64}$/', $key)) {
            throw new HttpException(400, 'MALFORMED_REQUEST', 'Formulir tidak lengkap. Muat ulang halaman lalu coba lagi.');
        }
        ksort($payload);
        $hash = hash('sha256', $action . '|' . json_encode($payload));

        $existing = OperationKeyRepository::lock($actorId, $action, $key);
        if ($existing !== null) {
            if (!hash_equals($existing['request_hash'], $hash)) {
                throw HttpException::conflict('IDEMPOTENCY_KEY_REUSED', 'Permintaan ini sudah pernah dikirim dengan isi berbeda. Muat ulang halaman.');
            }
            return ['replayed' => true, 'result_type' => $existing['result_type'], 'result_id' => $existing['result_id'] !== null ? (int) $existing['result_id'] : null];
        }

        [$type, $id] = $fn();
        try {
            OperationKeyRepository::store($actorId, $action, $key, $hash, $type, $id);
        } catch (PDOException $e) {
            // Request paralel dengan key sama: unique constraint menolak, transaksi ini di-rollback.
            throw HttpException::conflict('STALE_VERSION', 'Permintaan yang sama sedang diproses. Muat ulang halaman.');
        }
        return ['replayed' => false, 'result_type' => $type, 'result_id' => $id];
    }
}
