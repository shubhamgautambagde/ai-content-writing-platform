<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class PlanRepo
{
    public static function active(): array
    {
        return Db::all('SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, price_amount ASC');
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM plans ORDER BY sort_order ASC, id ASC');
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM plans WHERE id = :id LIMIT 1', [':id' => $id]);
    }

    public static function save(array $data, ?int $id = null): int
    {
        $fields = [
            'slug', 'name', 'description', 'monthly_credits', 'price_amount',
            'currency_code', 'features_json', 'is_active', 'sort_order',
        ];
        $payload = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $payload[$f] = $data[$f];
            }
        }
        if ($id === null) {
            $payload['created_at'] = now_utc();
            $payload['updated_at'] = now_utc();
            return Db::insert('plans', $payload);
        }
        $payload['updated_at'] = now_utc();
        $sets = [];
        foreach (array_keys($payload) as $f) {
            $sets[] = "`{$f}` = :{$f}";
        }
        $params = $payload;
        $params[':id'] = $id;
        Db::run('UPDATE plans SET ' . implode(',', $sets) . ' WHERE id = :id', $params);
        return $id;
    }

    public static function subscriptionFor(int $wsId): ?array
    {
        return Db::one('SELECT s.*, p.name AS plan_name, p.monthly_credits, p.price_amount, p.currency_code
                        FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                        WHERE s.workspace_id = :w ORDER BY s.id DESC LIMIT 1', [':w' => $wsId]);
    }

    public static function subscribe(int $wsId, int $planId, string $status = 'active'): void
    {
        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        Db::insert('subscriptions', [
            'workspace_id'       => $wsId,
            'plan_id'            => $planId,
            'status'             => $status,
            'current_period_start' => $now->format('Y-m-d H:i:s'),
            'current_period_end'   => $now->modify('+30 days')->format('Y-m-d H:i:s'),
            'provider'           => 'manual',
            'created_at'         => now_utc(),
            'updated_at'         => now_utc(),
        ]);
    }
}
