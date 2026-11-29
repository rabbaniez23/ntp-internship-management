<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/**
 * Pengaturan HR pengelola (docs/08 §10, D-14): akun internal, departemen, checklist berkas,
 * dan tautan reset password sekali pakai (D-20: dikirim manual oleh HR).
 */
final class SettingsService
{
    public const RESET_HOURS = 24;

    public static function assertManager(array $user): void
    {
        if ($user['role'] !== 'hr' || (int) $user['can_manage_accounts'] !== 1) {
            throw HttpException::forbidden('Menu ini hanya untuk HR pengelola.');
        }
    }

    // ---------- Departemen ----------

    public static function saveDepartment(array $hr, array $in): int
    {
        self::assertManager($hr);
        $id = (int) ($in['id'] ?? 0);
        $v = new Validator($in);
        $v->required('code', 'Kode wajib diisi.')->regex('code', '/^[A-Z0-9]{2,10}$/', 'Kode 2–10 huruf kapital/angka, mis. IT.')
          ->required('name', 'Nama wajib diisi.')->length('name', 2, 120, 'Nama 2–120 karakter.')->validate();
        $code = $v->value('code');
        $dup = Db::value('SELECT id FROM departments WHERE code = ? AND id <> ?', [$code, $id]);
        if ($dup !== null) {
            throw new ValidationException(['code' => 'Kode sudah dipakai departemen lain.']);
        }
        $active = !empty($in['is_active']) ? 1 : 0;
        return Db::transaction(static function () use ($hr, $id, $code, $v, $active): int {
            if ($id > 0) {
                $old = Db::one('SELECT * FROM departments WHERE id = ? FOR UPDATE', [$id]);
                if ($old === null) {
                    throw HttpException::notFound();
                }
                if (!$active && (int) Db::value("SELECT COUNT(*) FROM placements WHERE department_id = ? AND status IN ('pending_confirmation','scheduled','active','pending_completion')", [$id]) > 0) {
                    throw new ValidationException(['is_active' => 'Masih ada peserta magang berjalan di departemen ini.']);
                }
                Db::exec('UPDATE departments SET code = ?, name = ?, is_active = ? WHERE id = ?', [$code, $v->value('name'), $active, $id]);
                AuditService::record((int) $hr['id'], 'department.updated', 'department', $id, ['code' => $old['code'], 'name' => $old['name'], 'is_active' => (int) $old['is_active']], ['code' => $code, 'name' => $v->value('name'), 'is_active' => $active]);
                return $id;
            }
            $nid = Db::insert('INSERT INTO departments (code, name, is_active) VALUES (?, ?, ?)', [$code, $v->value('name'), $active]);
            AuditService::record((int) $hr['id'], 'department.created', 'department', $nid, null, ['code' => $code, 'name' => $v->value('name')]);
            return $nid;
        });
    }

    // ---------- Checklist berkas (hanya memengaruhi lamaran baru) ----------

    public static function saveRequirement(array $hr, array $in): int
    {
        self::assertManager($hr);
        $id = (int) ($in['id'] ?? 0);
        $v = new Validator($in);
        $v->required('code', 'Kode wajib diisi.')->regex('code', '/^[A-Z0-9_]{2,40}$/', 'Kode huruf kapital/angka/garis bawah, mis. SERTIFIKAT.')
          ->required('label', 'Nama berkas wajib diisi.')->length('label', 2, 150, 'Nama 2–150 karakter.')
          ->length('description', 0, 500, 'Keterangan maksimal 500 karakter.')
          ->regex('sort_order', '/^\d{1,4}$/', 'Urutan berupa angka.')
          ->regex('max_mb', '/^(?:[1-9]|10)$/', 'Ukuran maksimal 1–10 MB.')->validate();
        $code = $v->value('code');
        if (Db::value('SELECT id FROM document_requirements WHERE code = ? AND id <> ?', [$code, $id]) !== null) {
            throw new ValidationException(['code' => 'Kode sudah dipakai.']);
        }
        $data = [$code, $v->value('label'), $v->value('description') ?: null, !empty($in['is_required']) ? 1 : 0, !empty($in['is_active']) ? 1 : 0, (int) ($v->value('sort_order') ?: 50), ((int) ($v->value('max_mb') ?: 10)) * 1048576];
        return Db::transaction(static function () use ($hr, $id, $data): int {
            if ($id > 0) {
                if (Db::value('SELECT id FROM document_requirements WHERE id = ? FOR UPDATE', [$id]) === null) {
                    throw HttpException::notFound();
                }
                Db::exec('UPDATE document_requirements SET code = ?, label = ?, description = ?, is_required = ?, is_active = ?, sort_order = ?, max_size_bytes = ? WHERE id = ?', [...$data, $id]);
                AuditService::record((int) $hr['id'], 'requirement.updated', 'requirement', $id, null, ['code' => $data[0], 'required' => $data[3], 'active' => $data[4]]);
                return $id;
            }
            $nid = Db::insert('INSERT INTO document_requirements (code, label, description, is_required, is_active, sort_order, max_size_bytes) VALUES (?, ?, ?, ?, ?, ?, ?)', $data);
            AuditService::record((int) $hr['id'], 'requirement.created', 'requirement', $nid, null, ['code' => $data[0]]);
            return $nid;
        });
    }

    // ---------- Akun internal ----------

    /** Buat akun HR/departemen. Password acak tidak diketahui siapa pun; aktivasi lewat tautan reset. */
    public static function createAccount(array $hr, array $in): array
    {
        self::assertManager($hr);
        $v = new Validator($in);
        $v->required('name', 'Nama wajib diisi.')->length('name', 2, 150, 'Nama 2–150 karakter.')
          ->required('email', 'Email wajib diisi.')->email('email', 'Email tidak valid.')
          ->in('role', ['hr', 'department'], 'Pilih role.');
        if (($in['role'] ?? '') === 'department') {
            $v->required('department_id', 'Pilih departemen.');
        }
        $v->validate();
        $email = UserRepository::normalizeEmail($v->value('email'));
        if (UserRepository::findByEmail($email) !== null) {
            throw new ValidationException(['email' => 'Email sudah terdaftar.']);
        }
        $dept = $v->value('role') === 'department' ? (int) $v->value('department_id') : null;
        if ($dept !== null && Db::value('SELECT id FROM departments WHERE id = ? AND is_active = 1', [$dept]) === null) {
            throw new ValidationException(['department_id' => 'Departemen tidak tersedia.']);
        }
        return Db::transaction(static function () use ($hr, $v, $email, $dept, $in): array {
            $id = UserRepository::create([
                'name' => $v->value('name'), 'email' => $email, 'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                'role' => $v->value('role'), 'department_id' => $dept, 'can_manage_accounts' => $v->value('role') === 'hr' && !empty($in['can_manage_accounts']) ? 1 : 0,
            ]);
            AuditService::record((int) $hr['id'], 'account.created', 'user', $id, null, ['role' => $v->value('role'), 'department_id' => $dept]);
            return [$id, self::issueReset($hr, $id)];
        });
    }

    /** Aktif/nonaktifkan akun internal. Nonaktif → semua sesi akun itu berakhir (auth_version naik). */
    public static function setActive(array $hr, int $userId, bool $active): void
    {
        self::assertManager($hr);
        if ($userId === (int) $hr['id']) {
            throw HttpException::conflict('INVALID_TRANSITION', 'Kamu tidak dapat menonaktifkan akunmu sendiri.');
        }
        Db::transaction(static function () use ($hr, $userId, $active): void {
            $u = Db::one('SELECT * FROM users WHERE id = ? FOR UPDATE', [$userId]);
            if ($u === null || $u['role'] === 'participant') {
                throw HttpException::notFound();
            }
            if (!$active && $u['role'] === 'hr' && (int) $u['can_manage_accounts'] === 1
                && (int) Db::value("SELECT COUNT(*) FROM users WHERE role = 'hr' AND can_manage_accounts = 1 AND is_active = 1 AND id <> ?", [$userId]) === 0) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Harus ada minimal satu HR pengelola yang aktif.');
            }
            if (!$active && $u['role'] === 'department'
                && (int) Db::value("SELECT COUNT(*) FROM placements WHERE supervisor_user_id = ? AND status IN ('pending_confirmation','scheduled','active','pending_completion')", [$userId]) > 0) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Akun ini masih menjadi pembimbing aktif. Ganti pembimbing peserta terlebih dahulu.');
            }
            Db::exec('UPDATE users SET is_active = ?, auth_version = auth_version + ?, version = version + 1 WHERE id = ?', [$active ? 1 : 0, $active ? 0 : 1, $userId]);
            AuditService::record((int) $hr['id'], $active ? 'account.activated' : 'account.deactivated', 'user', $userId);
        });
    }

    /** Buat tautan reset (token hanya dikembalikan sekali; yang disimpan hanya hash). */
    public static function issueReset(array $hr, int $userId): string
    {
        self::assertManager($hr);
        $u = UserRepository::find($userId);
        if ($u === null || (int) $u['is_active'] !== 1) {
            throw HttpException::notFound('Akun tidak ditemukan atau nonaktif.');
        }
        $token = bin2hex(random_bytes(32));
        Db::transaction(static function () use ($hr, $userId, $token): void {
            Db::exec('UPDATE password_reset_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [Clock::nowDb(), $userId]);
            Db::insert('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_by, created_at) VALUES (?, ?, ?, ?, ?)',
                [$userId, hash('sha256', $token), Clock::nowUtc()->modify('+' . self::RESET_HOURS . ' hours')->format('Y-m-d H:i:s.u'), $hr['id'], Clock::nowDb()]);
            AuditService::record((int) $hr['id'], 'account.reset_link_issued', 'user', $userId);
        });
        return $token;
    }

    /** Validasi token (untuk menampilkan form). */
    public static function findReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Db::one(
            'SELECT t.*, u.name, u.email FROM password_reset_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > ? AND u.is_active = 1',
            [hash('sha256', $token), Clock::nowDb()]
        );
    }

    /** Pakai token: set password baru, tandai token terpakai, akhiri sesi lama. */
    public static function useReset(string $token, string $password, string $confirm): void
    {
        $v = new Validator(['password' => $password]);
        $v->check(mb_strlen($password) >= 8 && strlen($password) <= 72, 'password', 'Password 8–72 karakter.')
          ->check(preg_match('/[A-Za-z]/', $password) === 1 && preg_match('/\d/', $password) === 1, 'password', 'Gunakan kombinasi huruf dan angka.')
          ->check($password === $confirm, 'password_confirmation', 'Konfirmasi password tidak sama.')->validate();
        Db::transaction(static function () use ($token, $password): void {
            $t = Db::one('SELECT * FROM password_reset_tokens WHERE token_hash = ? FOR UPDATE', [hash('sha256', $token)]);
            if ($t === null || $t['used_at'] !== null || $t['expires_at'] <= Clock::nowDb()) {
                throw HttpException::conflict('TOKEN_INVALID', 'Tautan reset tidak berlaku atau sudah dipakai. Minta tautan baru ke HR.');
            }
            UserRepository::updatePasswordHash((int) $t['user_id'], password_hash($password, PASSWORD_DEFAULT), true);
            Db::exec('UPDATE password_reset_tokens SET used_at = ? WHERE id = ?', [Clock::nowDb(), $t['id']]);
            AuditService::record((int) $t['user_id'], 'account.password_reset', 'user', (int) $t['user_id']);
        });
    }
}
