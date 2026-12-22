<div class="auth-box card">
  <h1>Reset password</h1>
  <p class="muted small">Enter your email and we will send a reset link (valid for 60 minutes).</p>
  <form method="post" action="/forgot-password">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label for="email">Email</label>
      <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>">
    </div>
    <button class="btn btn-primary" type="submit">Send reset link</button>
  </form>
  <p class="small" style="margin-top:1rem"><a href="/login">Back to login</a></p>
</div>
