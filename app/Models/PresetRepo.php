<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class PresetRepo
{
    /** System presets (workspace_id NULL) plus the workspace's own presets. */
    public static function list(int $wsId): array
    {
        return Db::all('SELECT * FROM prompt_presets
                        WHERE workspace_id IS NULL OR workspace_id = :w
                        ORDER BY workspace_id IS NULL DESC, category ASC, name ASC',
            [':w' => $wsId]);
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM prompt_presets WHERE id = :id LIMIT 1', [':id' => $id]);
    }

    public static function create(array $data): int
    {
        return Db::insert('prompt_presets', [
            'workspace_id'    => $data['workspace_id'],
            'created_by'      => $data['created_by'],
            'name'            => $data['name'],
            'description'     => $data['description'] ?? null,
            'category'        => $data['category'] ?? 'outline',
            'prompt_template' => $data['prompt_template'],
            'output_format'   => 'markdown',
            'is_active'       => 1,
            'created_at'      => now_utc(),
            'updated_at'      => now_utc(),
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $sets = [];
        $params = [':id' => $id];
        foreach (['name', 'description', 'category', 'prompt_template'] as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "`{$f}` = :{$f}";
                $params[":{$f}"] = $data[$f];
            }
        }
        $sets[] = 'updated_at = :t';
        $params[':t'] = now_utc();
        Db::run('UPDATE prompt_presets SET ' . implode(',', $sets) . ' WHERE id = :id AND workspace_id IS NOT NULL', $params);
    }

    public static function delete(int $id): void
    {
        Db::run('DELETE FROM prompt_presets WHERE id = :id AND workspace_id IS NOT NULL', [':id' => $id]);
    }
}
