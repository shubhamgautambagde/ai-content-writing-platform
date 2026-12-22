<?php
declare(strict_types=1);

if (!function_exists('e')) {
    /** HTML-context escape. Use for every echoed dynamic value. */
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('now_utc')) {
    function now_utc(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return \App\Services\Config::get($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Services\Csrf::token();
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}

if (!function_exists('old')) {
    /** Flash-based old input for form re-rendering after validation errors. */
    function old(string $key, string $default = ''): string
    {
        $old = \App\Services\Session::get('_old', []);
        return isset($old[$key]) && is_scalar($old[$key]) ? (string)$old[$key] : $default;
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        $flashes = \App\Services\Session::get('_flash', []);
        $flashes[] = ['type' => $type, 'message' => $message];
        \App\Services\Session::set('_flash', $flashes);
    }
}

if (!function_exists('e_plain')) {
    /** Plain-text one-line normalization for template-generated content. */
    function e_plain(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }
}

if (!function_exists('str_slug')) {
    function str_slug(string $text, int $max = 160): string
    {
        $text = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $text) ?? ''));
        $text = trim($text, '-');
        return $text === '' ? 'item' : substr($text, 0, $max);
    }
}

if (!function_exists('json_response')) {
    /** Consistent JSON envelope. */
    function json_response(bool $ok, mixed $data = null, ?array $error = null, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        $body = ['ok' => $ok];
        if ($ok) {
            $body['data'] = $data;
        } else {
            $body['error'] = $error ?? ['code' => 'internal_error', 'message' => 'Unexpected error.'];
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
