<div class="page-head"><h1>Operational overview</h1></div>
<div class="grid cols-4">
  <div class="card"><div class="stat-label">Users</div><div class="stat"><?= (int)$users ?></div></div>
  <div class="card"><div class="stat-label">Workspaces</div><div class="stat"><?= (int)$workspaces ?></div></div>
  <div class="card"><div class="stat-label">Active plans</div><div class="stat"><?= (int)$plans ?></div></div>
  <div class="card"><div class="stat-label">Failed jobs</div><div class="stat"><?= (int)($jobCounts['failed'] ?? 0) ?></div></div>
</div>
<div class="grid cols-2" style="margin-top:1rem">
  <div class="card">
    <h2>Job status</h2>
    <table class="table">
      <?php foreach ($jobCounts as $st => $c): ?><tr><td><?= e($st) ?></td><td><?= (int)$c ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2>Recent audit events</h2>
    <table class="table">
      <tr><th>Action</th><th>User</th><th>When</th></tr>
      <?php foreach ($recentAudit as $row): ?>
        <tr><td><?= e($row['action']) ?></td><td><?= e($row['full_name'] ?? 'system') ?></td><td><?= e($row['created_at']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php if ($newContacts > 0): ?>
  <div class="card" style="margin-top:1rem"><span class="badge in_review"><?= (int)$newContacts ?></span> new contact messages awaiting reply.</div>
<?php endif; ?>
