<?php
declare(strict_types=1);

namespace App\Services;

use App\Services\Provider\ProviderException;
use InvalidArgumentException;

class JobService
{
    public const KIND_COST = ['outline' => 1, 'draft' => 2, 'rewrite' => 1];

    public static function dispatchOutline(int $wsId, int $userId, int $briefId, ?int $presetId, ?int $voiceId): array
    {
        $brief = Db::one('SELECT * FROM briefs WHERE id = :id AND workspace_id = :w AND deleted_at IS NULL',
            [':id' => $briefId, ':w' => $wsId]);
        if (!$brief) {
            throw new InvalidArgumentException('brief_not_found', 404);
        }
        return self::dispatch('outline', $wsId, $userId, null, $brief, $presetId, $voiceId);
    }

    public static function dispatchDraft(int $wsId, int $userId, int $documentId, ?int $briefId): array
    {
        $doc = Db::one('SELECT * FROM documents WHERE id = :id AND workspace_id = :w', [':id' => $documentId, ':w' => $wsId]);
        if (!$doc) {
            throw new InvalidArgumentException('document_not_found', 404);
        }
        if (!DocumentStateService::can('submit', (string)$doc['status']) && $doc['status'] !== 'draft' && $doc['status'] !== 'changes_requested') {
            throw new InvalidArgumentException('invalid_transition', 422);
        }
        $brief = $briefId
            ? Db::one('SELECT * FROM briefs WHERE id = :id AND workspace_id = :w', [':id' => $briefId, ':w' => $wsId])
            : Db::one('SELECT * FROM briefs WHERE id = :id', [':id' => (int)$doc['brief_id']]);
        if (!$brief) {
            throw new InvalidArgumentException('brief_not_found', 404);
        }
        $voice = $doc['brand_voice_id']
            ? Db::one('SELECT * FROM brand_voices WHERE id = :id AND workspace_id = :w', [':id' => $doc['brand_voice_id'], ':w' => $wsId])
            : null;
        return self::dispatch('draft', $wsId, $userId, $documentId, $brief, null, $voice ? (int)$voice['id'] : null, $voice);
    }

    /** @throws RuntimeException quota_exceeded */
    private static function dispatch(
        string $kind,
        int $wsId,
        int $userId,
        ?int $documentId,
        array $brief,
        ?int $presetId,
        ?int $voiceId,
        ?array $voice = null
    ): array {
        $cost = self::KIND_COST[$kind];
        if (!QuotaService::canAfford($wsId, $cost)) {
            throw new \RuntimeException('quota_exceeded', 402);
        }
        $provider = ProviderService::configured($wsId) ? 'openai_compatible' : 'local_template';
        $payload = [
            'brief_id'   => (int)$brief['id'],
            'preset_id'  => $presetId,
            'voice_id'   => $voiceId,
            'document_id' => $documentId,
        ];
        $jobId = Db::insert('generation_jobs', [
            'workspace_id'  => $wsId,
            'triggered_by'  => $userId,
            'job_type'      => $kind,
            'provider'      => $provider,
            'status'        => 'queued',
            'document_id'   => $documentId,
            'brief_id'      => (int)$brief['id'],
            'input_payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'credits_charged' => 0,
            'attempts'      => 0,
            'max_attempts'  => 3,
            'run_after'     => now_utc(),
            'created_at'    => now_utc(),
            'updated_at'    => now_utc(),
        ]);
        // Observability row for the generic queue worker.
        Db::insert('job_queue', [
            'queue'       => 'generation',
            'payload_json' => json_encode(['job_id' => $jobId, 'kind' => $kind]),
            'status'      => $provider === 'local_template' ? 'done' : 'pending',
            'attempts'    => 0,
            'run_after'   => now_utc(),
            'created_at'  => now_utc(),
            'updated_at'  => now_utc(),
        ]);

        $job = Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $jobId]);
        if ($provider === 'local_template') {
            $job = self::process($job);
        }
        Audit::log('job.dispatch', 'generation_job', $jobId, ['kind' => $kind, 'provider' => $provider]);
        return $job;
    }

    /**
     * Process one job. Called inline for local jobs and by the cron worker for provider jobs.
     */
    public static function process(array $job): array
    {
        $id = (int)$job['id'];
        $wsId = (int)$job['workspace_id'];
        Db::run('UPDATE generation_jobs SET status = :s, started_at = COALESCE(started_at, :t1), updated_at = :t2 WHERE id = :id AND status IN (\'queued\',\'retrying\')',
            [':s' => 'running', ':t1' => now_utc(), ':t2' => now_utc(), ':id' => $id]);

        try {
            $brief = Db::one('SELECT * FROM briefs WHERE id = :id', [':id' => (int)$job['brief_id']]);
            if (!$brief) {
                throw new ProviderException('brief_missing', ProviderException::UPSTREAM);
            }
            $input = json_decode((string)$job['input_payload'], true) ?: [];
            $voice = !empty($input['voice_id'])
                ? Db::one('SELECT * FROM brand_voices WHERE id = :id', [':id' => (int)$input['voice_id']])
                : null;
            $preset = !empty($input['preset_id'])
                ? Db::one('SELECT * FROM prompt_presets WHERE id = :id', [':id' => (int)$input['preset_id']])
                : null;

            if ($job['provider'] === 'local_template') {
                $local = ProviderService::local();
                $content = $job['job_type'] === 'outline'
                    ? $local->outline($brief, $voice)
                    : $local->draft($brief, self::documentFor($job), $voice);
            } else {
                $provider = ProviderService::provider($wsId);
                $messages = ProviderService::buildMessages($job['job_type'], $brief, $voice, $preset);
                $content = $provider->chat($messages);
            }

            $cost = self::KIND_COST[$job['job_type']];
            QuotaService::charge($wsId, (int)$job['triggered_by'], $cost, 'generation_' . $job['job_type'],
                'generation_job', $id, ucfirst($job['job_type']) . ' generation');

            $output = ['content' => $content, 'provider' => $job['provider'], 'generated_at' => now_utc()];
            if ($job['job_type'] === 'draft' && $job['document_id']) {
                self::saveDraftToDocument((int)$job['document_id'], (int)$job['triggered_by'], $content);
            }

            Db::run(
                'UPDATE generation_jobs SET status = :s, output_payload = :o, credits_charged = :c,
                 finished_at = :t1, error_code = NULL, error_message = NULL, updated_at = :t2
                 WHERE id = :id',
                [':s' => 'succeeded', ':o' => json_encode($output, JSON_UNESCAPED_UNICODE),
                 ':c' => $cost, ':t1' => now_utc(), ':t2' => now_utc(), ':id' => $id]
            );
            Audit::log('job.succeeded', 'generation_job', $id, ['credits' => $cost]);
            return Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $id]);
        } catch (ProviderException $e) {
            return self::fail($job, $e->errorCode() ?: ProviderException::UPSTREAM, $e->getMessage());
        } catch (\RuntimeException $e) {
            $code = $e->getMessage() === 'quota_exceeded' ? 'quota_exceeded' : 'job_failed';
            return self::fail($job, $code, $e->getMessage());
        }
    }

    public static function retry(int $jobId, int $userId, bool $forceAdmin = false): array
    {
        $job = Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $jobId]);
        if (!$job) {
            throw new InvalidArgumentException('job_not_found', 404);
        }
        if (!$forceAdmin && (int)$job['triggered_by'] !== $userId && !AuthSafe::isAdmin()) {
            throw new InvalidArgumentException('forbidden', 403);
        }
        if ($job['status'] !== 'failed') {
            throw new InvalidArgumentException('job_not_retryable', 422);
        }
        Db::run('UPDATE generation_jobs SET status = :s, attempts = 0, error_code = NULL, error_message = NULL,
                 run_after = :t1, updated_at = :t2 WHERE id = :id',
            [':s' => 'queued', ':t1' => now_utc(), ':t2' => now_utc(), ':id' => $jobId]);
        Audit::log('job.retry', 'generation_job', $jobId);
        $job = Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $jobId]);
        if ($job['provider'] === 'local_template') {
            return self::process($job);
        }
        return $job;
    }

    /** Cron entry: process due provider jobs with bounded concurrency. */
    public static function processDue(int $limit = 5): array
    {
        $rows = Db::all(
            'SELECT * FROM generation_jobs WHERE provider = \'openai_compatible\'
             AND status IN (\'queued\',\'retrying\') AND run_after <= :now
             ORDER BY id ASC LIMIT ' . (int)$limit,
            [':now' => now_utc()]
        );
        $results = [];
        foreach ($rows as $job) {
            $results[] = self::process($job);
        }
        return $results;
    }

    private static function fail(array $job, string $code, string $message): array
    {
        $id = (int)$job['id'];
        $attempts = (int)$job['attempts'] + 1;
        $exhausted = $attempts >= (int)$job['max_attempts'];
        $status = $exhausted ? 'failed' : 'retrying';
        $backoff = 30 * $attempts;
        Db::run(
            'UPDATE generation_jobs SET status = :s, attempts = :a, error_code = :ec, error_message = :em,
             run_after = :ra, finished_at = IF(:ex=1, :t1, finished_at), updated_at = :t2 WHERE id = :id',
            [':s' => $status, ':a' => $attempts, ':ec' => $code, ':em' => substr($message, 0, 1000),
             ':ra' => date('Y-m-d H:i:s', time() + $backoff), ':ex' => $exhausted ? 1 : 0,
             ':t1' => now_utc(), ':t2' => now_utc(), ':id' => $id]
        );
        Audit::log('job.failed', 'generation_job', $id, ['attempts' => $attempts, 'code' => $code]);
        return Db::one('SELECT * FROM generation_jobs WHERE id = :id', [':id' => $id]);
    }

    private static function documentFor(array $job): array
    {
        if (!$job['document_id']) {
            return ['title' => '', 'body_md' => ''];
        }
        return Db::one('SELECT * FROM documents WHERE id = :id', [':id' => (int)$job['document_id']])
            ?: ['title' => '', 'body_md' => ''];
    }

    private static function saveDraftToDocument(int $documentId, int $userId, string $content): void
    {
        $doc = Db::one('SELECT * FROM documents WHERE id = :id', [':id' => $documentId]);
        if (!$doc) {
            return;
        }
        $nextNo = (int)Db::value('SELECT COALESCE(MAX(version_no),0)+1 FROM document_versions WHERE document_id = :d', [':d' => $documentId]);
        Db::insert('document_versions', [
            'document_id' => $documentId,
            'version_no'  => $nextNo,
            'title'        => $doc['title'],
            'body_md'      => $content,
            'change_note'  => 'Generated draft',
            'created_by'   => $userId,
            'created_at'   => now_utc(),
        ]);
        Db::run('UPDATE documents SET body_md = :b, word_count = :w, current_version_id = :v, updated_by = :u, updated_at = :t WHERE id = :id',
            [':b' => $content, ':w' => Markdown::wordCount($content), ':v' => $nextNo,
             ':u' => $userId, ':t' => now_utc(), ':id' => $documentId]);
    }
}
