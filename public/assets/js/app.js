/* Global progressive enhancement: nav, confirms, generation jobs, provider test. Vanilla ES6. */
(function () {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function apiPost(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
      body: JSON.stringify(body || {})
    }).then(async (res) => ({ status: res.status, body: await res.json().catch(() => ({ ok: false })) }));
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  // Mobile navigation
  const toggle = document.querySelector('[data-toggle="mobile-nav"]');
  if (toggle) {
    toggle.addEventListener('click', function () {
      const nav = document.getElementById('mobile-nav');
      if (!nav) return;
      nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', nav.classList.contains('open') ? 'true' : 'false');
    });
  }

  // Confirmation for irreversible forms
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
        event.preventDefault();
      }
    });
  });

  // Auto-dismiss flash messages
  document.querySelectorAll('.flash').forEach(function (el) {
    setTimeout(function () { el.style.opacity = '.55'; }, 6000);
  });

  // Generation job buttons (outline / draft)
  const panel = document.getElementById('job-panel');
  function showPanel(html) {
    if (!panel) return;
    panel.style.display = 'block';
    panel.innerHTML = html;
  }

  document.querySelectorAll('[data-generate]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const kind = btn.dataset.generate;
      btn.disabled = true;
      const original = btn.textContent;
      btn.textContent = 'Working…';
      try {
        const payload = {};
        if (kind === 'outline') payload.brief_id = Number(btn.dataset.brief);
        if (kind === 'draft') {
          payload.document_id = Number(btn.dataset.document);
          if (btn.dataset.brief) payload.brief_id = Number(btn.dataset.brief);
        }
        const endpoint = kind === 'outline' ? '/api/generate/outline' : '/api/generate/draft';
        const { body } = await apiPost(endpoint, payload);
        if (body.ok && body.data) {
          const job = body.data;
          let html = '<h3>Job #' + job.id + ' — ' + escapeHtml(job.type) + ' (' + escapeHtml(job.provider) + ')' +
            ' <span class="badge ' + escapeHtml(job.status) + '">' + escapeHtml(job.status) + '</span></h3>';
          if (job.output && job.output.content) {
            html += '<pre style="white-space:pre-wrap;max-height:280px;overflow:auto">' + escapeHtml(job.output.content) + '</pre>';
            if (kind === 'outline') {
              const url = '/app/documents/new?brief_id=' + encodeURIComponent(payload.brief_id) +
                '&outline=' + encodeURIComponent(job.output.content);
              html += '<p><a class="btn btn-primary btn-sm" href="' + url + '">Create document from this outline</a></p>';
            }
          }
          if (job.error_message) html += '<p class="error-text">' + escapeHtml(job.error_message) + '</p>';
          html += '<p class="muted small">Credits charged: ' + job.credits_charged + (job.provider === 'local_template'
            ? ' · local template assistant (not an AI provider result)' : '') + '</p>';
          showPanel(html);
        } else {
          showPanel('<p class="error-text">' + escapeHtml((body.error && body.error.message) || 'Request failed.') + '</p>');
        }
      } catch (e) {
        showPanel('<p class="error-text">Network error reaching the server.</p>');
      } finally {
        btn.disabled = false;
        btn.textContent = original;
      }
    });
  });

  // Provider connection test (never sends the key back to the page)
  const testBtn = document.getElementById('test-provider');
  if (testBtn) {
    testBtn.addEventListener('click', async function () {
      const result = document.getElementById('provider-test-result');
      const payload = {
        base_url: document.getElementById('provider_base_url').value.trim(),
        model: document.getElementById('provider_model').value.trim(),
        api_key: document.getElementById('api_key').value.trim() || undefined
      };
      testBtn.disabled = true;
      testBtn.textContent = 'Testing…';
      const { body } = await apiPost('/api/provider/test', payload);
      testBtn.disabled = false;
      testBtn.textContent = 'Test connection';
      if (body.ok && body.data) {
        const d = body.data;
        result.innerHTML = '<div class="flash ' + (d.reachable ? 'success' : 'error') + '">' +
          (d.reachable ? 'Reachable' : 'Not reachable') + ' — ' + escapeHtml(d.detail) +
          ' (' + d.latency_ms + ' ms)</div>';
      } else {
        result.innerHTML = '<div class="flash error">' + escapeHtml((body.error && body.error.message) || 'Test failed.') + '</div>';
      }
    });
  }
})();
