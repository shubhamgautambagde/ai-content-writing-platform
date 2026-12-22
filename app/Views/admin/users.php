<div class="page-head"><h1>Users</h1></div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Name</th><th>Email</th><th>Status</th><th>Platform role</th><th>Last login</th><th></th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['full_name']) ?></td>
        <td><?= e($row['email']) ?></td>
        <td><span class="badge <?= $row['status'] === 'active' ? 'approved' : 'failed' ?>"><?= e($row['status']) ?></span></td>
        <td><?= e($row['global_role'] ?: 'member') ?></td>
        <td><?= e($row['last_login_at'] ?? 'never') ?></td>
        <td>
          <form method="post" action="/admin/users/<?= (int)$row['id'] ?>" style="display:flex;gap:.4rem;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <select class="input btn-sm" name="status">
              <option value="active" <?= $row['status'] === 'active' ? 'selected' : '' ?>>active</option>
              <option value="suspended" <?= $row['status'] === 'suspended' ? 'selected' : '' ?>>suspended</option>
            </select>
            <select class="input btn-sm" name="global_role">
              <option value="">member</option>
              <option value="super_admin" <?= ($row['global_role'] ?? '') === 'super_admin' ? 'selected' : '' ?>>super_admin</option>
            </select>
            <button class="btn btn-secondary btn-sm" type="submit">Save</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
