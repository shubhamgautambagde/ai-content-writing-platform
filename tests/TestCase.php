<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;
use App\Models\DocumentRepo;

class AssertionFailed extends \RuntimeException
{
}

abstract class TestCase
{
    protected function assertFalse(bool $condition, string $message = ''): void
    {
        if ($condition) {
            throw new AssertionFailed($message ?: 'expected condition to be false');
        }
    }

    protected function assertTrue(bool $condition, string $message = ''): void
    {
        if (!$condition) {
            throw new AssertionFailed($message ?: 'expected condition to be true');
        }
    }

    /** @param mixed $expected */
    protected function assertEqual($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionFailed(
                ($message ? $message . ' — ' : '') . 'expected ' . var_export($expected, true)
                . ', got ' . var_export($actual, true)
            );
        }
    }

    /** @param class-string $type */
    protected function assertThrows(callable $callable, string $type = \Throwable, string $message = ''): void
    {
        try {
            $callable();
        } catch (\Throwable $e) {
            if (!($e instanceof $type)) {
                throw new AssertionFailed(($message ? $message . ' — ' : '') . 'expected ' . $type . ', got ' . get_class($e));
            }
            return;
        }
        throw new AssertionFailed(($message ?: 'Expected exception ' . $type . ' but none was thrown.'));
    }

    protected function truncate(): void
    {
        $pdo = Db::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ([
            'editorial_reviews', 'document_versions', 'documents', 'generation_jobs', 'job_queue',
            'usage_events', 'briefs', 'brand_voices', 'prompt_presets', 'content_projects',
            'notifications', 'audit_logs', 'subscriptions', 'payment_transactions', 'contact_messages',
            'workspace_members', 'workspaces', 'users',
        ] as $table) {
            $pdo->exec("TRUNCATE TABLE `{$table}`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected function makeUser(string $suffix = ''): int
    {
        $email = 'tester' . $suffix . '_' . bin2hex(random_bytes(4)) . '@example.test';
        return Db::insert('users', [
            'email'        => $email,
            'password_hash' => password_hash('Password12345!', PASSWORD_DEFAULT),
            'full_name'    => 'Test User ' . $suffix,
            'status'       => 'active',
            'locale'       => 'en',
            'timezone'     => 'UTC',
            'created_at'   => now_utc(),
            'updated_at'   => now_utc(),
        ]);
    }

    protected function makeWorkspace(int $ownerId, int $balance = 10): int
    {
        $slug = 'ws-' . bin2hex(random_bytes(5));
        return Db::insert('workspaces', [
            'name'           => 'Test workspace',
            'slug'           => $slug,
            'owner_id'       => $ownerId,
            'plan_id'        => null,
            'credit_balance' => $balance,
            'status'         => 'active',
            'created_at'     => now_utc(),
            'updated_at'     => now_utc(),
        ]);
    }

    protected function makeBrief(int $workspaceId, int $userId, array $extra = []): int
    {
        return Db::insert('briefs', array_merge([
            'workspace_id' => $workspaceId,
            'created_by'   => $userId,
            'updated_by'   => $userId,
            'title'        => 'Test brief ' . bin2hex(random_bytes(3)),
            'audience'     => 'marketing managers',
            'tone'         => 'professional',
            'format'       => 'blog_post',
            'key_points'   => 'Point one' . PHP_EOL . 'Point two',
            'status'       => 'approved',
            'created_at'   => now_utc(),
            'updated_at'   => now_utc(),
        ], $extra));
    }

    protected function makeDocument(int $workspaceId, int $userId, array $extra = []): int
    {
        return DocumentRepo::create(array_merge([
            'workspace_id' => $workspaceId,
            'created_by'   => $userId,
            'title'        => 'Test document ' . bin2hex(random_bytes(3)),
            'slug'         => 'doc-' . bin2hex(random_bytes(6)),
            'body_md'      => '# Draft body',
        ], $extra));
    }

    protected function balance(int $workspaceId): int
    {
        return (int)Db::value('SELECT credit_balance FROM workspaces WHERE id = :id', [':id' => $workspaceId]);
    }
}
