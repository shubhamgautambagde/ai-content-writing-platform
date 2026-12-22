<?php
declare(strict_types=1);

namespace App\Services;

class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf', $token);
        }
        return $token;
    }

    public static function check(): bool
    {
        $sent = Http::header('X-CSRF-Token') ?? ($_POST['csrf_token'] ?? '');
        $expected = Session::get('_csrf', '');
        if (!is_string($sent) || !is_string($expected) || $expected === '' || $sent === '') {
            return false;
        }
        return hash_equals($expected, $sent);
    }

    /** Apply to all unsafe HTTP methods. */
    public static function verifyOrAbort(): void
    {
        if (in_array(Http::method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        // Safe same-origin check in addition to the token.
        $origin = (string)(Http::header('Origin') ?? '');
        if ($origin !== '') {
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            $originHost = parse_url($origin, PHP_URL_HOST);
            if ($originHost !== null && $originHost !== $host) {
                Http::abort(403, 'Cross-origin request rejected.');
            }
        }
        if (!self::check()) {
            Audit::log('security.csrf_rejected', 'request', null, ['ip' => Http::ip()]);
            Http::abort(403, 'Invalid or expired form token. Please reload and retry.');
        }
    }
}
