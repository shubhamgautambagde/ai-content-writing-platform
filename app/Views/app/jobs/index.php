<div class="page-head"><h1>Generation jobs</h1></div>
<div class="toolbar">
  <form method="get" action="/app/jobs">
    <select class="input" name="status" aria-label="Filter status">
      <option value="">All statuses</option>
      <?php foreach (['queued','running','succeeded','failed','retrying'] as $st): ?>
        <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Type</th><th>Provider</th><th>Status</th><th>Credits</th><th>Attempts</th><th>Started</th><th></th></tr>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty-state">No generation jobs yet.</div></td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['job_type']) ?></td>
        <td><?= e($row['provider']) ?></td>
        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span>
          <?php if ($row['error_code']): ?><div class="small error-text"><?= e($row['error_code']) ?></div><?php endif; ?>
        </td>
        <td><?= (int)$row['credits_charged'] ?></td>
        <td><?= (int)$row['attempts'] ?>/<?= (int)$row['max_attempts'] ?></td>
        <td><?= e($row['created_at']) ?></td>
        <td>
          <?php if ($row['status'] === 'failed'): ?>
            <form method="post" action="/app/jobs/<?= (int)$row['id'] ?>/retry">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <button class="btn btn-secondary btn-sm" type="submit">Retry</button>
            </form>
          <?php else: ?>
            <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$row['document_id'] ?: '#' ?>">Open</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../../partials/pagination.php'; ?>
