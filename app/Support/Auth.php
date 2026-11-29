<?php
declare(strict_types=1);

namespace App\Support;

use App\Repositories\UserRepository;

/**
 * Pengguna yang sedang login. Role & status selalu dibaca ulang dari database
 * setiap request; session hanya menyimpan user_id + auth_version + waktu.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $id = (int) Session::get('uid', 0);
        if ($id <= 0) {
            return null;
        }

        $now      = time();
        $idle     = (int) Config::get('session.idle_minutes', 60) * 60;
        $absolute = (int) Config::get('session.absolute_hours', 8) * 3600;
        if ($now - (int) Session::get('last_seen', 0) > $idle || $now - (int) Session::get('login_at', 0) > $absolute) {
            self::logout();
            Flash::add('error', 'Sesi kamu telah berakhir. Silakan masuk kembali.');
            return null;
        }

        $user = UserRepository::find($id);
        if ($user === null || !(int) $user['is_active'] || (int) $user['auth_version'] !== (int) Session::get('auth_version')) {
            self::logout();
            return null;
        }

        Session::set('last_seen', $now);
        return self::$user = $user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Csrf::rotate();
        Session::set('uid', (int) $user['id']);
        Session::set('auth_version', (int) $user['auth_version']);
        Session::set('login_at', time());
        Session::set('last_seen', time());
        self::$user = $user;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        Session::clear();
        Csrf::rotate();
        self::$user = null;
        self::$resolved = true;
    }

    /** Dashboard default per role. */
    public static function homeUrl(array $user): string
    {
        return match ($user['role']) {
            'hr'         => '/hr/dashboard',
            'department' => '/department/dashboard',
            default      => '/participant/dashboard',
        };
    }

    /** Untuk test: set pengguna aktif tanpa session. */
    public static function actingAs(?array $user): void
    {
        self::$user = $user;
        self::$resolved = true;
    }
}
