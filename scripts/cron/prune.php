<?php
declare(strict_types=1);

/**
 * Retention pruning: expired/revoked sessions, old login attempts, old job rows kept per runbook.
 * Crontab: daily at 03:10: 10 3 * * * php /path/scripts/cron/prune.php
 */
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Services\Db;

Db::run('DELETE FROM auth_sessions WHERE revoked_at IS NOT NULL AND revoked_at < (NOW() - INTERVAL 90 DAY)');
echo 'Pruned old revoked sessions: ' . Db::pdo()->rowCount() . PHP_EOL;

Db::run('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 30 DAY)');
echo 'Pruned login attempts older than 30 days.' . PHP_EOL;

Db::run("UPDATE generation_jobs SET status = 'failed' WHERE status = 'retrying' AND run_after < (NOW() - INTERVAL 7 DAY)");
echo 'Moved stale retrying jobs to failed.' . PHP_EOL;
