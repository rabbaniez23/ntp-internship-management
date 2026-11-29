<?php
declare(strict_types=1);

/*
 * Tabel route eksplisit (docs/08_ROUTE_CONTRACTS). GET hanya membaca; semua POST memakai CSRF.
 * 'auth' => true | [role, ...]  ·  'guest' => true
 */

use App\Controllers\PageController;
use App\Support\Router;

return static function (Router $r): void {
    $P = ['auth' => ['participant']];
    $H = ['auth' => ['hr']];
    $D = ['auth' => ['department']];
    $HD = ['auth' => ['hr', 'department']];
    $ANY = ['auth' => true];

    // ---------- Publik & autentikasi ----------
    $r->get('/', 'PublicController@home');
    $r->get('/health', 'PublicController@health');
    $r->get('/password-help', 'PublicController@passwordHelp');
    $r->get('/login', 'AuthController@showLogin', ['guest' => true]);
    $r->post('/login', 'AuthController@login', ['guest' => true]);
    $r->post('/demo-login', 'AuthController@demoLogin', ['guest' => true]);
    $r->get('/register', 'AuthController@showRegister', ['guest' => true]);
    $r->post('/register', 'AuthController@register', ['guest' => true]);
    $r->post('/logout', 'AuthController@logout', $ANY);

    // ---------- Bersama (semua role) ----------
    $r->get('/notifications', 'NotificationController@index', $ANY);
    $r->post('/notifications/read-all', 'NotificationController@readAll', $ANY);
    $r->get('/notifications/{id}', 'NotificationController@open', $ANY);
    $r->get('/profile', 'ProfileController@show', $ANY);
    $r->post('/profile', 'ProfileController@update', $ANY);
    $r->post('/account/password', 'ProfileController@password', $ANY);
    $r->get('/files/{id}/download', 'FileController@download', $ANY);

    // ---------- Peserta ----------
    $r->get('/participant/dashboard', 'ParticipantController@dashboard', $P);
    $r->get('/participant/applications', 'ParticipantController@applications', $P);
    $r->get('/participant/applications/new', 'ParticipantController@create', $P);
    $r->post('/participant/applications', 'ParticipantController@store', $P);
    $r->get('/participant/applications/{id}', 'ParticipantController@show', $P);
    $r->get('/participant/applications/{id}/edit', 'ParticipantController@edit', $P);
    $r->post('/participant/applications/{id}/draft', 'ParticipantController@saveDraft', $P);
    $r->post('/participant/applications/{id}/documents', 'ParticipantController@upload', $P);
    $r->post('/participant/applications/{id}/submit', 'ParticipantController@submit', $P);
    $r->post('/participant/applications/{id}/withdraw', 'ParticipantController@withdraw', $P);

    // ---------- HR & departemen ----------
    $r->get('/hr/dashboard', 'HrController@dashboard', $H);
    $r->get('/hr/applications', 'HrController@applications', $H);
    $r->get('/department/dashboard', 'DepartmentController@dashboard', $D);
    $r->get('/department/applications', 'DepartmentController@applications', $D);
    $r->get('/applications/{id}', 'ReviewController@show', $HD);
    $r->post('/applications/{id}/document-decision', 'ReviewController@decideDocument', $HD);

    // ---------- Halaman fase berikutnya (data contoh) ----------
    foreach (PageController::paths() as $path) {
        $role = explode('/', trim($path, '/'))[0];
        $r->get($path, 'PageController@show', ['auth' => [$role === 'participant' ? 'participant' : ($role === 'hr' ? 'hr' : 'department')]]);
    }

    // ---------- Alamat lama prototype (.html) ----------
    $legacy = [
        '/index.html' => '/', '/masuk.html' => '/login', '/daftar.html' => '/register', '/lupa-password.html' => '/password-help',
        '/peserta/dashboard.html' => '/participant/dashboard', '/peserta/lamaran.html' => '/participant/applications',
        '/peserta/lamaran-form.html' => '/participant/applications', '/peserta/pertemuan.html' => '/participant/meetings',
        '/peserta/magang.html' => '/participant/placement', '/peserta/laporan.html' => '/participant/reports',
        '/peserta/laporan-form.html' => '/participant/reports/weekly', '/peserta/laporan-akhir.html' => '/participant/final-report',
        '/peserta/notifikasi.html' => '/notifications', '/peserta/profil.html' => '/profile',
        '/hr/dashboard.html' => '/hr/dashboard', '/hr/lamaran.html' => '/hr/applications', '/hr/lamaran-detail.html' => '/hr/applications',
        '/hr/pertemuan.html' => '/hr/meetings', '/hr/penempatan.html' => '/hr/placements', '/hr/kalender.html' => '/hr/calendar',
        '/hr/kuota.html' => '/hr/quotas', '/hr/monitoring.html' => '/hr/reports', '/hr/ekspor.html' => '/hr/export',
        '/hr/pengaturan.html' => '/hr/settings', '/hr/notifikasi.html' => '/notifications',
        '/departemen/dashboard.html' => '/department/dashboard', '/departemen/kandidat.html' => '/department/applications',
        '/departemen/kandidat-detail.html' => '/department/applications', '/departemen/pertemuan.html' => '/department/meetings',
        '/departemen/peserta.html' => '/department/participants', '/departemen/kalender.html' => '/department/calendar',
        '/departemen/laporan.html' => '/department/reports', '/departemen/laporan-review.html' => '/department/reports/review',
        '/departemen/notifikasi.html' => '/notifications',
    ];
    foreach ($legacy as $from => $to) {
        $r->redirect($from, $to);
    }
};
