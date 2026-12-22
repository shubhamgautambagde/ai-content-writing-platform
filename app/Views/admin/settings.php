<div class="page-head"><h1>Global settings</h1></div>
<div class="card" style="max-width:760px">
  <form method="post" action="/admin/settings">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field"><label>Site name</label><input class="input" name="site_name" value="<?= e($values['site_name'] ?? '') ?>"></div>
    <div class="field"><label>Tagline</label><input class="input" name="tagline" value="<?= e($values['tagline'] ?? '') ?>"></div>
    <div class="form-grid two">
      <div class="field"><label>Support email</label><input class="input" name="support_email" value="<?= e($values['support_email'] ?? '') ?>"></div>
      <div class="field"><label>Brand color (hex)</label><input class="input" name="brand_color" value="<?= e($values['brand_color'] ?? '') ?>"></div>
    </div>
    <div class="field"><label>Default plan slug</label><input class="input" name="default_plan_slug" value="<?= e($values['default_plan_slug'] ?? 'free') ?>"></div>
    <div class="field checkbox-row">
      <input type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" <?= !empty($values['maintenance_mode']) && $values['maintenance_mode'] !== '0' ? 'checked' : '' ?>>
      <label for="maintenance_mode">Maintenance mode (blocks non-admin access when implemented by host config)</label>
    </div>
    <button class="btn btn-primary" type="submit">Save settings</button>
  </form>
</div>
