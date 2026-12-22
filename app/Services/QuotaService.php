<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

class QuotaService
{
    public const COSTS = [
        'outline' => 1,
        'draft'   => 2,
        'rewrite' => 1,
    ];

    public static function costFor(string $kind): int
    {
        return self::COSTS[$kind] ?? 1;
    }

    public static function balance(int $workspaceId): int
    {
        return (int)Db::value('SELECT credit_balance FROM workspaces WHERE id = :id FOR UPDATE', [':id' => $workspaceId]);
    }

    public static function canAfford(int $workspaceId, int $cost): bool
    {
        $balance = (int)Db::value('SELECT credit_balance FROM workspaces WHERE id = :id', [':id' => $workspaceId]);
        return $balance >= $cost;
    }

    /**
     * Atomic credit charge. Credits move only when the job succeeds; failed jobs charge nothing.
     * Throws RuntimeException with code quota_exceeded when balance is insufficient.
     */
    public static function charge(
        int $workspaceId,
        ?int $userId,
        int $credits,
        string $eventType,
        ?string $refType = null,
        ?int $refId = null,
        string $note = ''
    ): void {
        if ($credits <= 0) {
            return;
        }
        Db::beginTransaction();
        try {
            $row = Db::one('SELECT credit_balance FROM workspaces WHERE id = :id FOR UPDATE', [':id' => $workspaceId]);
            if (!$row) {
                throw new RuntimeException('workspace_not_found');
            }
            $balance = (int)$row['credit_balance'];
            if ($balance < $credits) {
                Db::rollBack();
                throw new RuntimeException('quota_exceeded');
            }
            Db::run('UPDATE workspaces SET credit_balance = credit_balance - :c, updated_at = :t WHERE id = :id',
                [':c' => $credits, ':t' => now_utc(), ':id' => $workspaceId]);
            Db::insert('usage_events', [
                'workspace_id' => $workspaceId,
                'user_id'      => $userId,
                'event_type'   => $eventType,
                'credits_delta' => -$credits,
                'ref_type'     => $refType,
                'ref_id'       => $refId,
                'note'         => substr($note, 0, 255),
                'created_at'   => now_utc(),
            ]);
            Db::commit();
        } catch (RuntimeException $e) {
            Db::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            Db::rollBack();
            throw new RuntimeException('charge_failed', 0, $e);
        }
    }

    public static function grant(int $workspaceId, int $credits, string $eventType, string $note = ''): void
    {
        Db::beginTransaction();
        try {
            Db::run('UPDATE workspaces SET credit_balance = credit_balance + :c, updated_at = :t WHERE id = :id',
                [':c' => $credits, ':t' => now_utc(), ':id' => $workspaceId]);
            Db::insert('usage_events', [
                'workspace_id' => $workspaceId,
                'user_id'      => null,
                'event_type'   => $eventType,
                'credits_delta' => $credits,
                'ref_type'     => null,
                'ref_id'       => null,
                'note'         => substr($note, 0, 255),
                'created_at'   => now_utc(),
            ]);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }
}
