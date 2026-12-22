<?php
declare(strict_types=1);

namespace Tests;

use App\Models\VersionRepo;

class VersionTest extends TestCase
{
    public function testVersionsAreAppendedAndHistoricalBodiesPreserved(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $docId = $this->makeDocument($ws, $user);

        VersionRepo::add($docId, VersionRepo::nextNo($docId), 'v1 title', 'Body version 1', 'first save', $user);
        VersionRepo::add($docId, VersionRepo::nextNo($docId), 'v2 title', 'Body version 2', 'second save', $user);

        $list = VersionRepo::list($docId);
        $this->assertEqual(2, count($list), 'two version rows expected');

        $v1 = VersionRepo::find($docId, 1);
        $this->assertEqual('Body version 1', $v1['body_md']);
        $this->assertEqual('v1 title', $v1['title']);
    }

    public function testRestoreCreatesNewVersionWithoutErasingHistory(): void
    {
        $this->truncate();
        $user = $this->makeUser();
        $ws = $this->makeWorkspace($user, 10);
        $docId = $this->makeDocument($ws, $user);

        VersionRepo::add($docId, VersionRepo::nextNo($docId), 'Old title', 'Old trusted body', 'baseline', $user);
        VersionRepo::add($docId, VersionRepo::nextNo($docId), 'New title', 'Edited body', 'edit', $user);

        // Restore flow: copy the historical snapshot into a fresh version row.
        $old = VersionRepo::find($docId, 1);
        VersionRepo::add($docId, VersionRepo::nextNo($docId), $old['title'], $old['body_md'], 'restored from v1', $user);

        $this->assertEqual(3, count(VersionRepo::list($docId)));
        $this->assertEqual('Old trusted body', VersionRepo::find($docId, 1)['body_md'], 'v1 unchanged');
        $this->assertEqual('Old trusted body', VersionRepo::find($docId, 3)['body_md'], 'v3 equals restored snapshot');
        $this->assertEqual('Edited body', VersionRepo::find($docId, 2)['body_md'], 'v2 unchanged');
    }
}
