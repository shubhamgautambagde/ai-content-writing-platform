<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;
use App\Services\JobService;

class JobTest extends TestCase
{
    public function testLocalOutlineJobSucceedsAndChargesOnce(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 5);
        $brief = $this->makeBrief($ws, $user);

        $before = $this->balance($ws);
        $job = JobService::dispatchOutline($ws, $user, $brief, null, null);

        $this->assertEqual('succeeded', $job['status']);
        $this->assertEqual('local_template', $job['provider']);
        $this->assertEqual(1, (int)$job['credits_charged']);
        $this->assertEqual($before - 1, $this->balance($ws));

        $output = json_decode((string)$job['output_payload'], true);
        $this->assertTrue(!empty($output['content']), 'outline content produced');
        $this->assertStringContains('Local template outline', $output['content']);
    }

    public function testLocalDraftJobWritesDocumentAndCostsTwoCredits(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 5);
        $brief = $this->makeBrief($ws, $user);
        $docId = $this->makeDocument($ws, $user, ['brief_id' => $brief]);

        $job = JobService::dispatchDraft($ws, $user, $docId, $brief);
        $this->assertEqual('succeeded', $job['status']);
        $this->assertEqual(2, (int)$job['credits_charged']);
        $this->assertEqual(3, $this->balance($ws));

        $doc = Db::one('SELECT body_md FROM documents WHERE id = :id', [':id' => $docId]);
        $this->assertTrue(!empty($doc['body_md']), 'draft body persisted to the document');
    }

    public function testFailedJobCanBeRetriedAndRunsAgain(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 5);
        $brief = $this->makeBrief($ws, $user);

        $jobId = Db::insert('generation_jobs', [
            'workspace_id' => $ws,
            'triggered_by' => $user,
            'job_type'     => 'outline',
            'provider'     => 'local_template',
            'status'       => 'failed',
            'brief_id'     => $brief,
            'input_payload' => json_encode(['brief_id' => $brief]),
            'credits_charged' => 0,
            'attempts'     => 3,
            'max_attempts' => 3,
            'error_code'   => 'upstream',
            'error_message' => 'simulated previous failure',
            'run_after'    => now_utc(),
            'created_at'   => now_utc(),
            'updated_at'   => now_utc(),
        ]);

        $retry = JobService::retry($jobId, 0, true);
        $this->assertEqual('succeeded', $retry['status']);
        $this->assertEqual(0, (int)$retry['attempts'], 'attempt counter reset on retry');
        $this->assertTrue(empty($retry['error_code']), 'error code cleared on success');
    }

    private function assertStringContains(string $needle, string $haystack): void
    {
        $this->assertTrue(str_contains($haystack, $needle), "expected substring {$needle}");
    }
}
