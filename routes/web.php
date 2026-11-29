<?php
declare(strict_types=1);

/*
 * Tabel route eksplisit (docs/08_ROUTE_CONTRACTS). GET hanya membaca; semua POST memakai CSRF.
 * 'auth' => true | [role, ...]  ·  'guest' => true
 */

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

    // ---------- Pertemuan & keputusan akhir (fase 3) ----------
    $r->get('/meetings', 'MeetingController@redirectToRole', $ANY);
    $r->get('/participant/meetings', 'MeetingController@index', $P);
    $r->get('/department/meetings', 'MeetingController@index', $D);
    $r->get('/hr/meetings', 'MeetingController@index', $H);
    $r->get('/meetings/{id}', 'MeetingController@show', $ANY);
    $r->post('/meetings/{id}/response', 'MeetingController@respond', $ANY);
    $r->post('/hr/applications/{id}/meetings', 'ReviewController@scheduleMeeting', $H);
    $r->post('/hr/meetings/{id}/reschedule', 'MeetingController@reschedule', $H);
    $r->post('/hr/meetings/{id}/complete', 'MeetingController@complete', $H);
    $r->post('/hr/meetings/{id}/cancel', 'MeetingController@cancel', $H);
    $r->post('/hr/meetings/{id}/no-show', 'MeetingController@noShow', $H);
    $r->post('/applications/{id}/final-decision', 'ReviewController@decideFinal', $HD);
    $r->post('/hr/applications/{id}/reject-before-placement', 'ReviewController@rejectBeforePlacement', $H);

    // ---------- Kuota & penempatan (fase 4) ----------
    $r->get('/hr/quotas', 'QuotaController@index', $H);
    $r->get('/hr/quotas/{id}', 'QuotaController@show', $H);
    $r->post('/hr/quotas/{id}', 'QuotaController@save', $H);
    $r->get('/hr/placements', 'PlacementController@hrIndex', $H);
    $r->post('/hr/applications/{id}/accept', 'PlacementController@accept', $H);
    $r->get('/placements/{id}', 'PlacementController@show', $ANY);
    $r->get('/participant/placement', 'PlacementController@participant', $P);
    $r->get('/department/participants', 'PlacementController@departmentIndex', $D);
    $r->post('/participant/placements/{id}/confirm', 'PlacementController@confirm', $P);
    $r->post('/participant/placements/{id}/cancellation-request', 'PlacementController@cancellationRequest', $P);
    $r->post('/hr/placements/{id}/start', 'PlacementController@start', $H);
    $r->post('/hr/placements/{id}/cancel', 'PlacementController@cancel', $H);
    $r->post('/hr/placements/{id}/terminate', 'PlacementController@terminate', $H);
    $r->post('/hr/placements/{id}/complete', 'PlacementController@complete', $H);
    $r->post('/hr/placements/{id}/reopen', 'PlacementController@reopen', $H);
    $r->post('/hr/placements/{id}/supervisor', 'PlacementController@supervisor', $H);
    $r->post('/placements/{id}/change-requests', 'PlacementController@requestChange', $ANY);
    $r->post('/change-requests/{id}/decision', 'PlacementController@decideChange', $ANY);
    $r->post('/change-requests/{id}/cancel', 'PlacementController@cancelChange', $ANY);
    $r->post('/hr/change-requests/{id}/apply', 'PlacementController@applyChange', $H);

    // ---------- Laporan & penyelesaian (fase 5) ----------
    $r->get('/participant/reports', 'ReportController@participantIndex', $P);
    $r->get('/participant/reports/weekly', 'ReportController@currentWeek', $P);
    $r->get('/participant/final-report', 'ReportController@participantFinal', $P);
    $r->get('/department/reports', 'ReportController@departmentIndex', $D);
    $r->redirect('/department/reports/review', '/department/reports');
    $r->get('/hr/reports', 'ReportController@hrIndex', $H);
    $r->get('/reports/{id}', 'ReportController@show', $ANY);
    $r->post('/reports/{id}/draft', 'ReportController@draft', $P);
    $r->post('/reports/{id}/submit', 'ReportController@submit', $P);
    $r->post('/reports/{id}/review', 'ReportController@review', $D);
    $r->post('/reports/{id}/reopen', 'ReportController@reopen', $D);
    $r->post('/reports/{id}/comments', 'ReportController@comment', $ANY);

    // ---------- Kalender, ekspor, pengaturan (fase 6) ----------
    $r->get('/hr/calendar', 'CalendarController@index', $H);
    $r->get('/department/calendar', 'CalendarController@index', $D);
    $r->get('/calendar', 'CalendarController@index', $HD);
    $r->get('/hr/export', 'ExportController@page', $H);
    $r->get('/exports/applications.csv', 'ExportController@applications', $HD);
    $r->get('/exports/placements.csv', 'ExportController@placements', $HD);
    $r->get('/exports/reports.csv', 'ExportController@reports', $HD);
    $r->get('/exports/quotas.csv', 'ExportController@quotas', $HD);
    $r->get('/hr/settings', 'SettingsController@index', $H);
    $r->post('/hr/settings/departments', 'SettingsController@saveDepartment', $H);
    $r->post('/hr/settings/document-requirements', 'SettingsController@saveRequirement', $H);
    $r->post('/hr/accounts', 'SettingsController@createAccount', $H);
    $r->post('/hr/accounts/{id}/active', 'SettingsController@toggleAccount', $H);
    $r->post('/hr/accounts/{id}/reset-link', 'SettingsController@resetLink', $H);
    $r->get('/reset-password', 'SettingsController@showReset');
    $r->post('/reset-password', 'SettingsController@doReset');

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
