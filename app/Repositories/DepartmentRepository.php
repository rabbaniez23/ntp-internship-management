<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

final class DepartmentRepository
{
    public static function active(): array
    {
        return Db::all('SELECT id, code, name FROM departments WHERE is_active = 1 ORDER BY name');
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT id, code, name, is_active FROM departments WHERE id = ?', [$id]);
    }

    public static function all(): array
    {
        return Db::all('SELECT id, code, name, is_active FROM departments ORDER BY name');
    }
}
