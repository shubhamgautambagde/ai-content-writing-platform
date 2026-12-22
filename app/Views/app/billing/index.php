<div class="page-head"><h1>Billing &amp; credits</h1></div>
<div class="grid cols-3">
  <div class="card">
    <div class="stat-label">Current plan</div>
    <div class="stat"><?= e($workspace['plan_name'] ?? 'Free') ?></div>
  </div>
  <div class="card">
    <div class="stat-label">Credits available</div>
    <div class="stat"><?= (int)($workspace['credit_balance'] ?? 0) ?></div>
  </div>
  <div class="card">
    <div class="stat-label">Monthly allowance</div>
    <div class="stat"><?= (int)($subscription['monthly_credits'] ?? 0) ?></div>
  </div>
</div>

<div class="notice-draft" style="margin-top:1rem">
  No payment gateway is connected in this build. Plan changes below are recorded as manual subscriptions;
  no card data is collected and no payment success is simulated.
</div>

<div class="grid cols-3" style="margin-top:1rem">
  <?php foreach ($plans as $plan): ?>
    <div class="card pricing-card">
      <h3><?= e($plan['name']) ?></h3>
      <div class="price"><?= e($plan['currency_code']) ?> <?= e(number_format((float)$plan['price_amount'], 2)) ?></div>
      <div class="muted small"><?= (int)$plan['monthly_credits'] ?> credits / month</div>
      <?php if ($subscription && (int)$subscription['plan_id'] === (int)$plan['id']): ?>
        <p><span class="badge approved">current plan</span></p>
      <?php else: ?>
        <form method="post" action="/app/billing/plan" style="margin-top:.8rem">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
          <button class="btn btn-secondary btn-sm" type="submit">Switch plan</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="card" style="margin-top:1rem">
  <h2>Usage history</h2>
  <table class="table">
    <tr><th>Event</th><th>Credits</th><th>Note</th><th>When</th></tr>
    <?php foreach ($usage['rows'] as $event): ?>
      <tr>
        <td><?= e($event['event_type']) ?></td>
        <td><?= (int)$event['credits_delta'] > 0 ? '+' : '' ?><?= (int)$event['credits_delta'] ?></td>
        <td><?= e($event['note'] ?? '') ?></td>
        <td><?= e($event['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</div>
