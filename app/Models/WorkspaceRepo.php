<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class WorkspaceRepo
{
    public static function find(int $id): ?array
    {
        return Db::one('SELECT w.*, p.name AS plan_name, p.monthly_credits FROM workspaces w
                        LEFT JOIN plans p ON p.id = w.plan_id WHERE w.id = :id LIMIT 1', [':id' => $id]);
    }

    public static function all(): array
    {
        return Db::all('SELECT w.*, u.full_name AS owner_name, p.name AS plan_name FROM workspaces w
                        LEFT JOIN users u ON u.id = w.owner_id
                        LEFT JOIN plans p ON p.id = w.plan_id ORDER BY w.id DESC');
    }

    public static function create(string $name, int $ownerId, string $slug): int
    {
        return Db::insert('workspaces', [
            'name'           => $name,
            'slug'           => $slug,
            'owner_id'       => $ownerId,
            'status'         => 'active',
            'credit_balance' => 0,
            'created_at'     => now_utc(),
            'updated_at'     => now_utc(),
        ]);
    }

    public static function members(int $workspaceId): array
    {
        return Db::all('SELECT m.id, m.user_id, u.full_name, u.email, r.name AS role_name, r.label AS role_label, m.created_at
                        FROM workspace_members m
                        JOIN users u ON u.id = m.user_id
                        JOIN roles r ON r.id = m.role_id
                        WHERE m.workspace_id = :w ORDER BY m.id ASC', [':w' => $workspaceId]);
    }

    public static function addMember(int $workspaceId, int $userId, int $roleId): void
    {
        $exists = Db::one('SELECT id FROM workspace_members WHERE workspace_id = :w AND user_id = :u',
            [':w' => $workspaceId, ':u' => $userId]);
        if ($exists) {
            Db::run('UPDATE workspace_members SET role_id = :r WHERE id = :id',
                [':r' => $roleId, ':id' => $exists['id']]);
            return;
        }
        Db::insert('workspace_members', [
            'workspace_id' => $workspaceId, 'user_id' => $userId, 'role_id' => $roleId, 'created_at' => now_utc(),
        ]);
    }

    public static function removeMember(int $workspaceId, int $userId): void
    {
        Db::run('DELETE FROM workspace_members WHERE workspace_id = :w AND user_id = :u
                 AND user_id <> (SELECT owner_id FROM workspaces WHERE id = :w2)',
            [':w' => $workspaceId, ':w2' => $workspaceId, ':u' => $userId]);
    }

    public static function roleId(string $name): ?int
    {
        $row = Db::one('SELECT id FROM roles WHERE name = :n LIMIT 1', [':n' => $name]);
        return $row ? (int)$row['id'] : null;
    }

    public static function setPlan(int $workspaceId, ?int $planId): void
    {
        Db::run('UPDATE workspaces SET plan_id = :p, updated_at = :t WHERE id = :id',
            [':p' => $planId, ':t' => now_utc(), ':id' => $workspaceId]);
    }

    public static function adjustBalance(int $workspaceId, int $delta, string $reason): void
    {
        Db::beginTransaction();
        try {
            Db::run('UPDATE workspaces SET credit_balance = GREATEST(0, credit_balance + :d), updated_at = :t WHERE id = :id',
                [':d' => $delta, ':t' => now_utc(), ':id' => $workspaceId]);
            Db::insert('usage_events', [
                'workspace_id' => $workspaceId, 'user_id' => null,
                'event_type' => 'manual_adjust', 'credits_delta' => $delta,
                'note' => substr($reason, 0, 255), 'created_at' => now_utc(),
            ]);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }
}
