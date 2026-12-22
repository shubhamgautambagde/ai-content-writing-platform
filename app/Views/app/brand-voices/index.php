<div class="page-head">
  <h1>Brand voices</h1>
  <a class="btn btn-primary btn-sm" href="/app/brand-voices/new">New brand voice</a>
</div>
<div class="grid cols-2">
  <?php if (!$voices): ?><div class="card empty-state">No brand voices yet. Define the default tone for your workspace.</div><?php endif; ?>
  <?php foreach ($voices as $voice): ?>
    <div class="card">
      <h3><?= e($voice['name']) ?> <?php if ($voice['is_default']): ?><span class="badge approved">default</span><?php endif; ?></h3>
      <p class="muted small"><?= e($voice['description'] ?? '') ?></p>
      <?php if ($voice['tone_rules']): ?><p><strong>Tone rules:</strong> <?= e($voice['tone_rules']) ?></p><?php endif; ?>
      <?php if ($voice['do_say']): ?><p><strong>Prefer:</strong> <?= e($voice['do_say']) ?></p><?php endif; ?>
      <?php if ($voice['dont_say']): ?><p><strong>Avoid:</strong> <?= e($voice['dont_say']) ?></p><?php endif; ?>
      <div class="form-actions">
        <a class="btn btn-secondary btn-sm" href="/app/brand-voices/<?= (int)$voice['id'] ?>/edit">Edit</a>
        <form method="post" action="/app/brand-voices/<?= (int)$voice['id'] ?>/delete" data-confirm="Remove this voice?">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-danger btn-sm" type="submit">Delete</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
