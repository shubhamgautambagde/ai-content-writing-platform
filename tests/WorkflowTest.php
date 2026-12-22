<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;
use App\Services\DocumentStateService;
use App\Models\DocumentRepo;
use InvalidArgumentException;

class WorkflowTest extends TestCase
{
    private function loadDoc(int $id): array
    {
        return Db::one('SELECT * FROM documents WHERE id = :id', [':id' => $id]);
    }

    public function testSubmitApprovePublishHappyPath(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $docId = $this->makeDocument($ws, $user);

        $doc = $this->loadDoc($docId);
        $patch = DocumentStateService::transition($doc, 'submit', $user);
        DocumentRepo::applyPatch($docId, $patch);
        $doc = $this->loadDoc($docId);
        $this->assertEqual('in_review', $doc['status']);
        $this->assertTrue(!empty($doc['submitted_at']), 'submitted_at stamped');

        $patch = DocumentStateService::transition($doc, 'approve', $user);
        DocumentRepo::applyPatch($docId, $patch);
        $doc = $this->loadDoc($docId);
        $this->assertEqual('approved', $doc['status']);
        $this->assertTrue(!empty($doc['approved_at']) && (int)$doc['approved_by'] === $user, 'approver recorded');

        $patch = DocumentStateService::transition($doc, 'publish', $user);
        DocumentRepo::applyPatch($docId, $patch);
        $doc = $this->loadDoc($docId);
        $this->assertEqual('published', $doc['status']);
        $this->assertTrue(!empty($doc['published_at']) && (int)$doc['published_by'] === $user, 'publisher recorded');
    }

    public function testPublishIsRejectedBeforeApproval(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $docId = $this->makeDocument($ws, $user);

        $doc = $this->loadDoc($docId);
        $this->assertFalse(DocumentStateService::can('publish', $doc['status']));
        $this->assertThrows(
            fn() => DocumentStateService::transition($doc, 'publish', $user),
            InvalidArgumentException::class,
            'draft must not publish'
        );

        DocumentRepo::applyPatch($docId, DocumentStateService::transition($doc, 'submit', $user));
        $doc = $this->loadDoc($docId);
        $this->assertThrows(
            fn() => DocumentStateService::transition($doc, 'publish', $user),
            InvalidArgumentException::class,
            'in_review must not publish before approval'
        );
        $this->assertEqual('in_review', $this->loadDoc($docId)['status']);
    }

    public function testRequestChangesAndArchivePaths(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $docId = $this->makeDocument($ws, $user);

        DocumentRepo::applyPatch($docId, DocumentStateService::transition($this->loadDoc($docId), 'submit', $user));
        $doc = $this->loadDoc($docId);
        $patch = DocumentStateService::transition($doc, 'request_changes', $user, 'Rewrite intro');
        DocumentRepo::applyPatch($docId, $patch);
        $this->assertEqual('changes_requested', $this->loadDoc($docId)['status']);

        $patch = DocumentStateService::transition($this->loadDoc($docId), 'archive', $user);
        DocumentRepo::applyPatch($docId, $patch);
        $this->assertEqual('archived', $this->loadDoc($docId)['status']);
    }
}
