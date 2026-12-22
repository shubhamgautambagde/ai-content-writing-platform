<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class UsageRepo
{
    public static function recent(int $wsId, int $limit = 20): array
    {
        return Db::all('SELECT ue.*, u.full_name AS actor_name FROM usage_events ue
                        LEFT JOIN users u ON u.id = ue.user_id
                        WHERE ue.workspace_id = :w ORDER BY ue.created_at DESC LIMIT ' . (int)$limit,
            [':w' => $wsId]);
    }

    public static function page(int $wsId, int $page = 1, int $per = 15): array
    {
        $total = (int)Db::value('SELECT COUNT(*) FROM usage_events WHERE workspace_id = :w', [':w' => $wsId]);
        $offset = max(0, ($page - 1) * $per);
        $rows = Db::all('SELECT ue.*, u.full_name AS actor_name FROM usage_events ue
                         LEFT JOIN users u ON u.id = ue.user_id
                         WHERE ue.workspace_id = :w ORDER BY ue.created_at DESC LIMIT ' . (int)$per . ' OFFSET ' . (int)$offset,
            [':w' => $wsId]);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public static function spentLast30Days(int $wsId): int
    {
        $since = date('Y-m-d H:i:s', strtotime('-30 days'));
        return (int)Db::value('SELECT COALESCE(-SUM(credits_delta),0) FROM usage_events
                               WHERE workspace_id = :w AND created_at >= :since AND credits_delta < 0',
            [':w' => $wsId, ':since' => $since]);
    }
}
