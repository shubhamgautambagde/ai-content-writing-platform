<?php
declare(strict_types=1);

/**
 * Application bootstrap: constants, autoloader, config, error policy, helpers.
 * Loaded by public/index.php and by CLI test scripts.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_START', microtime(true));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, 4) !== 0) {
        return;
    }
    $relative = substr($class, 4);
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/app/Services/functions.php';

use App\Services\Config;
use App\Services\ErrorHandler;

Config::load(APP_ROOT . '/config/config.example.php', APP_ROOT . '/config/config.local.php');

date_default_timezone_set((string)Config::get('app.timezone', 'UTC'));

ErrorHandler::register((bool)Config::get('app.debug', false));

// Security headers applied to every response; stricter rules live in public/.htaccess.
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
