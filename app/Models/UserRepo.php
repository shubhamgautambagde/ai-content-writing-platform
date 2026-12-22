<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class UserRepo
{
    public static function findByEmail(string $email): ?array
    {
        return Db::one('SELECT * FROM users WHERE email = :e LIMIT 1', [':e' => mb_strtolower(trim($email))]);
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM users WHERE id = :id LIMIT 1', [':id' => $id]);
    }

    public static function create(array $data): int
    {
        return Db::insert('users', [
            'email'         => mb_strtolower(trim($data['email'])),
            'password_hash' => $data['password_hash'],
            'full_name'     => $data['full_name'],
            'status'        => 'active',
            'locale'        => $data['locale'] ?? 'en',
            'timezone'      => $data['timezone'] ?? 'UTC',
            'created_at'    => now_utc(),
            'updated_at'    => now_utc(),
        ]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Db::run('UPDATE users SET password_hash = :h, updated_at = :t WHERE id = :id',
            [':h' => $hash, ':t' => now_utc(), ':id' => $id]);
    }

    public static function updateProfile(int $id, string $name, string $locale, string $timezone): void
    {
        Db::run('UPDATE users SET full_name = :n, locale = :l, timezone = :tz, updated_at = :t WHERE id = :id',
            [':n' => $name, ':l' => $locale, ':tz' => $timezone, ':t' => now_utc(), ':id' => $id]);
    }

    public static function all(): array
    {
        return Db::all('SELECT u.*, (SELECT COUNT(*) FROM workspace_members m WHERE m.user_id = u.id) AS member_count
                        FROM users u ORDER BY u.id DESC');
    }

    public static function setStatus(int $id, string $status): void
    {
        Db::run('UPDATE users SET status = :s, updated_at = :t WHERE id = :id',
            [':s' => $status, ':t' => now_utc(), ':id' => $id]);
    }

    public static function setGlobalRole(int $id, ?string $role): void
    {
        Db::run('UPDATE users SET global_role = :r, updated_at = :t WHERE id = :id',
            [':r' => $role, ':t' => now_utc(), ':id' => $id]);
    }
}
