<div class="page-head"><h1>AI provider connection</h1></div>

<div class="card">
  <?php if ($configured): ?>
    <p><span class="badge approved">connected</span> Provider calls are enabled; masked key: <code><?= e($maskedKey) ?></code></p>
  <?php else: ?>
    <p><span class="badge failed">not connected</span> No provider key configured. Generation uses the <strong>local template assistant</strong>, which produces editable outlines/drafts without calling an external AI model.</p>
  <?php endif; ?>

  <form method="post" action="/app/settings/provider">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid two">
      <div class="field">
        <label for="provider_base_url">API base URL (https only)</label>
        <input class="input" id="provider_base_url" name="provider_base_url" value="<?= e($baseUrl) ?>" placeholder="https://api.openai.com/v1">
      </div>
      <div class="field">
        <label for="provider_model">Model</label>
        <input class="input" id="provider_model" name="provider_model" value="<?= e($model) ?>" placeholder="gpt-4o-mini">
      </div>
    </div>
    <div class="field">
      <label for="api_key">API key (write-only; stored encrypted, masked after save)</label>
      <input class="input" id="api_key" name="api_key" type="password" autocomplete="off" placeholder="Leave blank to keep the current key">
    </div>
    <div class="field checkbox-row">
      <input type="checkbox" id="provider_enabled" name="provider_enabled" value="1" <?= $enabled ? 'checked' : '' ?>>
      <label for="provider_enabled">Enable provider generation (local mode remains as fallback)</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save settings</button>
      <button class="btn btn-secondary" type="button" id="test-provider">Test connection</button>
      <button class="btn btn-danger" type="submit" name="action" value="revoke" data-confirm="Revoke the stored API key?">Revoke key</button>
    </div>
    <div id="provider-test-result" class="flash-list"></div>
  </form>
  <p class="muted small">Keys never appear in browser code, logs or API responses. Source notes in briefs are sent only as content when a provider job runs; verify facts before publishing.</p>
</div>
