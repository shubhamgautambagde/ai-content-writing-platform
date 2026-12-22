<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class BrandVoiceRepo
{
    public static function list(int $wsId): array
    {
        return Db::all('SELECT * FROM brand_voices WHERE workspace_id = :w AND deleted_at IS NULL ORDER BY is_default DESC, name ASC',
            [':w' => $wsId]);
    }

    public static function find(int $wsId, int $id): ?array
    {
        return Db::one('SELECT * FROM brand_voices WHERE id = :id AND workspace_id = :w AND deleted_at IS NULL LIMIT 1',
            [':id' => $id, ':w' => $wsId]);
    }

    public static function create(array $data): int
    {
        return Db::insert('brand_voices', [
            'workspace_id' => $data['workspace_id'],
            'created_by'    => $data['created_by'],
            'name'          => $data['name'],
            'description'   => $data['description'] ?? null,
            'tone_rules'    => $data['tone_rules'] ?? null,
            'do_say'        => $data['do_say'] ?? null,
            'dont_say'      => $data['dont_say'] ?? null,
            'banned_terms'  => !empty($data['banned_terms']) ? json_encode(array_values(array_filter(array_map('trim', explode(',', (string)$data['banned_terms']))))) : null,
            'sample_text'   => $data['sample_text'] ?? null,
            'is_default'    => $data['is_default'] ?? 0,
            'created_at'    => now_utc(),
            'updated_at'    => now_utc(),
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'description', 'tone_rules', 'do_say', 'dont_say', 'sample_text', 'is_default'];
        $sets = [];
        $params = [':id' => $id];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "`{$f}` = :{$f}";
                $params[":{$f}"] = $data[$f];
            }
        }
        if (array_key_exists('banned_terms', $data)) {
            $sets[] = 'banned_terms = :bt';
            $terms = array_values(array_filter(array_map('trim', explode(',', (string)$data['banned_terms']))));
            $params[':bt'] = $terms ? json_encode($terms) : null;
        }
        $sets[] = 'updated_at = :t';
        $params[':t'] = now_utc();
        Db::run('UPDATE brand_voices SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
    }

    public static function softDelete(int $id): void
    {
        Db::run('UPDATE brand_voices SET deleted_at = :t WHERE id = :id', [':t' => now_utc(), ':id' => $id]);
    }
}
