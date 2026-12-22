<?php
/**
 * Development-only built-in server router (not used under Apache/Nginx).
 * Serves existing static assets; everything else goes through the front controller.
 * Run: php -S 127.0.0.1:8099 -t public public/dev-server.php
 */
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/index.php';
