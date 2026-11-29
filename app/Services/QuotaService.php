<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\DepartmentRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\ValidationException;

/**
 * Konfigurasi kuota tahunan (BR-16…BR-21). Kuota = jumlah penerimaan per tahun,
 * bukan peserta aktif bersamaan. Angka "terpakai" hanya berubah lewat ledger penempatan.
 */
final class QuotaService
{
    /**
     * POST /hr/quotas/{year} — buat/ubah kapasitas global + seluruh alokasi departemen secara atomik.
     * $in: capacity, is_open, allocations[dept_id] => n, reason, expected_version (0 = buat baru), operation_key
     */
    public static function save(array $hr, int $year, array $in): void
    {
        if ($hr['role'] !== 'hr') {
            throw HttpException::forbidden();
        }
        if ($year < 2020 || $year > 2100) {
            throw HttpException::notFound();
        }
        $errors = [];
        $cap = self::nonNegative($in['capacity'] ?? null);
        if ($cap === null) {
            $errors['capacity'] = 'Kapasitas global harus bilangan bulat 0 atau lebih.';
        }
        $alloc = [];
        foreach ((array) ($in['allocations'] ?? []) as $deptId => $value) {
            $n = self::nonNegative($value);
            if ($n === null) {
                $errors["allocations.{$deptId}"] = 'Isi dengan bilangan bulat 0 atau lebih.';
                continue;
            }
            $alloc[(int) $deptId] = $n;
        }
        $reason = trim((string) ($in['reason'] ?? ''));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            $errors['reason'] = 'Alasan perubahan wajib diisi (5–1.000 karakter).';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        $validDepts = array_map('intval', array_column(DepartmentRepository::all(), 'id'));
        foreach (array_keys($alloc) as $d) {
            if (!in_array($d, $validDepts, true)) {
                throw new ValidationException(["allocations.{$d}" => 'Departemen tidak dikenal.']);
            }
        }

        Db::transaction(static function () use ($hr, $year, $in, $cap, $alloc, $reason): void {
            OperationService::once((int) $hr['id'], 'quota.save', (string) ($in['operation_key'] ?? ''), ['year' => $year, 'capacity' => $cap, 'alloc' => $alloc], static function () use ($hr, $year, $in, $cap, $alloc, $reason): array {
                $row = Db::one('SELECT * FROM annual_quotas WHERE year = ? FOR UPDATE', [$year]);
                $expected = (int) ($in['expected_version'] ?? -1);
                if ($row === null && $expected !== 0) {
                    throw HttpException::stale();
                }
                if ($row !== null && (int) $row['version'] !== $expected) {
                    throw HttpException::stale();
                }
                $current = [];
                foreach (Db::all('SELECT * FROM department_quotas WHERE quota_year = ? FOR UPDATE', [$year]) as $dq) {
                    $current[(int) $dq['department_id']] = $dq;
                }
                // Departemen yang tidak dikirim tetap pada nilai lamanya.
                $final = [];
                foreach ($current as $d => $dq) {
                    $final[$d] = $alloc[$d] ?? (int) $dq['capacity'];
                }
                foreach ($alloc as $d => $n) {
                    $final[$d] = $n;
                }
                $errors = [];
                foreach ($final as $d => $n) {
                    $used = (int) ($current[$d]['used_count'] ?? 0);
                    if ($n < $used) {
                        $errors["allocations.{$d}"] = "Tidak boleh lebih kecil dari yang sudah terpakai ({$used}).";
                    }
                }
                $sum = array_sum($final);
                if ($sum > $cap) {
                    $errors['capacity'] = "Total alokasi departemen ({$sum}) melebihi kapasitas global ({$cap}).";
                }
                $globalUsed = (int) ($row['used_count'] ?? 0);
                if ($cap < $globalUsed) {
                    $errors['capacity'] = "Kapasitas tidak boleh lebih kecil dari penerimaan yang sudah tercatat ({$globalUsed}).";
                }
                if ($errors !== []) {
                    throw new ValidationException($errors, 'Periksa kembali angka kuota.');
                }
                $isOpen = !empty($in['is_open']) ? 1 : 0;
                $before = $row ? ['capacity' => (int) $row['capacity'], 'is_open' => (int) $row['is_open'], 'allocations' => array_map(static fn ($dq) => (int) $dq['capacity'], $current)] : null;
                if ($row === null) {
                    Db::insert('INSERT INTO annual_quotas (year, capacity, is_open, created_at, updated_at) VALUES (?, ?, ?, ?, ?)', [$year, $cap, $isOpen, Clock::nowDb(), Clock::nowDb()]);
                } else {
                    Db::exec('UPDATE annual_quotas SET capacity = ?, is_open = ?, version = version + 1, updated_at = ? WHERE year = ?', [$cap, $isOpen, Clock::nowDb(), $year]);
                }
                foreach ($final as $d => $n) {
                    if (isset($current[$d])) {
                        if ((int) $current[$d]['capacity'] !== $n) {
                            Db::exec('UPDATE department_quotas SET capacity = ?, version = version + 1, updated_at = ? WHERE id = ?', [$n, Clock::nowDb(), $current[$d]['id']]);
                        }
                    } else {
                        Db::insert('INSERT INTO department_quotas (quota_year, department_id, capacity, created_at, updated_at) VALUES (?, ?, ?, ?, ?)', [$year, $d, $n, Clock::nowDb(), Clock::nowDb()]);
                    }
                }
                AuditService::record((int) $hr['id'], $row === null ? 'quota.created' : 'quota.updated', 'quota', $year, $before,
                    ['capacity' => $cap, 'is_open' => $isOpen, 'allocations' => $final], $reason);
                return ['quota', $year];
            });
        });
    }

    private static function nonNegative(mixed $v): ?int
    {
        if (is_int($v)) {
            return $v >= 0 ? $v : null;
        }
        $v = trim((string) $v);
        return preg_match('/^\d{1,6}$/', $v) ? (int) $v : null;
    }

    /**
     * Rekonsiliasi cache used_count dengan ledger (BR-20). Mengembalikan daftar selisih yang diperbaiki.
     */
    public static function reconcile(?int $year = null): array
    {
        return Db::transaction(static function () use ($year): array {
            $fixed = [];
            $years = $year !== null ? [$year] : array_map('intval', array_column(Db::all('SELECT year FROM annual_quotas'), 'year'));
            foreach ($years as $y) {
                $row = Db::one('SELECT * FROM annual_quotas WHERE year = ? FOR UPDATE', [$y]);
                if ($row === null) {
                    continue;
                }
                $ledger = (int) Db::value('SELECT COUNT(*) FROM quota_allocations WHERE quota_year = ? AND released_at IS NULL', [$y]);
                if ($ledger !== (int) $row['used_count']) {
                    $fixed[] = "Global {$y}: {$row['used_count']} → {$ledger}";
                    Db::exec('UPDATE annual_quotas SET used_count = ? WHERE year = ?', [$ledger, $y]);
                }
                foreach (Db::all('SELECT * FROM department_quotas WHERE quota_year = ? FOR UPDATE', [$y]) as $dq) {
                    $n = (int) Db::value('SELECT COUNT(*) FROM quota_allocations WHERE department_quota_id = ? AND released_at IS NULL', [$dq['id']]);
                    if ($n !== (int) $dq['used_count']) {
                        $fixed[] = "Departemen #{$dq['department_id']} {$y}: {$dq['used_count']} → {$n}";
                        Db::exec('UPDATE department_quotas SET used_count = ? WHERE id = ?', [$n, $dq['id']]);
                    }
                }
                Db::exec('UPDATE annual_quotas SET last_reconciled_at = ? WHERE year = ?', [Clock::nowDb(), $y]);
            }
            return $fixed;
        });
    }

    /** Sisa yang benar-benar bisa dipakai departemen = MIN(sisa global, sisa departemen). */
    public static function availability(int $year, int $departmentId): array
    {
        $annual = Db::one('SELECT * FROM annual_quotas WHERE year = ?', [$year]);
        $dept = Db::one('SELECT * FROM department_quotas WHERE quota_year = ? AND department_id = ?', [$year, $departmentId]);
        $g = $annual ? (int) $annual['capacity'] - (int) $annual['used_count'] : 0;
        $d = $dept ? (int) $dept['capacity'] - (int) $dept['used_count'] : 0;
        return [
            'annual'    => $annual,
            'dept'      => $dept,
            'global_remaining' => $g,
            'dept_remaining'   => $d,
            'available' => ($annual && (int) $annual['is_open'] === 1) ? max(0, min($g, $d)) : 0,
        ];
    }
}
