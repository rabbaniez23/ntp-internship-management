<?php
declare(strict_types=1);

/*
 * Satu-satunya pintu masuk aplikasi (document root = public/).
 * Server pengembangan:  php -S localhost:8000 -t public public/index.php
 */

if (PHP_SAPI === 'cli-server') {
    // Biarkan server bawaan PHP melayani file statis (css, js, gambar, video) apa adanya.
    $file = __DIR__ . parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __FILE__ && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require __DIR__ . '/../app/bootstrap.php';

App\Support\App::run();
