<div class="page-head"><h1>Workspaces</h1></div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Name</th><th>Owner</th><th>Plan</th><th>Credits</th><th>Status</th><th>Adjust</th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['name']) ?><div class="muted small"><?= e($row['slug']) ?></div></td>
        <td><?= e($row['owner_name'] ?? '') ?></td>
        <td><?= e($row['plan_name'] ?? '—') ?></td>
        <td><?= (int)$row['credit_balance'] ?></td>
        <td><span class="badge <?= $row['status'] === 'active' ? 'approved' : 'failed' ?>"><?= e($row['status']) ?></span></td>
        <td>
          <form method="post" action="/admin/workspaces/<?= (int)$row['id'] ?>" style="display:flex;gap:.4rem;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <select class="input btn-sm" name="plan_id">
              <option value="">—</option>
              <?php foreach ($plans as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (int)$row['plan_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <input class="input btn-sm" name="credit_adjust" type="number" style="width:90px" placeholder="±credits">
            <input class="input btn-sm" name="reason" placeholder="reason" style="width:140px">
            <button class="btn btn-secondary btn-sm" type="submit">Apply</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
