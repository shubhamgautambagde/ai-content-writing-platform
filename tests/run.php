<?php
declare(strict_types=1);

/**
 * Minimal zero-dependency CLI test runner.
 * Usage: php tests/run.php
 * Exits non-zero when any assertion fails.
 */

require __DIR__ . '/bootstrap.php';

use App\Services\Db;

require __DIR__ . '/TestCase.php';

try {
    Db::pdo();
} catch (\Throwable $e) {
    fwrite(STDERR, "SKIP: database unavailable (configure tests/config.test.php): " . $e->getMessage() . PHP_EOL);
    exit(0);
}

$pass = 0;
$fail = 0;
$failures = [];

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require $file;
    $class = 'Tests\\' . basename($file, '.php');
    if (!class_exists($class)) {
        continue;
    }
    $reflection = new ReflectionClass($class);
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (strpos($method->getName(), 'test') !== 0) {
            continue;
        }
        $label = $class . '::' . $method->getName();
        try {
            $object = $reflection->newInstance();
            $method->invoke($object);
            $pass++;
            echo "PASS {$label}" . PHP_EOL;
        } catch (\Throwable $e) {
            $fail++;
            $failures[] = $label . ' — ' . $e->getMessage();
            echo "FAIL {$label} — " . $e->getMessage() . PHP_EOL;
        }
    }
}

echo PHP_EOL . "Results: {$pass} passed, {$fail} failed." . PHP_EOL;
if ($fail > 0) {
    foreach ($failures as $line) {
        echo " - {$line}" . PHP_EOL;
    }
    exit(1);
}
exit(0);
