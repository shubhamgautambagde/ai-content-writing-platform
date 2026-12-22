<div class="page-head"><h1>Profile settings</h1></div>
<div class="grid cols-2">
  <div class="card">
    <h2>Profile</h2>
    <form method="post" action="/app/settings/profile">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="full_name">Full name</label>
        <input class="input" id="full_name" name="full_name" required value="<?= e($authUser['full_name'] ?? '') ?>">
      </div>
      <div class="form-grid two">
        <div class="field">
          <label for="locale">Locale</label>
          <select class="input" id="locale" name="locale">
            <?php foreach (['en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français', 'es' => 'Español'] as $code => $label): ?>
              <option value="<?= $code ?>" <?= ($authUser['locale'] ?? 'en') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="timezone">Timezone</label>
          <select class="input" id="timezone" name="timezone">
            <?php foreach (['UTC','Europe/Berlin','Europe/London','America/New_York','America/Los_Angeles','Asia/Kolkata','Asia/Singapore','Australia/Sydney'] as $tz): ?>
              <option value="<?= $tz ?>" <?= ($authUser['timezone'] ?? 'UTC') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
  </div>
  <div class="card">
    <h2>Change password</h2>
    <form method="post" action="/app/settings/password">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="current_password">Current password</label>
        <input class="input" id="current_password" name="current_password" type="password" required autocomplete="current-password">
      </div>
      <div class="field">
        <label for="password">New password</label>
        <input class="input" id="password" name="password" type="password" required autocomplete="new-password">
        <div class="hint">At least 12 characters with a letter and a digit.</div>
      </div>
      <div class="field">
        <label for="password_confirm">Confirm new password</label>
        <input class="input" id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">
      </div>
      <button class="btn btn-primary" type="submit">Update password</button>
    </form>
  </div>
</div>
