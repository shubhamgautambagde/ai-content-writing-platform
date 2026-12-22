<?php
declare(strict_types=1);

namespace App\Services;

class Http
{
    public static function method(): string
    {
        $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($m === 'POST' && isset($_POST['_method']) && in_array(strtoupper((string)$_POST['_method']), ['PUT', 'PATCH', 'DELETE'], true)) {
            return strtoupper((string)$_POST['_method']);
        }
        return $m;
    }

    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = '/' . trim((string)$uri, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? (string)$_SERVER[$key] : null;
    }

    public static function ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function userAgent(): string
    {
        return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    /** Merges POST fields and JSON body for endpoints that accept either. */
    public static function input(): array
    {
        $data = $_POST;
        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $data = array_merge($data, $json);
            }
        }
        return $data;
    }

    public static function wantsJson(): bool
    {
        $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
        $xhr = (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        return str_contains($accept, 'application/json') || $xhr === 'XMLHttpRequest'
            || str_starts_with(self::path(), '/api/');
    }

    public static function abort(int $code, string $message = ''): void
    {
        http_response_code($code);
        if (self::wantsJson()) {
            $map = [403 => 'forbidden', 404 => 'not_found', 422 => 'validation_failed', 401 => 'unauthenticated', 429 => 'too_many_requests'];
            json_response(false, null, ['code' => $map[$code] ?? 'internal_error', 'message' => $message ?: 'Request rejected.'], $code);
        }
        $GLOBALS['_http_status'] = $code;
        require APP_ROOT . '/app/Views/partials/error_page.php';
        exit;
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
