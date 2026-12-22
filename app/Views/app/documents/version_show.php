<?php use App\Services\Markdown; ?>
<div class="page-head">
  <h1>Version v<?= (int)$version['version_no'] ?></h1>
  <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/versions">All versions</a>
</div>
<div class="card muted small">
  Saved by <?= e($version['author_name'] ?? '') ?> on <?= e($version['created_at']) ?> ·
  Note: <?= e($version['change_note'] ?? '—') ?>
</div>
<div class="preview-pane card" style="margin-top:1rem">
  <h2><?= e($version['title']) ?></h2>
  <?= Markdown::toHtml((string)$version['body_md']) ?>
</div>
