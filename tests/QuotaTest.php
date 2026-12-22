<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;
use App\Services\QuotaService;
use App\Services\JobService;

class QuotaTest extends TestCase
{
    public function testSuccessfulChargeDecrementsBalanceAndRecordsEvent(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);

        QuotaService::charge($ws, $user, 1, 'generation_outline', 'generation_job', null, 'outline run');

        $this->assertEqual(9, $this->balance($ws));
        $count = (int)Db::value(
            'SELECT COUNT(*) FROM usage_events WHERE workspace_id = :w AND event_type = :e AND credits_delta = -1',
            [':w' => $ws, ':e' => 'generation_outline']
        );
        $this->assertEqual(1, $count, 'one usage event expected');
    }

    public function testOverQuotaChargeIsRejectedWithoutMovement(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 1);

        $rejected = false;
        try {
            QuotaService::charge($ws, $user, 5, 'generation_draft');
        } catch (\RuntimeException $e) {
            $rejected = $e->getMessage() === 'quota_exceeded';
        }
        $this->assertTrue($rejected, 'quota_exceeded must be thrown');
        $this->assertEqual(1, $this->balance($ws), 'balance must not move on rejection');
        $events = (int)Db::value('SELECT COUNT(*) FROM usage_events WHERE workspace_id = :w', [':w' => $ws]);
        $this->assertEqual(0, $events, 'no usage row for rejected charge');
    }

    public function testFailedJobChargesNothing(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $brief = $this->makeBrief($ws, $user);

        $jobId = Db::insert('generation_jobs', [
            'workspace_id' => $ws,
            'triggered_by' => $user,
            'job_type'     => 'outline',
            'provider'     => 'local_template',
            'status'       => 'queued',
            'brief_id'     => $brief,
            'input_payload' => json_encode(['brief_id' => $brief]),
            'credits_charged' => 0,
            'attempts'     => 2,
            'max_attempts' => 3,
            'run_after'    => now_utc(),
            'created_at'   => now_utc(),
            'updated_at'   => now_utc(),
        ]);
        // Remove the brief after enqueueing: processing must fail but never charge.
        Db::run('DELETE FROM briefs WHERE id = :id', [':id' => $brief]);

        $job = JobService::process(Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $jobId]));
        $this->assertEqual('failed', $job['status']);
        $this->assertEqual(0, (int)$job['credits_charged'], 'failed job must charge 0 credits');
        $this->assertEqual(10, $this->balance($ws), 'workspace balance untouched');
        $events = (int)Db::value('SELECT COUNT(*) FROM usage_events WHERE workspace_id = :w', [':w' => $ws]);
        $this->assertEqual(0, $events);
    }
}
