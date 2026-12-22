<?php
declare(strict_types=1);

namespace App\Services;

class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || PHP_SAPI === 'cli') {
            self::$started = true;
            return;
        }
        $secure = Http::isHttps();
        session_name((string)Config::get('security.session_name', 'CWSESSID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::$started = true;

        // Absolute and idle expiry.
        $absolute = (int)Config::get('security.session_absolute_hr', 14) * 3600;
        $idle = (int)Config::get('security.session_idle_min', 720) * 60;
        $now = time();
        $created = (int)($_SESSION['_created_at'] ?? 0);
        $last = (int)($_SESSION['_last_at'] ?? 0);
        if (($created && ($now - $created) > $absolute) || ($last && ($now - $last) > $idle)) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last_at'] = $now;
        if (!isset($_SESSION['_created_at'])) {
            $_SESSION['_created_at'] = $now;
        }
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['_created_at'] = time();
        $_SESSION['_last_at'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'] ?: '/',
                'domain' => $p['domain'] ?? '', 'secure' => $p['secure'] ?? false,
                'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        self::$started = false;
    }

    public static function flashPush(string $type, string $message): void
    {
        $flashes = self::get('_flash', []);
        $flashes[] = ['type' => $type, 'message' => $message];
        self::set('_flash', $flashes);
    }

    public static function flash(string $type, string $message): void
    {
        self::flashPush($type, $message);
    }

    public static function pullFlashes(): array
    {
        $flashes = self::get('_flash', []);
        self::forget('_flash');
        return $flashes;
    }

    public static function putOld(array $input): void
    {
        // Drop passwords/tokens from repopulated input.
        $forbidden = ['password', 'password_confirm', 'csrf_token', 'api_key'];
        $clean = [];
        foreach ($input as $k => $v) {
            if (!in_array($k, $forbidden, true) && is_scalar($v)) {
                $clean[$k] = $v;
            }
        }
        self::set('_old', $clean);
    }

    public static function clearOld(): void
    {
        self::forget('_old');
    }
}
