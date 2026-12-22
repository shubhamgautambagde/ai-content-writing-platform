<?php
declare(strict_types=1);

namespace App\Services;

class SettingService
{
    public static function get(string $scope, ?int $scopeId, string $key, mixed $default = null): mixed
    {
        $row = Db::one(
            'SELECT value, is_secret FROM settings WHERE scope = :s AND (scope_id <=> :sid) AND `key` = :k LIMIT 1',
            [':s' => $scope, ':sid' => $scopeId, ':k' => $key]
        );
        if (!$row) {
            return $default;
        }
        if ((int)$row['is_secret'] === 1) {
            return Encryption::decrypt((string)$row['value']) ?? $default;
        }
        return $row['value'];
    }

    public static function set(string $scope, ?int $scopeId, string $key, string $value): void
    {
        $exists = Db::one('SELECT id FROM settings WHERE scope = :s AND (scope_id <=> :sid) AND `key` = :k',
            [':s' => $scope, ':sid' => $scopeId, ':k' => $key]);
        if ($exists) {
            Db::run('UPDATE settings SET value = :v, updated_at = :t WHERE id = :id',
                [':v' => $value, ':t' => now_utc(), ':id' => $exists['id']]);
        } else {
            Db::insert('settings', [
                'scope' => $scope, 'scope_id' => $scopeId, 'key' => $key,
                'value' => $value, 'is_secret' => 0, 'updated_at' => now_utc(),
            ]);
        }
    }

    public static function setSecret(string $scope, ?int $scopeId, string $key, string $plainValue): void
    {
        $encrypted = Encryption::encrypt($plainValue);
        $exists = Db::one('SELECT id FROM settings WHERE scope = :s AND (scope_id <=> :sid) AND `key` = :k',
            [':s' => $scope, ':sid' => $scopeId, ':k' => $key]);
        if ($exists) {
            Db::run('UPDATE settings SET value = :v, is_secret = 1, updated_at = :t WHERE id = :id',
                [':v' => $encrypted, ':t' => now_utc(), ':id' => $exists['id']]);
        } else {
            Db::insert('settings', [
                'scope' => $scope, 'scope_id' => $scopeId, 'key' => $key,
                'value' => $encrypted, 'is_secret' => 1, 'updated_at' => now_utc(),
            ]);
        }
    }

    public static function forgetSecret(string $scope, ?int $scopeId, string $key): void
    {
        Db::run('UPDATE settings SET value = NULL, updated_at = :t WHERE scope = :s AND (scope_id <=> :sid) AND `key` = :k AND is_secret = 1',
            [':t' => now_utc(), ':s' => $scope, ':sid' => $scopeId, ':k' => $key]);
    }
}
