<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

final class UserRepository
{
    private const COLUMNS = 'u.id, u.name, u.email, u.password_hash, u.role, u.department_id, u.can_manage_accounts,
        u.is_active, u.must_change_password, u.auth_version, u.last_login_at, u.version, d.name AS department_name, d.code AS department_code';

    public static function find(int $id): ?array
    {
        return Db::one('SELECT ' . self::COLUMNS . ' FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Db::one('SELECT ' . self::COLUMNS . ' FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.email = ?', [self::normalizeEmail($email)]);
    }

    /** Kunci baris user (urutan lock: users sebelum applications). */
    public static function lock(int $id): void
    {
        Db::value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function create(array $data): int
    {
        return Db::insert(
            'INSERT INTO users (name, email, password_hash, role, department_id, can_manage_accounts, is_active, must_change_password, password_changed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                self::normalizeEmail($data['email']),
                $data['password_hash'],
                $data['role'],
                $data['department_id'] ?? null,
                (int) ($data['can_manage_accounts'] ?? 0),
                (int) ($data['is_active'] ?? 1),
                (int) ($data['must_change_password'] ?? 0),
                Clock::nowDb(),
            ]
        );
    }

    public static function touchLogin(int $id): void
    {
        Db::exec('UPDATE users SET last_login_at = ? WHERE id = ?', [Clock::nowDb(), $id]);
    }

    public static function updatePasswordHash(int $id, string $hash, bool $bumpAuthVersion): void
    {
        Db::exec(
            'UPDATE users SET password_hash = ?, password_changed_at = ?, must_change_password = 0,
             auth_version = auth_version + ?, version = version + 1 WHERE id = ?',
            [$hash, Clock::nowDb(), $bumpAuthVersion ? 1 : 0, $id]
        );
    }

    public static function updateName(int $id, string $name): void
    {
        Db::exec('UPDATE users SET name = ?, version = version + 1 WHERE id = ?', [$name, $id]);
    }

    /** Daftar id user aktif untuk notifikasi (HR atau departemen tertentu). */
    public static function activeIds(string $role, ?int $departmentId = null): array
    {
        $sql = 'SELECT id FROM users WHERE role = ? AND is_active = 1';
        $params = [$role];
        if ($departmentId !== null) {
            $sql .= ' AND department_id = ?';
            $params[] = $departmentId;
        }
        return array_map('intval', array_column(Db::all($sql, $params), 'id'));
    }

    /** Akun internal aktif (id, name) untuk pilihan form. */
    public static function activeList(string $role, ?int $departmentId = null): array
    {
        $sql = 'SELECT id, name, department_id FROM users WHERE role = ? AND is_active = 1';
        $params = [$role];
        if ($departmentId !== null) {
            $sql .= ' AND department_id = ?';
            $params[] = $departmentId;
        }
        return Db::all($sql . ' ORDER BY name', $params);
    }
}
