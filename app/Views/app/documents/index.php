<div class="page-head">
  <h1>Documents</h1>
  <a class="btn btn-primary btn-sm" href="/app/documents/new">New document</a>
</div>
<div class="toolbar">
  <form method="get" action="/app/documents">
    <select class="input" name="status" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach (['draft','in_review','changes_requested','approved','published','archived'] as $st): ?>
        <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= e(str_replace('_',' ', $st)) ?></option>
      <?php endforeach; ?>
    </select>
    <input class="input" name="q" placeholder="Search title" value="<?= e($filters['q'] ?? '') ?>">
    <label class="checkbox-row small"><input type="checkbox" name="mine" value="1" <?= !empty($filters['mine']) ? 'checked' : '' ?>> Mine</label>
    <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Title</th><th>Status</th><th>Words</th><th>Author</th><th>Brief</th><th>Updated</th><th></th></tr>
    <?php if (!$rows): ?>
      <tr><td colspan="7"><div class="empty-state">No documents match. <a href="/app/documents/new">Create one</a>.</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="/app/documents/<?= (int)$row['id'] ?>"><?= e($row['title']) ?></a></td>
        <td><span class="badge <?= e($row['status']) ?>"><?= e(str_replace('_',' ', $row['status'])) ?></span></td>
        <td><?= (int)$row['word_count'] ?></td>
        <td><?= e($row['author_name'] ?? '') ?></td>
        <td><?= e($row['brief_title'] ?? '—') ?></td>
        <td><?= e($row['updated_at']) ?></td>
        <td><a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$row['id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php
$queryPreserve = array_filter(['status' => $filters['status'] ?? '', 'q' => $filters['q'] ?? '', 'mine' => $filters['mine'] ?? '']);
require __DIR__ . '/../../partials/pagination.php';
?>
