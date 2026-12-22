<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class JobRepo
{
    public static function list(int $wsId, string $status = '', int $page = 1, int $per = 10): array
    {
        $where = 'WHERE j.workspace_id = :w';
        $params = [':w' => $wsId];
        if ($status !== '') {
            $where .= ' AND j.status = :st';
            $params[':st'] = $status;
        }
        $total = (int)Db::value("SELECT COUNT(*) FROM generation_jobs j {$where}", $params);
        $offset = max(0, ($page - 1) * $per);
        $rows = Db::all("SELECT j.*, u.full_name AS actor_name FROM generation_jobs j
                         LEFT JOIN users u ON u.id = j.triggered_by {$where}
                         ORDER BY j.created_at DESC LIMIT {$per} OFFSET {$offset}", $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public static function find(int $wsId, int $id): ?array
    {
        return Db::one('SELECT * FROM generation_jobs WHERE id = :id AND workspace_id = :w LIMIT 1',
            [':id' => $id, ':w' => $wsId]);
    }

    public static function recent(int $wsId, int $limit = 6): array
    {
        return Db::all('SELECT * FROM generation_jobs WHERE workspace_id = :w ORDER BY created_at DESC LIMIT ' . (int)$limit,
            [':w' => $wsId]);
    }

    public static function failedForAdmin(): array
    {
        return Db::all("SELECT j.*, w.name AS workspace_name, u.full_name AS actor_name FROM generation_jobs j
                        JOIN workspaces w ON w.id = j.workspace_id
                        LEFT JOIN users u ON u.id = j.triggered_by
                        WHERE j.status = 'failed' ORDER BY j.updated_at DESC LIMIT 50");
    }

    public static function statusCounts(): array
    {
        $rows = Db::all('SELECT status, COUNT(*) c FROM generation_jobs GROUP BY status');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        return $out;
    }
}
