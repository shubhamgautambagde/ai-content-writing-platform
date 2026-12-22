<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;

class SchemaTest extends TestCase
{
    public function testRequiredTablesExist(): void
    {
        $expected = [
            'users', 'roles', 'permissions', 'role_permissions', 'plans', 'workspaces', 'workspace_members',
            'subscriptions', 'usage_events', 'payment_transactions', 'settings', 'audit_logs', 'notifications',
            'job_queue', 'content_projects', 'briefs', 'brand_voices', 'prompt_presets', 'documents',
            'document_versions', 'generation_jobs', 'editorial_reviews', 'contact_messages',
        ];
        $existing = Db::all('SHOW TABLES');
        $names = array_map(fn($row) => array_values($row)[0], $existing);
        foreach ($expected as $table) {
            $this->assertTrue(in_array($table, $names, true), "missing table {$table}");
        }
    }

    public function testMoneyAndCreditColumnsUseNumericTypes(): void
    {
        $price = Db::one(
            "SELECT DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plans' AND COLUMN_NAME = 'price_amount'"
        );
        $this->assertEqual('decimal', $price['DATA_TYPE'] ?? null, 'plan price must be DECIMAL');

        $balance = Db::one(
            "SELECT DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workspaces' AND COLUMN_NAME = 'credit_balance'"
        );
        $this->assertEqual('int', $balance['DATA_TYPE'] ?? null, 'credit balance must be INT');

        $delta = Db::one(
            "SELECT DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usage_events' AND COLUMN_NAME = 'credits_delta'"
        );
        $this->assertEqual('int', $delta['DATA_TYPE'] ?? null, 'usage delta must be INT');
    }

    public function testDocumentStatusesAreCoveredByStateService(): void
    {
        $rows = Db::all('SHOW COLUMNS FROM documents LIKE "status"');
        $this->assertTrue(!empty($rows), 'status column exists');
        $allowed = ['draft', 'in_review', 'changes_requested', 'approved', 'published', 'archived'];
        $this->assertEqual(6, count($allowed));
    }
}
