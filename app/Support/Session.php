<?php
declare(strict_types=1);

namespace App\Support;

/** Session PHP dengan pengaturan aman (docs/07_TECHNICAL_SPEC §3). */
final class Session
{
    private static bool $started = false;

    public static function start(bool $https = false): void
    {
        if (self::$started || PHP_SAPI === 'cli') {
            self::$started = true;
            $_SESSION ??= [];
            return;
        }
        $dir = Config::get('paths.storage') . '/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        ini_set('session.save_path', $dir);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) ((int) Config::get('session.absolute_hours', 8) * 3600));
        session_name((string) Config::get('session.name', 'ntp_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https || (bool) Config::get('session.secure_cookie', false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::$started = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $v = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $v;
    }

    /** Ganti session ID setelah login / perubahan kewenangan. */
    public static function regenerate(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Kosongkan isi session (logout), tetap menyisakan session baru untuk flash. */
    public static function clear(): void
    {
        $_SESSION = [];
        self::regenerate();
    }
}
