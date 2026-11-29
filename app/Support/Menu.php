<?php
declare(strict_types=1);

namespace App\Support;

use App\Repositories\ApplicationRepository;
use App\Repositories\NotificationRepository;

/** Menu sidebar per role (docs/05_SCREEN_SPECIFICATIONS §1). Angka badge dihitung dari data asli. */
final class Menu
{
    public static function for(array $user): array
    {
        $unread = NotificationRepository::unreadCount((int) $user['id']);
        return match ($user['role']) {
            'hr' => [
                ['Utama', [['dashboard', 'Dashboard', '/hr/dashboard', 'home', 0]]],
                ['Seleksi', [
                    ['lamaran', 'Lamaran', '/hr/applications', 'file', ApplicationRepository::countAwaitingReview('hr', null)],
                    ['pertemuan', 'Pertemuan', '/hr/meetings', 'calendar', self::count("SELECT COUNT(*) FROM applications WHERE status = 'document_approved'")],
                ]],
                ['Penempatan', [
                    ['penempatan', 'Penempatan', '/hr/placements', 'briefcase', self::count("SELECT COUNT(*) FROM applications WHERE status = 'final_approved'")],
                    ['kalender', 'Kalender', '/hr/calendar', 'grid', 0],
                    ['kuota', 'Kuota tahunan', '/hr/quotas', 'pie', 0],
                ]],
                ['Laporan', [
                    ['monitoring', 'Monitoring laporan', '/hr/reports', 'chart', 0],
                    ['ekspor', 'Ekspor CSV', '/hr/export', 'download', 0],
                ]],
                ['Sistem', [
                    ['pengaturan', 'Pengaturan', '/hr/settings', 'sliders', 0],
                    ['notifikasi', 'Notifikasi', '/notifications', 'bell', $unread],
                ]],
            ],
            'department' => [
                ['Utama', [['dashboard', 'Dashboard', '/department/dashboard', 'home', 0]]],
                ['Seleksi', [
                    ['kandidat', 'Kandidat', '/department/applications', 'users', ApplicationRepository::countAwaitingReview('department', (int) $user['department_id'])],
                    ['pertemuan', 'Pertemuan saya', '/department/meetings', 'calendar', 0],
                ]],
                ['Bimbingan', [
                    ['peserta', 'Peserta departemen', '/department/participants', 'briefcase', 0],
                    ['kalender', 'Kalender departemen', '/department/calendar', 'grid', 0],
                    ['laporan', 'Laporan bimbingan', '/department/reports', 'clipboard', self::count("SELECT COUNT(*) FROM report_assignments ra JOIN placements p ON p.id = ra.placement_id WHERE ra.status = 'submitted' AND p.supervisor_user_id = ?", [(int) $user['id']])],
                ]],
                ['Akun', [
                    ['notifikasi', 'Notifikasi', '/notifications', 'bell', $unread],
                    ['profil', 'Profil', '/profile', 'user', 0],
                ]],
            ],
            default => [
                ['Utama', [['dashboard', 'Dashboard', '/participant/dashboard', 'home', 0]]],
                ['Seleksi', [
                    ['lamaran', 'Lamaran saya', '/participant/applications', 'file', 0],
                    ['pertemuan', 'Jadwal pertemuan', '/participant/meetings', 'calendar', self::count("SELECT COUNT(*) FROM meetings m JOIN meeting_participants mp ON mp.meeting_id = m.id AND mp.meeting_version = m.version WHERE m.status = 'scheduled' AND mp.user_id = ? AND mp.response = 'pending'", [(int) $user['id']])],
                ]],
                ['Magang', [
                    ['magang', 'Magang saya', '/participant/placement', 'briefcase', self::count("SELECT COUNT(*) FROM placements WHERE participant_id = ? AND status = 'pending_confirmation'", [(int) $user['id']])],
                    ['laporan', 'Laporan mingguan', '/participant/reports', 'clipboard', self::count("SELECT COUNT(*) FROM report_assignments ra JOIN placements p ON p.id = ra.placement_id WHERE p.participant_id = ? AND ra.kind = 'weekly' AND ra.status = 'revision_requested'", [(int) $user['id']])],
                    ['laporan-akhir', 'Laporan akhir', '/participant/final-report', 'award', 0],
                ]],
                ['Akun', [
                    ['notifikasi', 'Notifikasi', '/notifications', 'bell', $unread],
                    ['profil', 'Profil', '/profile', 'user', 0],
                ]],
            ],
        };
    }

    /** Angka badge (0 bila query gagal agar menu tetap tampil). */
    private static function count(string $sql, array $params = []): int
    {
        try {
            return (int) \App\Support\Db::value($sql, $params);
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function roleLabel(array $user): string
    {
        return match ($user['role']) {
            'hr'         => (int) $user['can_manage_accounts'] === 1 ? 'HR Pengelola' : 'HR',
            'department' => str_starts_with((string) ($user['department_name'] ?? ''), 'Departemen') ? (string) $user['department_name'] : 'Departemen · ' . ($user['department_name'] ?? ''),
            default      => 'Peserta',
        };
    }

    public static function home(array $user): string
    {
        return Auth::homeUrl($user);
    }
}
