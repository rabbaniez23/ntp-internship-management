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
            default              => [],
        };
        if (!in_array($app['status'], ['rejected', 'withdrawn', 'accepted'], true)) {
            $upcoming[] = ['todo', 'Keputusan akhir HR & departemen', ''];
            $upcoming[] = ['todo', 'Penempatan & konfirmasi periode', ''];
            $upcoming[] = ['todo', 'Mulai magang · ' . fmt_date($app['proposed_start_date']), ''];
        }
        foreach ($upcoming as [$state, $title, $ico]) {
            $items[] = ['state' => $state, 'title' => $title, 'date' => null, 'note' => null, 'icon' => $ico];
        }
        return $items;
    }
}
