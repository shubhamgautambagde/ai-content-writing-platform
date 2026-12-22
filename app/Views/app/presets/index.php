<div class="page-head">
  <h1>Prompt presets</h1>
  <a class="btn btn-primary btn-sm" href="/app/presets/new">New workspace preset</a>
</div>
<div class="grid cols-2">
  <?php foreach ($presets as $preset): ?>
    <div class="card">
      <h3>
        <?= e($preset['name']) ?>
        <?php if ($preset['workspace_id'] === null): ?><span class="badge">system</span><?php else: ?><span class="badge approved">workspace</span><?php endif; ?>
      </h3>
      <p class="muted small"><?= e($preset['description'] ?? '') ?></p>
      <p class="small"><strong>Category:</strong> <?= e($preset['category']) ?></p>
      <pre style="white-space:pre-wrap;max-height:140px;overflow:auto"><?= e($preset['prompt_template']) ?></pre>
      <?php if ($preset['workspace_id'] !== null): ?>
        <div class="form-actions">
          <a class="btn btn-secondary btn-sm" href="/app/presets/<?= (int)$preset['id'] ?>/edit">Edit</a>
          <form method="post" action="/app/presets/<?= (int)$preset['id'] ?>/delete" data-confirm="Delete this preset?">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
