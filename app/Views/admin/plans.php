<div class="page-head"><h1>Plans &amp; entitlements</h1></div>
<div class="table-wrap">
  <table class="table">
    <tr><th>Slug</th><th>Name</th><th>Credits</th><th>Price</th><th>Active</th><th></th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['slug']) ?></td>
        <td><?= e($row['name']) ?></td>
        <td><?= (int)$row['monthly_credits'] ?></td>
        <td><?= e($row['currency_code']) ?> <?= e(number_format((float)$row['price_amount'], 2)) ?></td>
        <td><?= (int)$row['is_active'] ? 'yes' : 'no' ?></td>
        <td>
          <form method="post" action="/admin/plans/<?= (int)$row['id'] ?>" style="display:flex;gap:.4rem;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input class="input btn-sm" name="name" value="<?= e($row['name']) ?>">
            <input class="input btn-sm" name="monthly_credits" type="number" value="<?= (int)$row['monthly_credits'] ?>" style="width:90px">
            <input class="input btn-sm" name="price_amount" value="<?= e((string)$row['price_amount']) ?>" style="width:90px">
            <label class="small"><input type="checkbox" name="is_active" value="1" <?= (int)$row['is_active'] ? 'checked' : '' ?>> active</label>
            <button class="btn btn-secondary btn-sm" type="submit">Save</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<div class="card" style="margin-top:1rem;max-width:760px">
  <h2>New plan</h2>
  <form method="post" action="/admin/plans">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid two">
      <div class="field"><label>Slug</label><input class="input" name="slug" required></div>
      <div class="field"><label>Name</label><input class="input" name="name" required></div>
      <div class="field"><label>Monthly credits</label><input class="input" name="monthly_credits" type="number" value="0"></div>
      <div class="field"><label>Price</label><input class="input" name="price_amount" value="0.00"></div>
    </div>
    <div class="field"><label>Features (one per line)</label><textarea class="input" name="features_json"></textarea></div>
    <button class="btn btn-primary" type="submit">Create plan</button>
  </form>
</div>
