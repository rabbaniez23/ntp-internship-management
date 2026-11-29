<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditRepository;

/** Jejak audit operasi sensitif. Tidak pernah menyimpan password, token, atau isi file. */
final class AuditService
{
    public static function record(?int $actorId, string $event, string $entityType, int $entityId, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        AuditRepository::record($actorId, $event, $entityType, $entityId, $before, $after, $reason);
    }
}
