<?php
declare(strict_types=1);

/**
 * Forward migration runner (CLI). Applies database/migrations/*.sql in filename order,
 * recording each file in the `migrations` table. Idempotent: already applied files are skipped.
 *
 * Usage: php scripts/migrate.php
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Db;

$pdo = Db::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(190) NOT NULL UNIQUE,
  applied_at DATETIME NOT NULL)');

$files = glob(dirname(__DIR__) . '/database/migrations/*.sql');
sort($files);
$applied = 0;
foreach ($files as $file) {
    $base = basename($file);
    $stmt = $pdo->prepare('SELECT 1 FROM migrations WHERE filename = :f');
    $stmt->execute([':f' => $base]);
    if ($stmt->fetchColumn()) {
        echo "skip  {$base}" . PHP_EOL;
        continue;
    }
    $sql = (string)file_get_contents($file);
    $sql = preg_replace('/--[^\r\n]*/', '', $sql) ?? '';
    foreach (array_filter(array_map('trim', preg_split('/;\s*\R/', $sql))) as $statement) {
        $pdo->exec($statement);
    }
    $pdo->prepare('INSERT INTO migrations (filename, applied_at) VALUES (:f, :t)')
        ->execute([':f' => $base, ':t' => now_utc()]);
    echo "apply {$base}" . PHP_EOL;
    $applied++;
}
echo "Done. {$applied} migration(s) applied." . PHP_EOL;
