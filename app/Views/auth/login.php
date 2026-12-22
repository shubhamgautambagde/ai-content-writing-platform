<div class="auth-box card">
  <h1>Log in</h1>
  <p class="muted small">Access your workspace dashboard.</p>
  <form method="post" action="/login">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="email">Email</label>
      <input class="input" id="email" name="email" type="email" required autofocus value="<?= e(old('email')) ?>">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary" type="submit">Log in</button>
  </form>
  <p class="small" style="margin-top:1rem">
    <a href="/forgot-password">Forgot password?</a> · <a href="/register">Create an account</a>
  </p>
</div>
