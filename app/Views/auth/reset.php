<div class="auth-box card">
  <h1>Choose a new password</h1>
  <form method="post" action="/reset-password">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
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
