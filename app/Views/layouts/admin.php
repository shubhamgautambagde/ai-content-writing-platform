<?php
/** @var string $content */
use App\Services\Config;

$siteName = (string)Config::get('app.name', 'Admin');
$nav = [
    '/admin' => 'Overview',
    '/admin/users' => 'Users',
    '/admin/workspaces' => 'Workspaces',
    '/admin/plans' => 'Plans',
    '/admin/jobs' => 'Jobs',
    '/admin/audit' => 'Audit log',
    '/admin/settings' => 'Settings',
    '/admin/system' => 'System',
];
$pathOnly = strtok((string)($_SERVER['REQUEST_URI'] ?? '/admin'), '?');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(trim(($pageTitle ?? '') . ' · Admin · ' . $siteName, '· ')) ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="brand" href="/admin" style="color:#fff">Admin</a>
    <nav aria-label="Admin">
      <?php foreach ($nav as $href => $label): ?>
        <a href="<?= e($href) ?>" <?= $pathOnly === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="/app/dashboard">← Back to workspace</a>
    </nav>
  </aside>
  <div class="admin-main">
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?= $content ?>
  </div>
</div>
<script defer src="/assets/js/app.js"></script>
</body>
</html>
