<?php $isEdit = (bool)$project; ?>
<div class="page-head"><h1><?= $isEdit ? 'Edit project' : 'New project' ?></h1></div>
<div class="card" style="max-width:760px">
  <form method="post" action="<?= $isEdit ? '/app/projects/' . (int)$project['id'] : '/app/projects' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="title">Title *</label>
      <input class="input" id="title" name="title" required value="<?= e(old('title', $project['title'] ?? '')) ?>">
    </div>
    <div class="form-grid two">
      <div class="field">
        <label for="audience">Audience</label>
        <input class="input" id="audience" name="audience" value="<?= e(old('audience', $project['audience'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="tone">Tone</label>
        <input class="input" id="tone" name="tone" placeholder="e.g. helpful, authoritative" value="<?= e(old('tone', $project['tone'] ?? '')) ?>">
      </div>
    </div>
    <div class="field">
      <label for="format">Format</label>
      <select class="input" id="format" name="format">
        <?php foreach (['blog_post','landing_page','email','social_post','case_study','whitepaper'] as $f): ?>
          <option value="<?= $f ?>" <?= ($project['format'] ?? '') === $f ? 'selected' : '' ?>><?= e(str_replace('_',' ', $f)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="summary">Summary</label>
      <textarea class="input" id="summary" name="summary"><?= e(old('summary', $project['summary'] ?? '')) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save project</button>
      <a class="btn btn-secondary" href="/app/projects">Cancel</a>
    </div>
  </form>
</div>
