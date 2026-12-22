<div class="page-head"><h1>Platform jobs</h1></div>
<div class="grid cols-4">
  <?php foreach (['queued','running','succeeded','failed','retrying'] as $st): ?>
    <div class="card"><div class="stat-label"><?= e($st) ?></div><div class="stat"><?= (int)($counts[$st] ?? 0) ?></div></div>
  <?php endforeach; ?>
</div>
<div class="card" style="margin-top:1rem">
  <h2>Failed jobs</h2>
  <?php if (!$rows): ?><div class="empty-state">No failed jobs. Healthy queue.</div><?php endif; ?>
  <table class="table">
    <tr><th>Job</th><th>Workspace</th><th>Provider</th><th>Error</th><th>Updated</th><th></th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td>#<?= (int)$row['id'] ?> · <?= e($row['job_type']) ?></td>
        <td><?= e($row['workspace_name']) ?></td>
        <td><?= e($row['provider']) ?></td>
        <td class="small error-text"><?= e($row['error_code']) ?>: <?= e((string)$row['error_message']) ?></td>
        <td><?= e($row['updated_at']) ?></td>
        <td>
          <form method="post" action="/admin/jobs/<?= (int)$row['id'] ?>/retry">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-secondary btn-sm" type="submit">Requeue</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
