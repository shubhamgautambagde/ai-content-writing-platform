<?php
declare(strict_types=1);

namespace App\Services;

use Throwable;

class ErrorHandler
{
    public static function register(bool $debug): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        $logDir = APP_ROOT . '/storage/logs';
        if (is_dir($logDir)) {
            ini_set('error_log', $logDir . '/php-error.log');
        }

        set_exception_handler(function (Throwable $t) use ($debug): void {
            $line = '[' . now_utc() . '] ' . $t->getMessage() . ' @ ' . $t->getFile() . ':' . $t->getLine() . PHP_EOL;
            $logDir = APP_ROOT . '/storage/logs';
            if (is_dir($logDir)) {
                file_put_contents($logDir . '/application.log', $line, FILE_APPEND | LOCK_EX);
            }
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $debug ? $line . $t->getTraceAsString() . PHP_EOL : 'Application error.' . PHP_EOL);
                exit(1);
            }
            http_response_code(500);
            if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                json_response(false, null, ['code' => 'internal_error', 'message' => 'Unexpected server error.'], 500);
            }
            require APP_ROOT . '/app/Views/partials/error_page.php';
            exit;
        });
    }
}
