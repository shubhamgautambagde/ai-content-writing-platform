<div class="page-head">
  <h1>Dashboard</h1>
  <div>
    <a class="btn btn-primary btn-sm" href="/app/documents/new">New document</a>
    <a class="btn btn-secondary btn-sm" href="/app/briefs/new">New brief</a>
  </div>
</div>

<div class="grid cols-4">
  <div class="card"><div class="stat-label">Credits available</div><div class="stat"><?= (int)$balance ?></div></div>
  <div class="card"><div class="stat-label">Credits spent (30 days)</div><div class="stat"><?= (int)$spent30 ?></div></div>
  <div class="card"><div class="stat-label">Documents in review</div><div class="stat"><?= count($pending) ?></div></div>
  <div class="card"><div class="stat-label">Draft documents</div><div class="stat"><?= (int)($docCounts['draft'] ?? 0) ?></div></div>
</div>

<div class="grid cols-2" style="margin-top:1rem">
  <div class="card">
    <h2>Document status</h2>
    <table class="table">
      <tr><th>Status</th><th>Count</th></tr>
      <?php foreach (['draft','in_review','changes_requested','approved','published','archived'] as $st): ?>
        <tr><td><span class="badge <?= e($st) ?>"><?= e(str_replace('_',' ', $st)) ?></span></td><td><?= (int)($docCounts[$st] ?? 0) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2>Latest generation jobs</h2>
    <?php if (!$jobs): ?>
      <div class="empty-state">No jobs yet. Start from a brief to generate an outline.</div>
    <?php else: ?>
      <table class="table">
        <tr><th>Type</th><th>Provider</th><th>Status</th><th>Credits</th><th></th></tr>
        <?php foreach ($jobs as $job): ?>
          <tr>
            <td><?= e($job['job_type']) ?></td>
            <td><?= e($job['provider']) ?></td>
            <td><span class="badge <?= e($job['status']) ?>"><?= e($job['status']) ?></span></td>
            <td><?= (int)$job['credits_charged'] ?></td>
            <td><a href="/app/jobs">View</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php if ($pending): ?>
<div class="card" style="margin-top:1rem">
  <h2>Waiting on review</h2>
  <table class="table">
    <tr><th>Title</th><th>Author</th><th>Updated</th><th></th></tr>
    <?php foreach ($pending as $row): ?>
      <tr>
        <td><?= e($row['title']) ?></td>
        <td><?= e($row['author_name'] ?? '') ?></td>
        <td><?= e($row['updated_at']) ?></td>
        <td><a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$row['id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
