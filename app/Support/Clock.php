<?php
declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/** Sumber waktu tunggal: UTC untuk penyimpanan, Asia/Jakarta untuk tanggal operasional. */
final class Clock
{
    private static ?DateTimeImmutable $frozen = null;

    public static function nowUtc(): DateTimeImmutable
    {
        return self::$frozen ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /** Format DATETIME(6) untuk kolom database. */
    public static function nowDb(): string
    {
        return self::nowUtc()->format('Y-m-d H:i:s.u');
    }

    public static function localZone(): DateTimeZone
    {
        return new DateTimeZone((string) Config::get('app.timezone', 'Asia/Jakarta'));
    }

    /** Tanggal hari ini menurut zona operasional (Y-m-d). */
    public static function todayLocal(): string
    {
        return self::nowUtc()->setTimezone(self::localZone())->format('Y-m-d');
    }

    /** "2026-12-01" + "09:30" (waktu lokal) → DATETIME UTC untuk database; null bila tidak valid. */
    public static function localToDb(string $date, string $time): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "{$date} {$time}", self::localZone());
        if ($d === false || $d->format('Y-m-d H:i') !== "{$date} {$time}") {
            return null;
        }
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }

    /** DATETIME UTC → objek waktu lokal. */
    public static function toLocal(string $utc): DateTimeImmutable
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(self::localZone());
    }

    /** Untuk test. */
    public static function freeze(?DateTimeImmutable $at): void
    {
        self::$frozen = $at;
    }
}
