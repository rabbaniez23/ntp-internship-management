<?php
declare(strict_types=1);

namespace App\Support;

/** Pesan satu kali (toast), error field, dan input lama setelah redirect. */
final class Flash
{
    public static function add(string $type, string $message): void
    {
        $all = Session::get('_flash', []);
        $all[] = ['type' => $type, 'message' => $message];
        Session::set('_flash', $all);
    }

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    /** Diambil oleh layout; sekali tampil lalu hilang. */
    public static function pullAll(): array
    {
        return Session::pull('_flash', []);
    }
}
