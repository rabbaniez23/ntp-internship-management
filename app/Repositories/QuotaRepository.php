<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** Baca kuota (agregat). Mutasi kuota ada di fase 4 (QuotaService/PlacementService). */
final class QuotaRepository
{
    public static function annual(int $year): ?array
    {
        return Db::one('SELECT year, capacity, used_count, is_open, version FROM annual_quotas WHERE year = ?', [$year]);
    }

    /** Alokasi per departemen untuk satu tahun; sisa dihitung, tidak disimpan. */
    public static function departments(int $year): array
    {
        return Db::all(
            'SELECT d.id AS department_id, d.name, dq.capacity, dq.used_count, (dq.capacity - dq.used_count) AS remaining
             FROM department_quotas dq JOIN departments d ON d.id = dq.department_id
             WHERE dq.quota_year = ? ORDER BY d.name',
            [$year]
        );
    }

    public static function department(int $year, int $departmentId): ?array
    {
        return Db::one('SELECT capacity, used_count FROM department_quotas WHERE quota_year = ? AND department_id = ?', [$year, $departmentId]);
    }

    /** Tahun pendaftaran yang ditawarkan di halaman publik: tahun kuota terbuka terbaru. */
    public static function registrationYear(): ?int
    {
        $y = Db::value('SELECT MAX(year) FROM annual_quotas WHERE is_open = 1');
        return $y === null ? null : (int) $y;
    }

    /** Tahun kuota terbuka terdekat (untuk tampilan default). */
    public static function defaultYear(): ?int
    {
        $y = Db::value('SELECT year FROM annual_quotas WHERE is_open = 1 ORDER BY year LIMIT 1');
        return $y === null ? null : (int) $y;
    }
}
