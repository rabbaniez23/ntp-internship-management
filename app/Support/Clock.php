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

    /** Untuk test. */
    public static function freeze(?DateTimeImmutable $at): void
    {
        self::$frozen = $at;
    }
}
