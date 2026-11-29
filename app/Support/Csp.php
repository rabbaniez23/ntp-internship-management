<?php
declare(strict_types=1);

namespace App\Support;

/** Content-Security-Policy dengan nonce per request untuk script inline di view. */
final class Csp
{
    private static ?string $nonce = null;

    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    public static function header(): string
    {
        $n = self::nonce();
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$n}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            "media-src 'self'",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
