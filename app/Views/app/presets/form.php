<?php $isEdit = (bool)$preset; ?>
<div class="page-head"><h1><?= $isEdit ? 'Edit preset' : 'New preset' ?></h1></div>
<div class="card" style="max-width:760px">
  <form method="post" action="<?= $isEdit ? '/app/presets/' . (int)$preset['id'] : '/app/presets' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="name">Name *</label>
      <input class="input" id="name" name="name" required value="<?= e(old('name', $preset['name'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="category">Category</label>
      <select class="input" id="category" name="category">
        <?php foreach (['outline','draft','rewrite','social'] as $c): ?>
          <option value="<?= $c ?>" <?= ($preset['category'] ?? 'outline') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="description">Description</label>
      <input class="input" id="description" name="description" value="<?= e(old('description', $preset['description'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="prompt_template">Prompt template *</label>
      <textarea class="input" id="prompt_template" name="prompt_template" required style="min-height:180px"><?= e(old('prompt_template', $preset['prompt_template'] ?? '')) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save preset</button>
      <a class="btn btn-secondary" href="/app/presets">Cancel</a>
    </div>
  </form>
</div>
