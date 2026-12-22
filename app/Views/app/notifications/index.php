<div class="page-head"><h1>Notifications</h1></div>
<div class="card">
  <?php if (!$rows): ?><div class="empty-state">No notifications yet.</div><?php endif; ?>
  <?php foreach ($rows as $n): ?>
    <div class="review-note" style="<?= $n['read_at'] ? 'opacity:.6' : '' ?>">
      <strong><?= e($n['title']) ?></strong>
      <span class="muted small"><?= e($n['created_at']) ?></span>
      <?php if ($n['body']): ?><p><?= e($n['body']) ?></p><?php endif; ?>
      <div class="form-actions">
        <?php if ($n['link']): ?><a class="btn btn-secondary btn-sm" href="<?= e($n['link']) ?>">Open</a><?php endif; ?>
        <?php if (!$n['read_at']): ?>
          <form method="post" action="/app/notifications/<?= (int)$n['id'] ?>/read">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Mark read</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
