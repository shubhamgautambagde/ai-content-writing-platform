<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Models\JobRepo;
use App\Services\Http;
use App\Services\JobService;

class GenerateApiController extends Controller
{
    public function outline(): void
    {
        $input = Http::input();
        $briefId = (int)($input['brief_id'] ?? 0);
        if ($briefId <= 0) {
            $this->jsonFail('validation_failed', 'brief_id is required.', 422);
        }
        try {
            $job = JobService::dispatchOutline(
                $this->wsId(),
                $this->userId(),
                $briefId,
                isset($input['preset_id']) ? (int)$input['preset_id'] : null,
                isset($input['voice_id']) ? (int)$input['voice_id'] : null
            );
        } catch (\RuntimeException $e) {
            $quota = $e->getMessage() === 'quota_exceeded';
            $this->jsonFail(
                $quota ? 'quota_exceeded' : 'job_failed',
                $quota ? 'Insufficient credits for this generation.' : 'The job could not be started.',
                $quota ? 402 : 422
            );
        } catch (\InvalidArgumentException $e) {
            $this->jsonFail('not_found', 'Brief not found in this workspace.', 404);
        }
        $this->jsonOk($this->presentJob($job), 201);
    }

    public function draft(): void
    {
        $input = Http::input();
        $documentId = (int)($input['document_id'] ?? 0);
        $briefId = isset($input['brief_id']) ? (int)$input['brief_id'] : null;
        if ($documentId <= 0) {
            $this->jsonFail('validation_failed', 'document_id is required.', 422);
        }
        try {
            $job = JobService::dispatchDraft($this->wsId(), $this->userId(), $documentId, $briefId);
        } catch (\RuntimeException $e) {
            $quota = $e->getMessage() === 'quota_exceeded';
            $this->jsonFail(
                $quota ? 'quota_exceeded' : 'job_failed',
                $quota ? 'Insufficient credits for this generation.' : 'The job could not be started.',
                $quota ? 402 : 422
            );
        } catch (\InvalidArgumentException $e) {
            $this->jsonFail('not_found', 'Document or brief not found in this workspace.', 404);
        }
        $this->jsonOk($this->presentJob($job), 201);
    }

    public function jobStatus(array $params): void
    {
        $job = JobRepo::find($this->wsId(), (int)$params['id']);
        if (!$job) {
            $this->jsonFail('not_found', 'Job not found.', 404);
        }
        $this->jsonOk($this->presentJob($job));
    }

    private function presentJob(array $job): array
    {
        return [
            'id' => (int)$job['id'],
            'type' => $job['job_type'],
            'provider' => $job['provider'],
            'status' => $job['status'],
            'credits_charged' => (int)$job['credits_charged'],
            'attempts' => (int)$job['attempts'],
            'error_code' => $job['error_code'],
            'error_message' => $job['error_message'],
            'output' => json_decode((string)($job['output_payload'] ?? ''), true),
        ];
    }
}
