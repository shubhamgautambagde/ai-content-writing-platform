<?php
declare(strict_types=1);

namespace App\Services;

class Audit
{
    private const SECRET_KEYS = ['password', 'api_key', 'token', 'secret', 'password_hash'];

    public static function log(string $action, string $objectType, ?int $objectId, array $detail = []): void
    {
        $detail = self::sanitize($detail);
        try {
            Db::insert('audit_logs', [
                'workspace_id' => Auth::workspaceId(),
                'user_id'      => Auth::id(),
                'action'       => substr($action, 0, 80),
                'object_type'  => substr($objectType, 0, 60),
                'object_id'    => $objectId,
                'detail_json'  => json_encode($detail, JSON_UNESCAPED_UNICODE),
                'ip_address'   => Http::ip(),
                'created_at'   => now_utc(),
            ]);
        } catch (\Throwable $e) {
            // Auditing must never break a request; errors are logged to file.
            $logDir = APP_ROOT . '/storage/logs';
            if (is_dir($logDir)) {
                file_put_contents($logDir . '/application.log', 'audit failure: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        }
    }

    private static function sanitize(array $detail): array
    {
        foreach ($detail as $k => $v) {
            foreach (self::SECRET_KEYS as $secret) {
                if (stripos((string)$k, $secret) !== false) {
                    $detail[$k] = '[redacted]';
                }
            }
            if (is_array($v)) {
                $detail[$k] = self::sanitize($v);
            }
        }
        return $detail;
    }
}
