<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Support\Auth;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;

/** Helper bersama controller. Controller tidak berisi SQL maupun aturan status. */
abstract class Controller
{
    protected function user(): array
    {
        $u = Auth::user();
        if ($u === null) {
            throw new HttpException(401, 'AUTH_REQUIRED', 'Silakan masuk terlebih dahulu.');
        }
        return $u;
    }

    protected function view(string $view, array $data = [], int $status = 200, ?string $layout = 'app'): Response
    {
        return Response::view($view, $data, $status, $layout);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    /** Hanya path lokal yang diizinkan sebagai tujuan redirect (cegah open redirect). */
    protected function safeLocal(?string $path, string $fallback): string
    {
        return is_string($path) && preg_match('#^/[A-Za-z0-9/_\-]*$#', $path) && !str_starts_with($path, '//') ? $path : $fallback;
    }

    protected function expectedVersion(Request $r): int
    {
        return $r->int('expected_version', -1);
    }
}
