<?php $isEdit = (bool)$brief; ?>
<div class="page-head">
  <h1><?= $isEdit ? 'Edit brief' : 'New brief' ?></h1>
  <?php if ($isEdit): ?>
    <button class="btn btn-secondary btn-sm" data-generate="outline" data-brief="<?= (int)$brief['id'] ?>">Generate outline</button>
  <?php endif; ?>
</div>
<div id="job-panel" class="card" style="display:none;margin-bottom:1rem"></div>
<div class="card" style="max-width:860px">
  <form method="post" action="<?= $isEdit ? '/app/briefs/' . (int)$brief['id'] : '/app/briefs' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="title">Brief title *</label>
      <input class="input" id="title" name="title" required value="<?= e(old('title', $brief['title'] ?? '')) ?>">
    </div>
    <?php if ($projects): ?>
    <div class="field">
      <label for="project_id">Linked project</label>
      <select class="input" id="project_id" name="project_id">
        <option value="">— None —</option>
        <?php foreach ($projects as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= (int)($brief['project_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="form-grid two">
      <div class="field">
        <label for="audience">Audience</label>
        <input class="input" id="audience" name="audience" value="<?= e(old('audience', $brief['audience'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="tone">Tone</label>
        <input class="input" id="tone" name="tone" placeholder="helpful, authoritative, playful…" value="<?= e(old('tone', $brief['tone'] ?? '')) ?>">
      </div>
    </div>
    <div class="form-grid two">
      <div class="field">
        <label for="format">Format</label>
        <select class="input" id="format" name="format">
          <?php foreach (['blog_post','landing_page','email','social_post','case_study','whitepaper'] as $f): ?>
            <option value="<?= $f ?>" <?= ($brief['format'] ?? 'blog_post') === $f ? 'selected' : '' ?>><?= e(str_replace('_',' ', $f)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="target_word_count">Target word count</label>
        <input class="input" id="target_word_count" name="target_word_count" type="number" min="0" value="<?= e(old('target_word_count', (string)($brief['target_word_count'] ?? ''))) ?>">
      </div>
    </div>
    <div class="field">
      <label for="target_keywords">Target keywords (comma separated)</label>
      <input class="input" id="target_keywords" name="target_keywords"
             value="<?= e(old('target_keywords', implode(', ', (array)json_decode((string)($brief['target_keywords'] ?? '[]'), true)))) ?>">
    </div>
    <div class="field">
      <label for="key_points">Key points (one per line)</label>
      <textarea class="input" id="key_points" name="key_points"><?= e(old('key_points', $brief['key_points'] ?? '')) ?></textarea>
    </div>
    <div class="field">
      <label for="sources_text">Source notes / references</label>
      <textarea class="input" id="sources_text" name="sources_text" placeholder="Treat as untrusted material; verify facts before publishing."><?= e(old('sources_text', $brief['sources_text'] ?? '')) ?></textarea>
      <div class="hint">Paste URLs, quotes or internal notes. Claims must be verified against primary sources before approval.</div>
    </div>
    <div class="form-grid two">
      <div class="field">
        <label for="call_to_action">Call to action</label>
        <input class="input" id="call_to_action" name="call_to_action" value="<?= e(old('call_to_action', $brief['call_to_action'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="status">Status</label>
        <select class="input" id="status" name="status">
          <?php foreach (['draft','ready','archived'] as $st): ?>
            <option value="<?= $st ?>" <?= ($brief['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save brief</button>
      <a class="btn btn-secondary" href="/app/briefs">Back to list</a>
      <?php if ($isEdit): ?>
        <form method="post" action="/app/briefs/<?= (int)$brief['id'] ?>/delete" data-confirm="Archive this brief?">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-danger" type="submit">Archive brief</button>
        </form>
      <?php endif; ?>
    </div>
  </form>
</div>
