<div class="page-head">
  <h1>Version history — <?= e($doc['title']) ?></h1>
  <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>">Back to editor</a>
</div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Version</th><th>Note</th><th>Author</th><th>Created</th><th></th></tr>
    <?php if (!$versions): ?><tr><td><div class="empty-state">No versions saved yet.</div></td></tr><?php endif; ?>
    <?php foreach ($versions as $v): ?>
      <tr>
        <td>v<?= (int)$v['version_no'] ?></td>
        <td><?= e($v['change_note'] ?? '') ?></td>
        <td><?= e($v['author_name'] ?? '') ?></td>
        <td><?= e($v['created_at']) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-secondary btn-sm" href="/app/documents/<?= (int)$doc['id'] ?>/versions/<?= (int)$v['version_no'] ?>">View</a>
          <?php if (in_array($doc['status'], ['draft','changes_requested'], true)): ?>
            <form method="post" action="/app/documents/<?= (int)$doc['id'] ?>/versions/<?= (int)$v['version_no'] ?>/restore" style="display:inline" data-confirm="Restore this version as a new revision?">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <button class="btn btn-secondary btn-sm" type="submit">Restore</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
