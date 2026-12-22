<section class="section">
  <h1 class="section-title">Pricing</h1>
  <p class="muted" style="text-align:center;max-width:640px;margin:0 auto 1.5rem">
    Plans define monthly generation credit allowances. Prices, currencies and features are configurable by the operator.
    Live card capture is not active in this build; plan changes are recorded manually until a verified gateway is connected.
  </p>
  <div class="grid cols-3">
    <?php foreach ($plans as $plan):
      $features = json_decode((string)($plan['features_json'] ?? '[]'), true) ?: []; ?>
      <div class="card pricing-card">
        <h3><?= e($plan['name']) ?></h3>
        <div class="price"><?= e($plan['currency_code']) ?> <?= e(number_format((float)$plan['price_amount'], 2)) ?></div>
        <div class="muted small"><?= (int)$plan['monthly_credits'] ?> credits / month</div>
        <?php if ($features): ?>
          <ul>
            <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <p><a class="btn btn-primary" href="/register">Get started</a></p>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="muted small" style="text-align:center;margin-top:1.5rem">
    Credit costs: outline 1 · draft 2 · rewrite 1. Failed jobs charge nothing.
  </p>
</section>
