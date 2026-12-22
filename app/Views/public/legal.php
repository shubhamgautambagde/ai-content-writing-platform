<section class="legal-doc">
  <div class="notice-draft">
    <strong>Draft for owner review.</strong> This placeholder must be reviewed by qualified counsel before launch.
    It does not constitute a published policy.
  </div>
  <h1><?= e($pageTitle) ?></h1>
  <?php if (($docType ?? '') === 'privacy'): ?>
    <p class="muted">Recommended sections to complete: data collected (profile, workspace content, usage events),
      purpose and legal basis, storage and retention, cookies/sessions, third-party provider handling (AI API keys and
      brief content), user export and deletion, contacts for privacy requests.</p>
    <h3>What this platform stores today</h3>
    <ul>
      <li>Account profile: name, email, hashed password, timezone/locale preference.</li>
      <li>Workspace content: projects, briefs, documents, versions, brand voices, review decisions.</li>
      <li>Operational records: usage/credit events, audit log entries (no secrets), job metadata.</li>
      <li>Security records: login attempts and active session identifiers (hashed).</li>
    </ul>
  <?php else: ?>
    <p class="muted">Recommended sections to complete: permitted use, content ownership and licensing to the platform,
      service credits and availability, payment terms once a gateway is connected, acceptable use, liability limits,
      termination and deletion, governing law.</p>
    <h3>Notes for the owner</h3>
    <ul>
      <li>Generated content remains owned by the workspace that creates it.</li>
      <li>External AI providers process only what a workspace explicitly sends; connect them from Settings → Provider.</li>
      <li>No payment data is collected while the gateway is disabled.</li>
    </ul>
  <?php endif; ?>
</section>
