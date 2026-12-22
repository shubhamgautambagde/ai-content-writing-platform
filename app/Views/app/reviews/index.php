<div class="page-head"><h1>Waiting for review</h1></div>
<?php if (!$rows): ?>
  <div class="card empty-state">Nothing waiting. Documents submitted for review appear here for editors and admins.</div>
<?php else: ?>
  <div class="grid cols-2">
    <?php foreach ($rows as $row): ?>
      <div class="card">
        <h3><?= e($row['title']) ?></h3>
        <p class="muted small">Author: <?= e($row['author_name'] ?? '') ?> · Updated <?= e($row['updated_at']) ?> · Decisions: <?= (int)$row['review_count'] ?></p>
        <div class="form-actions">
          <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$row['id'] ?>">Open document</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
