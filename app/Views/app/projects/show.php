<div class="page-head">
  <h1><?= e($project['title']) ?></h1>
  <div>
    <a class="btn btn-secondary btn-sm" href="/app/projects/<?= (int)$project['id'] ?>/edit">Edit</a>
    <form method="post" action="/app/projects/<?= (int)$project['id'] ?>/archive" style="display:inline" data-confirm="Archive this project?">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button class="btn btn-danger btn-sm" type="submit">Archive</button>
    </form>
  </div>
</div>
<div class="card">
  <dl class="kv">
    <dt>Status</dt><dd><span class="badge <?= e($project['status']) ?>"><?= e($project['status']) ?></span></dd>
    <dt>Audience</dt><dd><?= e($project['audience'] ?: '—') ?></dd>
    <dt>Tone</dt><dd><?= e($project['tone'] ?: '—') ?></dd>
    <dt>Format</dt><dd><?= e($project['format'] ?: '—') ?></dd>
    <dt>Summary</dt><dd><?= e($project['summary'] ?: '—') ?></dd>
  </dl>
</div>
<div class="grid cols-2" style="margin-top:1rem">
  <div class="card">
    <h2>Briefs</h2>
    <?php if (!$briefs): ?><div class="empty-state">No briefs in this workspace yet.</div><?php endif; ?>
    <ul>
      <?php foreach ($briefs as $b): ?><li><a href="/app/briefs/<?= (int)$b['id'] ?>/edit"><?= e($b['title']) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
  <div class="card">
    <h2>Documents</h2>
    <?php if (!$documents): ?><div class="empty-state">No documents linked yet.</div><?php endif; ?>
    <ul>
      <?php foreach ($documents as $d): ?><li><a href="/app/documents/<?= (int)$d['id'] ?>"><?= e($d['title']) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</div>
