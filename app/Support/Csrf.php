<?php
declare(strict_types=1);

namespace App\Support;

/** Token CSRF per session; wajib pada semua POST termasuk logout dan upload. */
final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || strlen($t) !== 64) {
            $t = bin2hex(random_bytes(32));
            Session::set('_csrf', $t);
        }
        return $t;
    }

    public static function verify(Request $request): bool
    {
        $sent = $request->input('_csrf', '');
        $sent = is_string($sent) ? $sent : '';
        $real = Session::get('_csrf');
        return is_string($real) && $sent !== '' && hash_equals($real, $sent);
    }

    /** Token baru setelah login/logout. */
    public static function rotate(): void
    {
        Session::forget('_csrf');
    }
}
