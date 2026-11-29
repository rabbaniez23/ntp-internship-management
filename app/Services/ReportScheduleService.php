<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Pembuatan assignment laporan (BR-30, BR-34, D-10, D-11):
 * blok tujuh hari sejak tanggal mulai, minggu terakhir boleh parsial,
 * deadline = akhir periode + 2 hari pukul 23.59.59 WIB. Satu laporan akhir per penempatan.
 */
final class ReportScheduleService
{
    public const DUE_DAYS_AFTER = 2;

    /** Daftar minggu untuk periode: [week_index => [start, end, due_utc]]. */
    public static function weeks(string $start, string $end): array
    {
        $s = new DateTimeImmutable($start);
        $e = new DateTimeImmutable($end);
        $days = (int) $s->diff($e)->days + 1;
        $n = (int) ceil($days / 7);
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $ps = $s->modify('+' . (7 * ($i - 1)) . ' days');
            $pe = $ps->modify('+6 days');
            if ($pe > $e) {
                $pe = $e;
            }
            $out[$i] = [$ps->format('Y-m-d'), $pe->format('Y-m-d'), self::dueAt($pe->format('Y-m-d'))];
        }
        return $out;
    }

    public static function dueAt(string $periodEnd): string
    {
        $local = new DateTimeImmutable($periodEnd . ' 23:59:59.999999', Clock::localZone());
        return $local->modify('+' . self::DUE_DAYS_AFTER . ' days')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }

    /** Buat assignment mingguan + akhir (idempoten karena unique key). */
    public static function generate(int $placementId, string $start, string $end): void
    {
        foreach (self::weeks($start, $end) as $i => [$ps, $pe, $due]) {
            Db::exec(
                "INSERT IGNORE INTO report_assignments (placement_id, kind, week_index, period_start, period_end, due_at, created_at, updated_at)
                 VALUES (?, 'weekly', ?, ?, ?, ?, ?, ?)",
                [$placementId, $i, $ps, $pe, $due, Clock::nowDb(), Clock::nowDb()]
            );
        }
        Db::exec(
            "INSERT IGNORE INTO report_assignments (placement_id, kind, week_index, period_start, period_end, due_at, created_at, updated_at)
             VALUES (?, 'final', 0, ?, ?, NULL, ?, ?)",
            [$placementId, $start, $end, Clock::nowDb(), Clock::nowDb()]
        );
    }

    /**
     * Sesuaikan assignment setelah perubahan periode (BR-29). Minggu yang sudah punya kiriman
     * dipertahankan; minggu tanpa kiriman diregenerasi. Tolak bila perubahan memotong kiriman.
     */
    public static function regenerate(int $placementId, string $start, string $end): void
    {
        $new = self::weeks($start, $end);
        $existing = [];
        foreach (Db::all("SELECT * FROM report_assignments WHERE placement_id = ? AND kind = 'weekly' FOR UPDATE", [$placementId]) as $a) {
            $existing[(int) $a['week_index']] = $a;
        }
        foreach ($existing as $i => $a) {
            $hasWork = (int) $a['current_revision_number'] > 0;
            if (!isset($new[$i])) {
                if ($hasWork) {
                    throw HttpException::conflict('REPORT_CONFLICT', "Perubahan memotong laporan minggu ke-{$i} yang sudah diisi. Perlu penanganan manual.");
                }
                Db::exec('DELETE FROM report_assignments WHERE id = ?', [$a['id']]);
                continue;
            }
            [$ps, $pe, $due] = $new[$i];
            if ($a['period_start'] === $ps && $a['period_end'] === $pe) {
                continue;
            }
            if ($hasWork && $a['period_start'] !== $ps) {
                throw HttpException::conflict('REPORT_CONFLICT', "Perubahan menggeser periode laporan minggu ke-{$i} yang sudah diisi. Perlu penanganan manual.");
            }
            if ($hasWork && $pe < $a['period_end']) {
                throw HttpException::conflict('REPORT_CONFLICT', "Perubahan memperpendek laporan minggu ke-{$i} yang sudah diisi. Perlu penanganan manual.");
            }
            // Deadline lama tidak dimundurkan untuk minggu yang sudah diisi (BR-29).
            $dueKeep = $hasWork ? $a['due_at'] : $due;
            Db::exec('UPDATE report_assignments SET period_start = ?, period_end = ?, due_at = ?, version = version + 1 WHERE id = ?', [$ps, $pe, $dueKeep, $a['id']]);
        }
        Db::exec("UPDATE report_assignments SET period_start = ?, period_end = ?, version = version + 1 WHERE placement_id = ? AND kind = 'final'", [$start, $end, $placementId]);
        self::generate($placementId, $start, $end);
    }
}
