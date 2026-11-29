<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;
use App\Support\Log;

final class AuditRepository
{
    public static function record(?int $actorId, string $event, string $entityType, int $entityId, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        Db::insert(
            'INSERT INTO audit_logs (actor_user_id, event_type, entity_type, entity_id, before_data, after_data, reason, request_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actorId,
                $event,
                $entityType,
                $entityId,
                $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
                $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
                $reason,
                Log::requestId(),
                Clock::nowDb(),
            ]
        );
    }

    /** Riwayat entitas untuk timeline (terlama dulu). */
    public static function forEntity(string $entityType, int $entityId): array
    {
        return Db::all(
            'SELECT a.*, u.name AS actor_name, u.role AS actor_role FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id
             WHERE a.entity_type = ? AND a.entity_id = ? ORDER BY a.created_at, a.id',
            [$entityType, $entityId]
        );
    }
}
