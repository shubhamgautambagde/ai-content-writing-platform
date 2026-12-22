<div class="page-head">
  <h1>Projects</h1>
  <a class="btn btn-primary btn-sm" href="/app/projects/new">New project</a>
</div>
<div class="toolbar">
  <form method="get" action="/app/projects">
    <input class="input" name="q" placeholder="Search titles or summaries" value="<?= e($q) ?>">
    <button class="btn btn-secondary btn-sm" type="submit">Search</button>
  </form>
</div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Title</th><th>Audience</th><th>Format</th><th>Status</th><th>Owner</th><th>Updated</th><th></th></tr>
    <?php if (!$rows): ?>
      <tr><td colspan="7"><div class="empty-state">No projects yet. <a href="/app/projects/new">Create the first one</a>.</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="/app/projects/<?= (int)$row['id'] ?>"><?= e($row['title']) ?></a></td>
        <td><?= e($row['audience'] ?: '—') ?></td>
        <td><?= e($row['format'] ?: '—') ?></td>
        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
        <td><?= e($row['owner_name'] ?? '') ?></td>
        <td><?= e($row['updated_at']) ?></td>
        <td><a class="btn btn-secondary btn-sm" href="/app/projects/<?= (int)$row['id'] ?>/edit">Edit</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../../partials/pagination.php'; ?>
