/* Editor helpers: live word count and autosave through the JSON API. */
(function () {
  'use strict';
  const ta = document.getElementById('doc-body');
  if (!ta) return;

  const wc = document.getElementById('word-count');
  function refreshCount() {
    if (!wc) return;
    wc.textContent = ta.value.trim().split(/\s+/).filter(Boolean).length;
  }
  ta.addEventListener('input', refreshCount);
  refreshCount();

  const saveBtn = document.getElementById('save-btn');
  if (!saveBtn) return;
  saveBtn.addEventListener('click', async function () {
    saveBtn.disabled = true;
    const original = saveBtn.textContent;
    saveBtn.textContent = 'Saving…';
    const headers = {
      'Content-Type': 'application/json',
      'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content || ''
    };
    try {
      const res = await fetch('/api/documents/' + ta.dataset.docId + '/save', {
        method: 'POST',
        headers: headers,
        body: JSON.stringify({
          title: ta.dataset.docTitle || 'Untitled document',
          body_md: ta.value,
          change_note: 'Manual save from editor'
        })
      });
      const data = await res.json();
      if (data.ok) {
        saveBtn.textContent = 'Saved v' + data.data.version_no;
        setTimeout(function () { saveBtn.textContent = original; saveBtn.disabled = false; }, 1800);
      } else {
        alert((data.error && data.error.message) || 'Save failed.');
        saveBtn.textContent = original;
        saveBtn.disabled = false;
      }
    } catch (e) {
      alert('Network error while saving the document.');
      saveBtn.textContent = original;
      saveBtn.disabled = false;
    }
  });
})();
