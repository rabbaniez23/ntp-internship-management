<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Error dengan status HTTP dan kode mesin (lihat docs/08_ROUTE_CONTRACTS §2),
 * mis. 409 STALE_VERSION, 404 NOT_FOUND. Pesan aman untuk ditampilkan ke pengguna.
 */
class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Halaman atau data tidak ditemukan.'): self
    {
        return new self(404, 'NOT_FOUND', $message);
    }

    public static function forbidden(string $message = 'Kamu tidak memiliki akses ke halaman ini.'): self
    {
        return new self(403, 'FORBIDDEN', $message);
    }

    public static function conflict(string $code, string $message): self
    {
        return new self(409, $code, $message);
    }

    public static function stale(): self
    {
        return new self(409, 'STALE_VERSION', 'Data ini sudah diubah orang lain. Muat ulang halaman lalu coba lagi.');
    }
}
