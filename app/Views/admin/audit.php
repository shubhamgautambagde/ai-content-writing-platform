<div class="page-head"><h1>Audit log</h1></div>
<div class="toolbar">
  <form method="get" action="/admin/audit">
    <input class="input" name="action" placeholder="Filter action e.g. document.submit" value="<?= e($action) ?>">
    <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Time</th><th>Action</th><th>Object</th><th>User</th><th>IP</th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['created_at']) ?></td>
        <td><?= e($row['action']) ?></td>
        <td><?= e($row['object_type']) ?>#<?= e((string)$row['object_id']) ?></td>
        <td><?= e($row['full_name'] ?? 'system') ?></td>
        <td><?= e($row['ip_address']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
