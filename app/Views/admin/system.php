<div class="page-head"><h1>System status</h1></div>
<div class="grid cols-2">
  <div class="card">
    <h2>Runtime</h2>
    <dl class="kv">
      <dt>PHP version</dt><dd><?= e($phpVersion) ?> (production target: 8.3+)</dd>
      <dt>SAPI</dt><dd><?= e($serverApi) ?></dd>
      <dt>Debug mode</dt><dd><?= $debug ? '<span class="error-text">ON — disable in production</span>' : 'off (safe)' ?></dd>
      <dt>Storage writable</dt><dd><?= $storageWritable ? 'yes' : '<span class="error-text">no</span>' ?></dd>
      <dt>Workspaces with provider configured</dt><dd><?= (int)$providerConnected ?></dd>
    </dl>
  </div>
  <div class="card">
    <h2>Required PHP extensions</h2>
    <table class="table">
      <?php foreach ($extensions as $ext => $loaded): ?>
        <tr><td><?= e($ext) ?></td><td><?= $loaded ? '<span class="badge approved">loaded</span>' : '<span class="badge failed">missing</span>' ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<div class="card" style="margin-top:1rem">
  <h2>Queue health</h2>
  <table class="table">
    <?php foreach ($jobCounts as $st => $c): ?><tr><td><?= e($st) ?></td><td><?= (int)$c ?></td></tr><?php endforeach; ?>
  </table>
</div>
