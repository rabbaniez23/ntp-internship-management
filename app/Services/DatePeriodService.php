<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/** Aturan tanggal magang: minimal 3 bulan kalender (bukan 90 hari tetap). docs/07 §6 */
final class DatePeriodService
{
    public const MIN_MONTHS = 3;

    /** Tambah bulan dengan clamp ke akhir bulan (31 Jan + 1 bulan = 28/29 Feb). */
    public static function addMonthsClamped(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $y = (int) $date->format('Y');
        $m = (int) $date->format('n') + $months;
        $y += intdiv($m - 1, 12);
        $m = (($m - 1) % 12) + 1;
        $lastDay = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        $d = min((int) $date->format('j'), $lastDay);
        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
    }

    /** Tanggal selesai paling cepat agar durasi minimal terpenuhi (4 Jan → 3 Apr). */
    public static function minimumEndDate(string $start): string
    {
        $s = new DateTimeImmutable($start);
        return self::addMonthsClamped($s, self::MIN_MONTHS)->modify('-1 day')->format('Y-m-d');
    }

    public static function meetsMinimum(string $start, string $end): bool
    {
        return $end >= self::minimumEndDate($start);
    }

    /** Durasi dalam bulan kalender penuh (untuk tampilan). */
    public static function monthsBetween(string $start, string $end): int
    {
        $months = 0;
        $s = new DateTimeImmutable($start);
        while (self::addMonthsClamped($s, $months + 1)->modify('-1 day')->format('Y-m-d') <= $end) {
            $months++;
            if ($months > 120) {
                break;
            }
        }
        return $months;
    }
}
