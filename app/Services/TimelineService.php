<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditRepository;

/**
 * Timeline lamaran dari audit log (alasan publik saja; catatan internal tidak pernah ada di audit).
 * Item: ['state' => done|warn|fail|now|todo, 'title', 'date' (UTC|null), 'note' (teks|null), 'icon']
 */
final class TimelineService
{
    public static function forApplication(array $app): array
    {
        $items = [];
        foreach (AuditRepository::forEntity('application', (int) $app['id']) as $e) {
            $after = json_decode((string) $e['after_data'], true) ?: [];
            switch ($e['event_type']) {
                case 'application.draft_created':
                    $items[] = ['state' => 'done', 'title' => 'Draf lamaran dibuat', 'date' => $e['created_at'], 'note' => null, 'icon' => 'check'];
                    break;
                case 'application.submitted':
                    $v = (int) ($after['submission_version'] ?? 1);
                    $items[] = ['state' => 'done', 'title' => $v === 1 ? 'Berkas dikirim (versi 1)' : "Berkas revisi dikirim (versi {$v})", 'date' => $e['created_at'], 'note' => null, 'icon' => 'check'];
                    break;
                case 'application.document_decision':
                    $who = ($after['reviewer_role'] ?? '') === 'hr' ? 'HR' : 'Departemen';
                    $v = (int) ($after['phase_version'] ?? 1);
                    [$state, $title, $ico] = match ($after['decision'] ?? '') {
                        'approved'           => ['done', "{$who} menyetujui berkas (versi {$v})", 'check'],
                        'revision_requested' => ['warn', "{$who} meminta revisi berkas (versi {$v})", 'alert'],
                        'rejected'           => ['fail', "{$who} menolak lamaran", 'x'],
                        default              => ['done', "Keputusan {$who}", 'check'],
                    };
                    $items[] = ['state' => $state, 'title' => $title, 'date' => $e['created_at'], 'note' => $e['reason'], 'icon' => $ico];
                    break;
                case 'meeting.scheduled':
                    $items[] = ['state' => 'done', 'title' => 'Pertemuan dijadwalkan · ' . fmt_dt($after['starts_at'] ?? null, true), 'date' => $e['created_at'], 'note' => null, 'icon' => 'calendar'];
                    break;
                case 'meeting.rescheduled':
                    $items[] = ['state' => 'warn', 'title' => 'Jadwal pertemuan diubah · ' . fmt_dt($after['starts_at'] ?? null, true), 'date' => $e['created_at'], 'note' => $e['reason'], 'icon' => 'refresh'];
                    break;
                case 'meeting.completed':
                    $items[] = ['state' => 'done', 'title' => 'Pertemuan selesai', 'date' => $e['created_at'], 'note' => null, 'icon' => 'check'];
                    break;
                case 'meeting.cancelled':
                case 'meeting.no_show':
                    $items[] = ['state' => 'warn', 'title' => $e['event_type'] === 'meeting.no_show' ? 'Pertemuan dicatat tidak hadir' : 'Pertemuan dibatalkan', 'date' => $e['created_at'], 'note' => $e['reason'], 'icon' => 'alert'];
                    break;
                case 'application.final_decision':
                    $who = ($after['reviewer_role'] ?? '') === 'hr' ? 'HR' : 'Departemen';
                    $ok = ($after['decision'] ?? '') === 'approved';
                    $items[] = ['state' => $ok ? 'done' : 'fail', 'title' => $who . ($ok ? ' menyetujui hasil seleksi' : ' menolak pada keputusan akhir'), 'date' => $e['created_at'], 'note' => $ok ? null : $e['reason'], 'icon' => $ok ? 'check' : 'x'];
                    break;
                case 'application.rejected_by_hr':
                    $items[] = ['state' => 'fail', 'title' => 'HR menghentikan proses seleksi', 'date' => $e['created_at'], 'note' => $e['reason'], 'icon' => 'x'];
                    break;
                case 'placement.accepted':
                    $items[] = ['state' => 'done', 'title' => 'Penempatan disahkan HR', 'date' => $e['created_at'], 'note' => null, 'icon' => 'briefcase'];
                    break;
                case 'placement.confirmed':
                    $items[] = ['state' => 'done', 'title' => 'Peserta mengonfirmasi periode magang', 'date' => $e['created_at'], 'note' => null, 'icon' => 'check'];
                    break;
                case 'placement.started':
                    $items[] = ['state' => 'done', 'title' => 'Magang dimulai', 'date' => $e['created_at'], 'note' => null, 'icon' => 'play'];
                    break;
                case 'placement.completed':
                    $items[] = ['state' => 'done', 'title' => 'Magang selesai', 'date' => $e['created_at'], 'note' => null, 'icon' => 'award'];
                    break;
                case 'placement.cancelled':
                case 'placement.terminated':
                    $items[] = ['state' => 'fail', 'title' => $e['event_type'] === 'placement.cancelled' ? 'Penempatan dibatalkan' : 'Magang dihentikan', 'date' => $e['created_at'], 'note' => $e['reason'], 'icon' => 'x'];
                    break;
                case 'application.withdrawn':
                    $items[] = ['state' => 'fail', 'title' => 'Lamaran dibatalkan peserta', 'date' => $e['created_at'], 'note' => null, 'icon' => 'x'];
                    break;
            }
        }

        // Langkah berikutnya (belum terjadi) sesuai status.
        $upcoming = match ($app['status']) {
            'draft'              => [['now', 'Lengkapi berkas lalu kirim lamaran', 'edit']],
            'submitted', 'under_review' => [['now', 'Pemeriksaan berkas oleh HR & departemen', 'hourglass']],
            'revision_requested' => [['now', 'Menunggu berkas revisi dari peserta', 'edit']],
            'document_approved'  => [['now', 'Pertemuan dengan HR & departemen', 'calendar']],
            'meeting_scheduled'  => [['now', 'Ikuti pertemuan sesuai jadwal', 'calendar']],
            'awaiting_final_decision' => [['now', 'Keputusan akhir HR & departemen', 'hourglass']],
            'final_approved'     => [['now', 'Penempatan oleh HR sesuai kuota', 'hourglass']],
            default              => [],
        };
        $order = ['draft', 'submitted', 'under_review', 'revision_requested', 'document_approved', 'meeting_scheduled', 'awaiting_final_decision', 'final_approved'];
        $pos = array_search($app['status'], $order, true);
        if ($pos !== false) {
            if ($pos < 6) {
                $upcoming[] = ['todo', 'Keputusan akhir HR & departemen', ''];
            }
            if ($pos < 7) {
                $upcoming[] = ['todo', 'Penempatan & konfirmasi periode', ''];
            }
            $upcoming[] = ['todo', 'Mulai magang · ' . fmt_date($app['proposed_start_date']), ''];
        }
        foreach ($upcoming as [$state, $title, $ico]) {
            $items[] = ['state' => $state, 'title' => $title, 'date' => null, 'note' => null, 'icon' => $ico];
        }
        return $items;
    }
}
