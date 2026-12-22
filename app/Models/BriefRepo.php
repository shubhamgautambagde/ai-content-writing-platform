<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class BriefRepo
{
    public static function list(int $wsId, string $q = '', int $page = 1, int $per = 10): array
    {
        $where = 'WHERE b.workspace_id = :w AND b.deleted_at IS NULL';
        $params = [':w' => $wsId];
        if ($q !== '') {
            $where .= ' AND b.title LIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        $total = (int)Db::value("SELECT COUNT(*) FROM briefs b {$where}", $params);
        $offset = max(0, ($page - 1) * $per);
        $rows = Db::all("SELECT b.*, u.full_name AS author_name FROM briefs b
                         LEFT JOIN users u ON u.id = b.created_by {$where}
                         ORDER BY b.updated_at DESC LIMIT {$per} OFFSET {$offset}", $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public static function find(int $wsId, int $id): ?array
    {
        return Db::one('SELECT b.*, u.full_name AS author_name FROM briefs b
                        LEFT JOIN users u ON u.id = b.created_by
                        WHERE b.id = :id AND b.workspace_id = :w AND b.deleted_at IS NULL LIMIT 1',
            [':id' => $id, ':w' => $wsId]);
    }

    public static function create(array $data): int
    {
        return Db::insert('briefs', [
            'workspace_id'    => $data['workspace_id'],
            'project_id'      => $data['project_id'] ?? null,
            'created_by'      => $data['created_by'],
            'updated_by'      => $data['created_by'],
            'title'           => $data['title'],
            'audience'        => $data['audience'] ?? '',
            'tone'            => $data['tone'] ?? '',
            'format'          => $data['format'] ?? '',
            'target_keywords' => isset($data['target_keywords']) && $data['target_keywords'] !== ''
                ? json_encode(array_values(array_filter(array_map('trim', explode(',', (string)$data['target_keywords'])))))
                : null,
            'key_points'      => $data['key_points'] ?? null,
            'sources_text'    => $data['sources_text'] ?? null,
            'call_to_action'  => $data['call_to_action'] ?? null,
            'target_word_count' => $data['target_word_count'] ?: null,
            'status'          => $data['status'] ?? 'draft',
            'created_at'      => now_utc(),
            'updated_at'      => now_utc(),
        ]);
    }

    public static function update(int $id, int $userId, array $data): void
    {
        $allowed = ['project_id', 'title', 'audience', 'tone', 'format', 'key_points', 'sources_text',
            'call_to_action', 'target_word_count', 'status'];
        $sets = ['updated_by = :u'];
        $params = [':id' => $id, ':u' => $userId];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "`{$f}` = :{$f}";
                $params[":{$f}"] = $data[$f] === '' ? null : $data[$f];
            }
        }
        if (array_key_exists('target_keywords', $data)) {
            $sets[] = 'target_keywords = :kw';
            $keywords = array_values(array_filter(array_map('trim', explode(',', (string)$data['target_keywords']))));
            $params[':kw'] = $keywords ? json_encode($keywords) : null;
        }
        $sets[] = 'updated_at = :t';
        $params[':t'] = now_utc();
        Db::run('UPDATE briefs SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
    }

    public static function softDelete(int $id): void
    {
        Db::run('UPDATE briefs SET deleted_at = :t, status = \'archived\' WHERE id = :id',
            [':t' => now_utc(), ':id' => $id]);
    }
}
