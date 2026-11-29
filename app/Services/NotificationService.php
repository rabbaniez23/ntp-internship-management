<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;

/**
 * Notifikasi dalam aplikasi (tanpa email/WhatsApp pada versi pertama).
 * Link dibangun dari target allowlist + role penerima, bukan URL bebas.
 */
final class NotificationService
{
    public static function send(array $recipientIds, string $eventKey, string $type, string $title, string $body, string $targetType, int $targetId): void
    {
        foreach (array_unique($recipientIds) as $uid) {
            NotificationRepository::create((int) $uid, $eventKey, $type, $title, $body, $targetType, $targetId);
        }
    }

    /** Semua HR aktif + akun departemen aktif milik departemen lamaran. */
    public static function reviewersOf(array $application): array
    {
        return array_merge(
            UserRepository::activeIds('hr'),
            UserRepository::activeIds('department', (int) $application['department_id'])
        );
    }

    /** URL target notifikasi sesuai role penerima (allowlist). */
    public static function targetUrl(array $notification, string $role): string
    {
        $id = (int) $notification['target_id'];
        return match ($notification['target_type']) {
            'application' => $role === 'participant' ? "/participant/applications/{$id}" : "/applications/{$id}",
            'meeting'     => "/meetings/{$id}",
            'placement'   => $role === 'participant' ? '/participant/placement' : "/placements/{$id}",
            'report'      => "/reports/{$id}",
            'change'      => $role === 'participant' ? '/participant/placement' : "/placements/{$id}",
            default       => '/notifications',
        };
    }

    /** Ikon & warna untuk tampilan notifikasi berdasarkan tipe. */
    public static function look(string $type): array
    {
        return match ($type) {
            'application_submitted'   => ['send', ''],
            'review_approved', 'document_approved' => ['checkCircle', 'green'],
            'review_revision'         => ['edit', 'gold'],
            'application_rejected'    => ['xCircle', 'red'],
            'application_withdrawn'   => ['xCircle', 'red'],
            'review_needed'           => ['file', 'gold'],
            'meeting_scheduled', 'meeting_rescheduled' => ['calendar', ''],
            'meeting_reschedule'      => ['refresh', 'gold'],
            'meeting_completed'       => ['checkCircle', 'green'],
            'meeting_cancelled'       => ['xCircle', 'red'],
            'placement_accepted', 'placement_confirmed', 'placement_started' => ['briefcase', 'green'],
            'placement_cancel_request', 'placement_cancelled' => ['xCircle', 'red'],
            'report_submitted'        => ['clipboard', 'gold'],
            'report_approved'         => ['checkCircle', 'green'],
            'report_revision'         => ['edit', 'gold'],
            'change_request'          => ['calendar', 'gold'],
            'placement_completed'     => ['award', 'green'],
            default                   => ['bell', ''],
        };
    }
}
