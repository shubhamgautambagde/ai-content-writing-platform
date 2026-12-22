<div class="page-head">
  <h1>Briefs</h1>
  <a class="btn btn-primary btn-sm" href="/app/briefs/new">New brief</a>
</div>
<div class="toolbar">
  <form method="get" action="/app/briefs">
    <input class="input" name="q" placeholder="Search briefs" value="<?= e($q) ?>">
    <button class="btn btn-secondary btn-sm" type="submit">Search</button>
  </form>
</div>
<div id="job-panel" class="card" style="display:none;margin-bottom:1rem"></div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Title</th><th>Format</th><th>Audience</th><th>Status</th><th>Author</th><th>Updated</th><th>Actions</th></tr>
    <?php if (!$rows): ?>
      <tr><td colspan="7"><div class="empty-state">No briefs yet. <a href="/app/briefs/new">Write the first brief</a>.</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="/app/briefs/<?= (int)$row['id'] ?>/edit"><?= e($row['title']) ?></a></td>
        <td><?= e($row['format'] ?: '—') ?></td>
        <td><?= e($row['audience'] ?: '—') ?></td>
        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
        <td><?= e($row['author_name'] ?? '') ?></td>
        <td><?= e($row['updated_at']) ?></td>
        <td style="white-space:nowrap">
          <button class="btn btn-secondary btn-sm" data-generate="outline" data-brief="<?= (int)$row['id'] ?>">Generate outline</button>
          <a class="btn btn-secondary btn-sm" href="/app/briefs/<?= (int)$row['id'] ?>/edit">Edit</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../../partials/pagination.php'; ?>
