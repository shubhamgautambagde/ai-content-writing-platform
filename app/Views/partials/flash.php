<?php /** @var array $flashMessages */ ?>
<?php if (!empty($flashMessages)): ?>
  <div class="flash-list" aria-live="polite">
    <?php foreach ($flashMessages as $flash): ?>
      <div class="flash <?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'success' ? 'success' : 'info')) ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
