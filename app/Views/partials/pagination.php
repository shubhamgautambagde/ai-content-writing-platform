<?php
/** @var array $pager; @var array $queryPreserve optional */
$pager = $pager ?? ['total' => 0, 'pages' => 1, 'page' => 1];
$queryPreserve = $queryPreserve ?? [];
if (($pager['pages'] ?? 1) <= 1) { return; }
?>
<nav class="pager" aria-label="Pagination">
  <?php for ($i = 1; $i <= $pager['pages']; $i++):
    $qs = array_merge($queryPreserve, ['page' => $i]);
    $url = '?' . http_build_query($qs); ?>
    <?php if ($i === $pager['page']): ?>
      <span class="current" aria-current="page"><?= (int)$i ?></span>
    <?php else: ?>
      <a href="<?= e($url) ?>"><?= (int)$i ?></a>
    <?php endif; ?>
  <?php endfor; ?>
</nav>
