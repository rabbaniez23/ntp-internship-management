<?php
declare(strict_types=1);

namespace App\Support;

/** Konfigurasi: config.example.php ditimpa config.local.php (rahasia, tidak di git). */
final class Config
{
    private static array $items = [];

    public static function load(string $dir): void
    {
        $items = require $dir . '/config.example.php';
        $local = $dir . '/config.local.php';
        if (is_file($local)) {
            $items = array_replace_recursive($items, require $local);
        }
        self::$items = $items;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** Untuk test: menimpa nilai saat runtime. */
    public static function set(string $key, mixed $value): void
    {
        $ref = &self::$items;
        foreach (explode('.', $key) as $part) {
            if (!isset($ref[$part]) || !is_array($ref[$part])) {
                $ref[$part] = $ref[$part] ?? [];
            }
            $ref = &$ref[$part];
        }
        $ref = $value;
    }
}
