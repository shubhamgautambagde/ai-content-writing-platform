<?php
declare(strict_types=1);

namespace Tests;

use App\Models\DocumentRepo;
use App\Services\Db;

class RbacTest extends TestCase
{
    public function testSuperAdminHoldsEverySeededPermission(): void
    {
        $total = (int)Db::value('SELECT COUNT(*) FROM permissions');
        $this->assertTrue($total >= 15, 'permission seed set populated');
        $super = (int)Db::value(
            "SELECT COUNT(*) FROM role_permissions rp JOIN roles r ON r.id = rp.role_id WHERE r.name = 'super_admin'"
        );
        $this->assertEqual($total, $super, 'super_admin must cover all permissions');
    }

    public function testDocumentLookupIsScopedToWorkspace(): void
    {
        $this->truncate();
        $ownerA = $this->makeUser('a');
        $ownerB = $this->makeUser('b');
        $wsA = $this->makeWorkspace($ownerA, 10);
        $wsB = $this->makeWorkspace($ownerB, 10);
        $docId = $this->makeDocument($wsA, $ownerA);

        $foundInOwnerWs = DocumentRepo::find($wsA, $docId);
        $this->assertTrue($foundInOwnerWs !== null, 'owner workspace can read its document');
        $foundCrossTenant = DocumentRepo::find($wsB, $docId);
        $this->assertTrue($foundCrossTenant === null, 'cross-workspace lookup must return null (IDOR guard)');
    }
}
