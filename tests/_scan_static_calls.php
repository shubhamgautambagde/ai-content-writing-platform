<?php
declare(strict_types=1);

/** Static sanity scan: verify every Alias::method(...) call resolves to a real public method. */

$root = dirname(__DIR__);
$missing = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app')) as $file) {
    if (!str_ends_with($file->getFilename(), '.php')) continue;
    $code = file_get_contents($file->getPathname());
    if (!preg_match_all('/^use\s+(App\\\\[^;]+?)(?:\s+as\s+(\w+))?;\s*$/m', $code, $uses, PREG_SET_ORDER)) {
        continue;
    }
    $aliases = [];
    foreach ($uses as $use) {
        $fqcn = trim($use[1]);
        $alias = ($use[2] ?? null) ?: (substr($fqcn, (int)strrpos($fqcn, '\\') + 1));
        $aliases[$alias] = $fqcn;
    }
    $tokens = token_get_all($code);
    foreach ($tokens as $i => $token) {
        if (!is_array($token) || $token[0] !== T_DOUBLE_COLON) continue;
        $prev = $tokens[$i - 1] ?? null;
        $next = $tokens[$i + 1] ?? null;
        if (!is_array($prev) || $prev[0] !== T_STRING || !is_array($next) || $next[0] !== T_STRING) continue;
        $alias = $prev[1];
        $method = $next[1];
        if (!isset($aliases[$alias])) continue;
        $fqcn = $aliases[$alias];
        $path = $root . '/app/' . str_replace('\\', '/', substr($fqcn, 4)) . '.php';
        if (!is_file($path)) {
            $missing[] = $file->getFilename() . ": class file missing {$fqcn}";
            continue;
        }
        require_once $path;
        if (!class_exists($fqcn) && !interface_exists($fqcn)) {
            $missing[] = $file->getFilename() . ": cannot load {$fqcn}";
            continue;
        }
        try {
            $ref = new ReflectionClass($fqcn);
            if (!$ref->hasMethod($method) && !$ref->hasConstant($method)) {
                $missing[] = $file->getFilename() . ": {$fqcn}::{$method}() does not exist";
            }
        } catch (ReflectionException $e) {
            $missing[] = $file->getFilename() . ": {$e->getMessage()}";
        }
    }
}

foreach (array_unique($missing) as $line) echo $line . PHP_EOL;
echo $missing ? ("SCAN FAILED: " . count(array_unique($missing)) . " issue(s)" . PHP_EOL) : "static-call scan clean" . PHP_EOL;
