<section class="section" style="max-width:780px">
  <h1 class="section-title">Frequently asked questions</h1>
  <?php foreach ($faq as $item): ?>
    <div class="card faq-item">
      <h3><?= e($item['q']) ?></h3>
      <p class="muted"><?= e($item['a']) ?></p>
    </div>
  <?php endforeach; ?>
</section>
