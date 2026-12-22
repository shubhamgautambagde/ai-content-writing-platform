<section class="section" style="max-width:640px">
  <h1>Contact us</h1>
  <p class="muted">Questions about plans, onboarding or the workflow? Send a note and the operator replies by email.</p>
  <div class="card">
    <form method="post" action="/contact" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="name">Name</label>
        <input class="input" id="name" name="name" required value="<?= e(old('name')) ?>">
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>">
      </div>
      <div class="field">
        <label for="subject">Subject</label>
        <input class="input" id="subject" name="subject" required value="<?= e(old('subject')) ?>">
      </div>
      <div class="field">
        <label for="body">Message</label>
        <textarea class="input" id="body" name="body" required><?= e(old('body')) ?></textarea>
      </div>
      <button class="btn btn-primary" type="submit">Send message</button>
    </form>
  </div>
</section>
