<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ProfileRepository;
use App\Repositories\UserRepository;
use App\Support\Clock;
use App\Support\Config;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/** Registrasi, login, rate limit, dan ganti password (docs/07 §3). */
final class AuthService
{
    public const PASSWORD_MIN = 8;
    public const PASSWORD_MAX = 64;

    /** Registrasi selalu membuat peserta; role dari client diabaikan. */
    public static function register(array $input): array
    {
        $v = new Validator($input);
        $v->required('name', 'Nama wajib diisi.')
          ->length('name', 2, 150, 'Nama 2–150 karakter.')
          ->required('email', 'Email wajib diisi.')
          ->email('email', 'Masukkan email yang valid, contoh nama@email.com.');
        self::validatePassword($v, (string) ($input['password'] ?? ''), (string) ($input['password_confirmation'] ?? ''), 'password', 'password_confirmation');
        $v->check(($input['agree'] ?? '') === '1', 'agree', 'Kamu perlu menyetujui ketentuan program.');
        $v->validate();

        $email = UserRepository::normalizeEmail($v->value('email'));
        return Db::transaction(static function () use ($v, $email, $input): array {
            if (UserRepository::findByEmail($email) !== null) {
                // Pesan generik: tidak membuka identitas pemilik email.
                throw new ValidationException(['email' => 'Email ini tidak dapat dipakai untuk mendaftar. Gunakan email lain atau masuk.']);
            }
            $id = UserRepository::create([
                'name'          => $v->value('name'),
                'email'         => $email,
                'password_hash' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
                'role'          => 'participant',
            ]);
            ProfileRepository::upsert($id, ['phone' => '', 'institution' => '', 'study_program' => '', 'education_level' => '']);
            AuditService::record($id, 'user.registered', 'user', $id);
            return UserRepository::find($id);
        });
    }

    /** Login: pesan error generik, rate limit per akun+IP. */
    public static function attempt(string $email, string $password, string $ip): array
    {
        $email = UserRepository::normalizeEmail($email);
        $key = hash('sha256', $email . '|' . $ip);
        $window = (int) Config::get('security.login_window_minutes', 15);
        $max = (int) Config::get('security.login_max_attempts', 5);
        $since = Clock::nowUtc()->modify("-{$window} minutes")->format('Y-m-d H:i:s.u');

        $failures = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE key_hash = ? AND succeeded = 0 AND attempted_at > ?', [$key, $since]);
        if ($failures >= $max) {
            throw new HttpException(429, 'TOO_MANY_ATTEMPTS', "Terlalu banyak percobaan masuk. Coba lagi dalam {$window} menit.");
        }

        $user = UserRepository::findByEmail($email);
        $ok = $user !== null && password_verify($password, $user['password_hash']) && (int) $user['is_active'] === 1;

        Db::insert('INSERT INTO login_attempts (key_hash, ip, succeeded) VALUES (?, ?, ?)', [$key, substr($ip, 0, 45), $ok ? 1 : 0]);
        if (!$ok) {
            // Waktu verifikasi tetap dijalankan walau email tidak ada (cegah enumerasi lewat waktu).
            if ($user === null) {
                password_verify($password, '$2y$10$usesomesillystringforsalt.ufYNEdV3VqKXAUZy0uSGuq3Ui');
            }
            throw new ValidationException(['email' => 'Email atau password salah.'], 'Email atau password salah. Periksa kembali lalu coba lagi.');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            UserRepository::updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT), false);
        }
        UserRepository::touchLogin((int) $user['id']);
        Db::exec('DELETE FROM login_attempts WHERE key_hash = ? AND succeeded = 0', [$key]);
        return UserRepository::find((int) $user['id']);
    }

    /** Masuk cepat akun demo: hanya saat DEMO_MODE dan hanya akun @demo.test. */
    public static function demoLogin(string $email): array
    {
        $email = UserRepository::normalizeEmail($email);
        if (!(bool) Config::get('app.demo_mode') || !str_ends_with($email, '@demo.test')) {
            throw HttpException::forbidden('Masuk cepat tidak tersedia.');
        }
        $user = UserRepository::findByEmail($email);
        if ($user === null || !(int) $user['is_active']) {
            throw HttpException::notFound('Akun demo tidak ditemukan. Jalankan seed demo terlebih dahulu.');
        }
        UserRepository::touchLogin((int) $user['id']);
        return $user;
    }

    public static function changePassword(array $user, array $input): void
    {
        $v = new Validator($input);
        $v->check(password_verify((string) ($input['current_password'] ?? ''), $user['password_hash']), 'current_password', 'Password saat ini salah.');
        self::validatePassword($v, (string) ($input['new_password'] ?? ''), (string) ($input['new_password_confirmation'] ?? ''), 'new_password', 'new_password_confirmation');
        $v->validate();

        UserRepository::updatePasswordHash((int) $user['id'], password_hash((string) $input['new_password'], PASSWORD_DEFAULT), true);
        AuditService::record((int) $user['id'], 'user.password_changed', 'user', (int) $user['id']);
    }

    private static function validatePassword(Validator $v, string $password, string $confirm, string $field, string $confirmField): void
    {
        $len = mb_strlen($password);
        $v->check($password !== '', $field, 'Password wajib diisi.');
        $v->check($password === '' || ($len >= self::PASSWORD_MIN && $len <= self::PASSWORD_MAX), $field, 'Password ' . self::PASSWORD_MIN . '–' . self::PASSWORD_MAX . ' karakter.');
        // bcrypt memotong input > 72 byte; tolak agar tidak terpotong diam-diam.
        $v->check(strlen($password) <= 72, $field, 'Password terlalu panjang.');
        $v->check($confirm !== '' && hash_equals($password, $confirm), $confirmField, 'Konfirmasi password tidak sama.');
    }
}
