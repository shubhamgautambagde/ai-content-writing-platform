<section class="hero">
  <h1>Brief, draft, review and publish marketing content — in one workspace</h1>
  <p class="lead">Give your team a source-aware writing workflow: capture the brief, choose a brand voice,
    generate an outline and draft, then approve changes before publishing. Credits are tracked on every job.</p>
  <div class="hero-actions">
    <a class="btn btn-primary" href="/register">Start free</a>
    <a class="btn btn-secondary" href="/features">See how it works</a>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Built for the content workflow</h2>
    <div class="grid cols-3">
      <div class="card feature-card"><h3>Briefs first</h3><p class="muted">Audience, tone, format, keywords and source notes live next to every draft instead of scattered emails.</p></div>
      <div class="card feature-card"><h3>Brand voices</h3><p class="muted">Reusable tone rules, preferred phrasing and banned words keep every piece on message.</p></div>
      <div class="card feature-card"><h3>Outline &amp; draft jobs</h3><p class="muted">Generate structured outlines and first drafts. Local template mode works with no external key; connect an AI provider when ready.</p></div>
      <div class="card feature-card"><h3>Editorial review</h3><p class="muted">Submit for review, request changes, approve, then publish — approval is enforced before publishing.</p></div>
      <div class="card feature-card"><h3>Version history</h3><p class="muted">Every save creates a version. Compare and restore older drafts without losing history.</p></div>
      <div class="card feature-card"><h3>Credits &amp; plans</h3><p class="muted">Generation succeeds against a credit balance; usage events show exactly what was spent.</p></div>
    </div>
  </div>
</section>

<?php if (!empty($plans)): ?>
<section class="section">
  <div class="container">
    <h2 class="section-title">Simple plan credits</h2>
    <div class="grid cols-3">
      <?php foreach ($plans as $plan): ?>
        <div class="card pricing-card">
          <h3><?= e($plan['name']) ?></h3>
          <div class="price"><?= e($plan['currency_code']) ?> <?= e(number_format((float)$plan['price_amount'], 2)) ?></div>
          <div class="muted small"><?= (int)$plan['monthly_credits'] ?> generation credits / month</div>
          <p style="margin-top:.8rem"><a class="btn btn-secondary btn-sm" href="/register">Choose <?= e($plan['slug']) ?></a></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" style="text-align:center">
  <h2>Ready to organize your content queue?</h2>
  <p class="muted">Create a workspace, add a brief, and run your first outline job.</p>
  <a class="btn btn-primary" href="/register">Create your workspace</a>
</section>
