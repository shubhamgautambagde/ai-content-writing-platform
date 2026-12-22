<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class ProjectRepo
{
    public static function list(int $wsId, string $q = '', int $page = 1, int $per = 10): array
    {
        $where = 'WHERE p.workspace_id = :w';
        $params = [':w' => $wsId];
        if ($q !== '') {
            $where .= ' AND (p.title LIKE :q OR p.summary LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        $total = (int)Db::value("SELECT COUNT(*) FROM content_projects p {$where}", $params);
        $offset = max(0, ($page - 1) * $per);
        $rows = Db::all("SELECT p.*, u.full_name AS owner_name FROM content_projects p
                         LEFT JOIN users u ON u.id = p.owner_id {$where}
                         ORDER BY p.updated_at DESC LIMIT {$per} OFFSET {$offset}", $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public static function find(int $wsId, int $id): ?array
    {
        return Db::one('SELECT p.*, u.full_name AS owner_name FROM content_projects p
                        LEFT JOIN users u ON u.id = p.owner_id
                        WHERE p.id = :id AND p.workspace_id = :w LIMIT 1', [':id' => $id, ':w' => $wsId]);
    }

    public static function create(array $data): int
    {
        return Db::insert('content_projects', [
            'workspace_id' => $data['workspace_id'],
            'owner_id'      => $data['owner_id'],
            'title'         => $data['title'],
            'slug'          => $data['slug'],
            'audience'      => $data['audience'] ?? null,
            'tone'          => $data['tone'] ?? null,
            'format'        => $data['format'] ?? null,
            'status'        => $data['status'] ?? 'briefing',
            'summary'       => $data['summary'] ?? null,
            'created_at'    => now_utc(),
            'updated_at'    => now_utc(),
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $allowed = ['title', 'audience', 'tone', 'format', 'summary', 'status'];
        $sets = [];
        $params = [':id' => $id];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "`{$f}` = :{$f}";
                $params[":{$f}"] = $data[$f];
            }
        }
        if (!$sets) {
            return;
        }
        $sets[] = 'updated_at = :t';
        $params[':t'] = now_utc();
        Db::run('UPDATE content_projects SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
    }

    public static function archive(int $id): void
    {
        Db::run("UPDATE content_projects SET status = 'archived', updated_at = :t WHERE id = :id",
            [':t' => now_utc(), ':id' => $id]);
    }

    public static function counts(int $wsId): array
    {
        $rows = Db::all('SELECT status, COUNT(*) c FROM content_projects WHERE workspace_id = :w GROUP BY status',
            [':w' => $wsId]);
        $out = [];
        foreach ($rows as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        return $out;
    }
}
