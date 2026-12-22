<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class NotificationRepo
{
    public static function create(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): int
    {
        return Db::insert('notifications', [
            'user_id' => $userId, 'type' => $type, 'title' => $title,
            'body' => $body, 'link' => $link, 'created_at' => now_utc(),
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Db::value('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL', [':u' => $userId]);
    }

    public static function allFor(int $userId, int $limit = 30): array
    {
        return Db::all('SELECT * FROM notifications WHERE user_id = :u ORDER BY created_at DESC LIMIT ' . (int)$limit,
            [':u' => $userId]);
    }

    public static function markRead(int $id, int $userId): void
    {
        Db::run('UPDATE notifications SET read_at = :t WHERE id = :id AND user_id = :u AND read_at IS NULL',
            [':t' => now_utc(), ':id' => $id, ':u' => $userId]);
    }
}
