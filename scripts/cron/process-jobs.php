<?php
declare(strict_types=1);

/**
 * Cron entry: process due provider generation jobs (queued/retrying) with bounded concurrency.
 * Host crontab example (every 5 minutes):
 *   0,5,10,15,20,25,30,35,40,45,50,55 * * * * cd /home/<user>/ai-content-writing-platform && /usr/bin/php scripts/cron/process-jobs.php >> storage/logs/cron-jobs.log 2>&1
 * Local template jobs run inline during the web request; this worker mainly handles provider jobs and retries.
 */
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Services\JobService;

$results = JobService::processDue(5);
echo '[' . now_utc() . '] processed ' . count($results) . ' job(s)' . PHP_EOL;
foreach ($results as $job) {
    echo '  #' . $job['id'] . ' ' . $job['status'] . PHP_EOL;
}
