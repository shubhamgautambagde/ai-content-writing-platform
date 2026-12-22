<?php $isEdit = (bool)$voice; ?>
<div class="page-head"><h1><?= $isEdit ? 'Edit brand voice' : 'New brand voice' ?></h1></div>
<div class="card" style="max-width:760px">
  <form method="post" action="<?= $isEdit ? '/app/brand-voices/' . (int)$voice['id'] : '/app/brand-voices' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="name">Name *</label>
      <input class="input" id="name" name="name" required value="<?= e(old('name', $voice['name'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="description">Description</label>
      <input class="input" id="description" name="description" value="<?= e(old('description', $voice['description'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="tone_rules">Tone rules</label>
      <textarea class="input" id="tone_rules" name="tone_rules" placeholder="e.g. Plain sentences; warm but factual; avoid superlatives."><?= e(old('tone_rules', $voice['tone_rules'] ?? '')) ?></textarea>
    </div>
    <div class="form-grid two">
      <div class="field">
        <label for="do_say">Prefer to say</label>
        <textarea class="input" id="do_say" name="do_say"><?= e(old('do_say', $voice['do_say'] ?? '')) ?></textarea>
      </div>
      <div class="field">
        <label for="dont_say">Avoid saying</label>
        <textarea class="input" id="dont_say" name="dont_say"><?= e(old('dont_say', $voice['dont_say'] ?? '')) ?></textarea>
      </div>
    </div>
    <div class="field">
      <label for="banned_terms">Banned terms (comma separated)</label>
      <input class="input" id="banned_terms" name="banned_terms"
             value="<?= e(old('banned_terms', implode(', ', (array)json_decode((string)($voice['banned_terms'] ?? '[]'), true)))) ?>">
    </div>
    <div class="field">
      <label for="sample_text">Sample passage</label>
      <textarea class="input" id="sample_text" name="sample_text"><?= e(old('sample_text', $voice['sample_text'] ?? '')) ?></textarea>
    </div>
    <div class="field checkbox-row">
      <input type="checkbox" id="is_default" name="is_default" value="1" <?= !empty($voice['is_default']) ? 'checked' : '' ?>>
      <label for="is_default">Use as default voice for this workspace</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save voice</button>
      <a class="btn btn-secondary" href="/app/brand-voices">Cancel</a>
    </div>
  </form>
</div>
