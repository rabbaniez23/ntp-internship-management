<?php
declare(strict_types=1);

/*
 * Bootstrap aplikasi: autoloader, helper, konfigurasi, zona waktu.
 * Dipakai oleh public/index.php, scripts/*.php, dan tests/run.php.
 */

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $path = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require BASE_PATH . '/app/Support/helpers.php';

App\Support\Config::load(BASE_PATH . '/config');

// Semua timestamp kejadian disimpan & dihitung dalam UTC; tampilan dikonversi ke Asia/Jakarta.
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
