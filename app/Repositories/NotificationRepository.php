<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

final class NotificationRepository
{
    /** Idempoten per (penerima, event_key): event yang sama tidak menggandakan notifikasi. */
    public static function create(int $recipientId, string $eventKey, string $type, string $title, string $body, string $targetType, int $targetId): void
    {
        Db::exec(
            'INSERT INTO notifications (recipient_user_id, event_key, type, title, body, target_type, target_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$recipientId, $eventKey, $type, $title, $body, $targetType, $targetId, Clock::nowDb()]
        );
    }

    public static function latest(int $userId, int $limit = 20, int $offset = 0): array
    {
        return Db::all(
            "SELECT * FROM notifications WHERE recipient_user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}",
            [$userId]
        );
    }

    public static function countAll(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM notifications WHERE recipient_user_id = ?', [$userId]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM notifications WHERE recipient_user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        return Db::one('SELECT * FROM notifications WHERE id = ? AND recipient_user_id = ?', [$id, $userId]);
    }

    public static function markRead(int $id, int $userId): void
    {
        Db::exec('UPDATE notifications SET read_at = ? WHERE id = ? AND recipient_user_id = ? AND read_at IS NULL', [Clock::nowDb(), $id, $userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Db::exec('UPDATE notifications SET read_at = ? WHERE recipient_user_id = ? AND read_at IS NULL', [Clock::nowDb(), $userId]);
    }
}
