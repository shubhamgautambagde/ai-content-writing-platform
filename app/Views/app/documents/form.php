<div class="page-head"><h1>New document</h1></div>
<div class="card" style="max-width:860px">
  <form method="post" action="/app/documents">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="title">Title *</label>
      <input class="input" id="title" name="title" required value="<?= e(old('title')) ?>">
    </div>
    <div class="form-grid two">
      <div class="field">
        <label for="brief_id">Source brief</label>
        <select class="input" id="brief_id" name="brief_id">
          <option value="">— None —</option>
          <?php foreach ($briefs as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= (int)($prefill['brief_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="brand_voice_id">Brand voice</label>
        <select class="input" id="brand_voice_id" name="brand_voice_id">
          <option value="">— None —</option>
          <?php foreach ($voices as $v): ?>
            <option value="<?= (int)$v['id'] ?>" <?= (int)($prefill['voice_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field">
      <label for="project_id">Project</label>
      <select class="input" id="project_id" name="project_id">
        <option value="">— None —</option>
        <?php foreach ($projects as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="body_md">Markdown content</label>
      <textarea class="input" id="body_md" name="body_md" style="min-height:240px"><?= e($prefill['outline'] ?? '') ?></textarea>
      <div class="hint">Outline text can be pasted here; it becomes version 1 of the document.</div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Create document</button>
      <a class="btn btn-secondary" href="/app/documents">Cancel</a>
    </div>
  </form>
</div>
