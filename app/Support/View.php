<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Render template PHP di app/Views. Nama view hanya dari kode (bukan input pengguna).
 * Layout: 'app' (shell sidebar), 'public' (beranda), 'auth' (masuk/daftar), atau null.
 */
final class View
{
    private static array $sections = [];
    private static array $stack = [];

    /** Mulai section (mis. 'scripts' untuk script halaman yang harus dimuat setelah app.js). */
    public static function start(string $name): void
    {
        self::$stack[] = $name;
        ob_start();
    }

    public static function end(): void
    {
        $name = array_pop(self::$stack);
        self::$sections[$name] = (self::$sections[$name] ?? '') . (string) ob_get_clean();
    }

    public static function section(string $name): string
    {
        return self::$sections[$name] ?? '';
    }

    public static function render(string $view, array $data = [], ?string $layout = 'app'): string
    {
        $content = self::partial($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial('layouts/' . $layout, $data + ['content' => $content]);
    }

    public static function partial(string $view, array $data = []): string
    {
        if (!preg_match('#^[a-z0-9/_-]+$#', $view)) {
            throw new RuntimeException('Nama view tidak valid.');
        }
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
