<?php
declare(strict_types=1);

/**
 * CLI test bootstrap. Uses tests/config.test.php (gitignored) to point at a scratch database.
 * Example: copy tests/config.test.example.php to tests/config.test.php and edit credentials.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Config;

$configFile = __DIR__ . '/config.test.php';
if (is_file($configFile)) {
    $override = require $configFile;
    foreach (($override['db'] ?? []) as $key => $value) {
        Config::set('db.' . $key, $value);
    }
}
Config::set('security.secret_key', base64_encode(random_bytes(32)));
Config::set('app.debug', false);
