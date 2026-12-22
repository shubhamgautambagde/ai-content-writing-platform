<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class DocumentRepo
{
    public static function list(int $wsId, array $filters = [], int $page = 1, int $per = 10): array
    {
        $where = 'WHERE d.workspace_id = :w';
        $params = [':w' => $wsId];
        if (!empty($filters['status'])) {
            $where .= ' AND d.status = :st';
            $params[':st'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where .= ' AND d.title LIKE :q';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['mine'])) {
            $where .= ' AND d.created_by = :u';
            $params[':u'] = (int)$filters['user_id'];
        }
        $total = (int)Db::value("SELECT COUNT(*) FROM documents d {$where}", $params);
        $offset = max(0, ($page - 1) * $per);
        $sort = in_array($filters['sort'] ?? '', ['updated_at', 'title', 'word_count'], true) ? $filters['sort'] : 'updated_at';
        $rows = Db::all("SELECT d.*, u.full_name AS author_name, b.title AS brief_title, v.name AS voice_name
                         FROM documents d
                         LEFT JOIN users u ON u.id = d.created_by
                         LEFT JOIN briefs b ON b.id = d.brief_id
                         LEFT JOIN brand_voices v ON v.id = d.brand_voice_id
                         {$where} ORDER BY d.{$sort} DESC LIMIT {$per} OFFSET {$offset}", $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public static function find(int $wsId, int $id): ?array
    {
        return Db::one('SELECT d.*, u.full_name AS author_name, b.title AS brief_title,
                        b.audience, b.tone AS brief_tone, b.format AS brief_format, b.key_points, b.call_to_action,
                        v.name AS voice_name, v.tone_rules, v.do_say, v.dont_say
                        FROM documents d
                        LEFT JOIN users u ON u.id = d.created_by
                        LEFT JOIN briefs b ON b.id = d.brief_id
                        LEFT JOIN brand_voices v ON v.id = d.brand_voice_id
                        WHERE d.id = :id AND d.workspace_id = :w LIMIT 1', [':id' => $id, ':w' => $wsId]);
    }

    public static function create(array $data): int
    {
        return Db::insert('documents', [
            'workspace_id'    => $data['workspace_id'],
            'project_id'      => $data['project_id'] ?? null,
            'brief_id'        => $data['brief_id'] ?? null,
            'brand_voice_id'  => $data['brand_voice_id'] ?? null,
            'created_by'      => $data['created_by'],
            'updated_by'      => $data['created_by'],
            'title'           => $data['title'],
            'slug'            => $data['slug'],
            'body_md'         => $data['body_md'] ?? '',
            'status'          => 'draft',
            'word_count'      => 0,
            'created_at'      => now_utc(),
            'updated_at'      => now_utc(),
        ]);
    }

    public static function updateMeta(int $id, array $data): void
    {
        $sets = ['updated_by = :u'];
        $params = [':id' => $id, ':u' => $data['updated_by']];
        foreach (['title', 'brief_id', 'brand_voice_id', 'project_id'] as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "`{$f}` = :{$f}";
                $params[":{$f}"] = $data[$f] === '' ? null : $data[$f];
            }
        }
        $sets[] = 'updated_at = :t';
        $params[':t'] = now_utc();
        Db::run('UPDATE documents SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
    }

    public static function applyPatch(int $id, array $patch): void
    {
        $sets = [];
        $params = [':id' => $id];
        foreach ($patch as $f => $v) {
            $sets[] = "`{$f}` = :{$f}";
            $params[":{$f}"] = $v;
        }
        Db::run('UPDATE documents SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
    }

    public static function counts(int $wsId): array
    {
        $rows = Db::all('SELECT status, COUNT(*) c FROM documents WHERE workspace_id = :w GROUP BY status', [':w' => $wsId]);
        $out = [];
        foreach ($rows as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        return $out;
    }
}
