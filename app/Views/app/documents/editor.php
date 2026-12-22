<?php
use App\Services\Markdown;
$canSubmit = $can('document.submit');
$canReview = $can('document.review');
$canPublish = $can('document.publish');
$canEdit = $can('document.edit');
?>
<div class="page-head">
  <div>
    <h1 style="margin-bottom:.2rem"><?= e($doc['title']) ?></h1>
    <div class="status-strip">
      <span class="badge <?= e($doc['status']) ?>"><?= e(str_replace('_',' ', $doc['status'])) ?></span>
      <span class="muted small"><span id="word-count"><?= (int)$doc['word_count'] ?></span> words</span>
      <?php if ($doc['brief_title']): ?><span class="muted small">Brief: <?= e($doc['brief_title']) ?></span><?php endif; ?>
      <?php if ($doc['voice_name']): ?><span class="muted small">Voice: <?= e($doc['voice_name']) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="toolbar" style="margin:0">
    <?php if (in_array($doc['status'], ['draft','changes_requested'], true) && $canEdit): ?>
      <button class="btn btn-primary btn-sm" id="save-btn" data-doc="<?= (int)$doc['id'] ?>">Save version</button>
    <?php endif; ?>
    <?php if (in_array($doc['status'], ['draft','changes_requested'], true) && $canSubmit): ?>
      <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/submit">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-secondary btn-sm" type="submit">Submit for review</button>
      </form>
    <?php endif; ?>
    <?php if ($doc['status'] === 'in_review' && $canReview): ?>
      <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/request-changes" style="display:flex;gap:.4rem">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input class="input btn-sm" name="comment" placeholder="Changes requested…" style="width:220px">
        <button class="btn btn-secondary btn-sm" type="submit">Request changes</button>
      </form>
      <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/approve">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-secondary btn-sm" type="submit">Approve</button>
      </form>
    <?php endif; ?>
    <?php if ($doc['status'] === 'approved' && $canPublish): ?>
      <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/publish">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-primary btn-sm" type="submit">Publish</button>
      </form>
    <?php endif; ?>
    <div class="btn-group">
      <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/export?format=md">Markdown</a>
      <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/export?format=html">HTML</a>
      <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/export?format=txt">Text</a>
    </div>
    <?php if ($canEdit): ?>
      <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/archive" data-confirm="Archive this document?">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-danger btn-sm" type="submit">Archive</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div id="job-panel" class="card" style="display:none;margin-bottom:1rem"></div>

<div class="doc-toolbar">
  <button class="btn btn-secondary btn-sm" data-generate="draft" data-document="<?= (int)$doc['id'] ?>" data-brief="<?= (int)($doc['brief_id'] ?? 0) ?>">
    Generate draft from brief
  </button>
  <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/versions">Version history (<?= count($versions) ?>)</a>
</div>

<div class="editor-grid">
  <div class="editor-pane card">
    <label class="sr-only" for="doc-body">Markdown body</label>
    <textarea id="doc-body" class="input" data-doc-id="<?= (int)$doc['id'] ?>" data-doc-title="<?= e($doc['title']) ?>"
      <?= in_array($doc['status'], ['in_review','approved','published','archived'], true) ? 'readonly' : '' ?>><?= e($doc['body_md'] ?? '') ?></textarea>
  </div>
  <div class="preview-pane">
    <h2 style="font-size:1rem" class="muted">Preview (saved version)</h2>
    <?= Markdown::toHtml((string)$doc['body_md']) ?>
  </div>
</div>

<?php if ($reviews): ?>
<div class="card" style="margin-top:1rem">
  <h2>Review decisions</h2>
  <?php foreach ($reviews as $review): ?>
    <div class="review-note">
      <strong><?= e($review['reviewer_name'] ?? 'Reviewer') ?></strong>
      · <span class="badge <?= $review['decision'] === 'approved' ? 'approved' : 'changes_requested' ?>"><?= e($review['decision']) ?></span>
      <span class="muted small"><?= e($review['created_at']) ?></span>
      <?php if ($review['comment']): ?><p><?= e($review['comment']) ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script defer src="/assets/js/editor.js"></script>
