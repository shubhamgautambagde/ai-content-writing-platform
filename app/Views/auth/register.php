<div class="auth-box card">
  <h1>Create account</h1>
  <p class="muted small">Your first workspace and free credits are created automatically.</p>
  <form method="post" action="/register">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="full_name">Full name</label>
      <input class="input" id="full_name" name="full_name" required value="<?= e(old('full_name')) ?>">
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input class="input" id="password" name="password" type="password" required autocomplete="new-password">
      <div class="hint">At least 12 characters with a letter and a digit.</div>
    </div>
    <div class="field">
      <label for="password_confirm">Confirm password</label>
      <input class="input" id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary" type="submit">Create workspace</button>
  </form>
  <p class="small" style="margin-top:1rem"><a href="/login">Already registered? Log in</a></p>
</div>
