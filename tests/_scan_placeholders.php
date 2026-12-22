<?php
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../app')) as $f) {
    if (!str_ends_with($f->getFilename(), '.php')) continue;
    $code = file_get_contents($f->getPathname());
    if (!preg_match_all('/Db::(run|one|all|value)\(\s*([\'"])(.*?)\2/s', $code, $sets, PREG_SET_ORDER)) {
        continue;
    }
    foreach ($sets as $set) {
        if (preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $set[3], $names)) {
            $dupes = array_filter(array_count_values($names[0]), fn($c) => $c > 1);
            if ($dupes) {
                echo $f->getPathname() . ' => ' . trim(preg_replace('/\s+/', ' ', $set[3])) . PHP_EOL;
            }
        }
    }
}
echo "scan complete" . PHP_EOL;
