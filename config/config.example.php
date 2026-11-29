<?php
/*
 * Contoh konfigurasi. JANGAN menaruh rahasia di file ini.
 * Salin menjadi config/config.local.php (di-ignore git) lalu isi nilai aslinya.
 * Nilai di config.local.php menimpa nilai di sini.
 */
return [
    'app' => [
        'name'      => 'NTP Internship Management',
        'env'       => 'local',              // local | production
        'url'       => 'http://localhost:8000',
        'debug'     => true,                 // tampilkan detail error (matikan di produksi)
        'demo_mode' => false,                // true = tombol "Masuk cepat" & data demo diizinkan
        'timezone'  => 'Asia/Jakarta',       // zona tampilan & tanggal operasional
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'ntp_internship',
        'user'    => 'root',
        'pass'    => '',
    ],
    'session' => [
        'name'           => 'ntp_session',
        'idle_minutes'   => 60,
        'absolute_hours' => 8,
        'secure_cookie'  => false,           // true bila situs diakses lewat HTTPS
    ],
    'security' => [
        'login_max_attempts'   => 5,
        'login_window_minutes' => 15,
    ],
    'upload' => [
        'max_bytes' => 10485760,             // 10 MiB per file
    ],
    'paths' => [
        'storage' => dirname(__DIR__) . '/storage',
    ],
];
