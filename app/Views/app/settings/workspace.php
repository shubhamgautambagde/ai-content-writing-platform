<div class="page-head"><h1>Workspace settings</h1></div>
<div class="card">
  <h2>Workspace profile</h2>
  <form method="post" action="/app/settings/workspace">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid two">
      <div class="field">
        <label for="name">Workspace name</label>
        <input class="input" id="name" name="name" required value="<?= e($workspace['name'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="brand_color">Brand color (hex)</label>
        <input class="input" id="brand_color" name="brand_color" value="<?= e($workspace['brand_color'] ?? '') ?>" placeholder="#2457d6">
      </div>
    </div>
    <div class="field">
      <label for="support_email">Support contact email</label>
      <input class="input" id="support_email" name="support_email" value="<?= e($workspace['support_email'] ?? '') ?>">
    </div>
    <button class="btn btn-primary" type="submit">Save workspace</button>
  </form>
</div>

<div class="card" style="margin-top:1rem">
  <h2>Members (<?= count($members) ?>)</h2>
  <table class="table">
    <tr><th>Name</th><th>Email</th><th>Role</th></tr>
    <?php foreach ($members as $m): ?>
      <tr><td><?= e($m['full_name']) ?></td><td><?= e($m['email']) ?></td><td><?= e($m['role_label']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <form method="post" action="/app/settings/workspace" style="margin-top:1rem;max-width:560px">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <h3>Add or update member</h3>
    <div class="form-grid two">
      <div class="field">
        <label for="member_email">Member email (must already have an account)</label>
        <input class="input" id="member_email" name="member_email" type="email">
      </div>
      <div class="field">
        <label for="member_role">Role</label>
        <select class="input" id="member_role" name="member_role">
          <?php foreach ($roles as $roleName => $label): ?>
            <option value="<?= $roleName ?>"><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="btn btn-primary" type="submit">Save member</button>
  </form>
</div>
