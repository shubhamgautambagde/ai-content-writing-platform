<?php
/** @var string $content */
use App\Services\Config;
use App\Models\NotificationRepo;

$siteName = (string)Config::get('app.name', 'Workspace');
$unread = isset($authUser) && $authUser ? NotificationRepo::unreadCount((int)$authUser['id']) : 0;
$ws = $authWorkspace ?? null;
$nav = [
    '/app/dashboard' => 'Dashboard',
    '/app/projects' => 'Projects',
    '/app/briefs' => 'Briefs',
    '/app/documents' => 'Documents',
    '/app/brand-voices' => 'Brand voices',
    '/app/presets' => 'Presets',
    '/app/reviews' => 'Reviews',
    '/app/jobs' => 'Jobs',
    '/app/billing' => 'Billing',
    '/app/settings/profile' => 'Settings',
];
$currentPath = $_SERVER['REQUEST_URI'] ?? '/app/dashboard';
$pathOnly = strtok($currentPath, '?');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(trim(($pageTitle ?? '') . ' · ' . $siteName, '· ')) ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="app-sidebar">
    <a class="brand" href="/app/dashboard"><?= e($siteName) ?></a>
    <nav aria-label="Workspace">
      <?php foreach ($nav as $href => $label): ?>
        <a href="<?= e($href) ?>" <?= $pathOnly === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="side-section">Account</div>
      <a href="/app/notifications">Notifications<?php if ($unread > 0): ?> (<?= (int)$unread ?>)<?php endif; ?></a>
      <?php if (!empty($authUser['global_role']) && $authUser['global_role'] === 'super_admin'): ?>
        <a href="/admin">Admin area</a>
      <?php endif; ?>
      <form method="post" action="/logout">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-ghost btn-sm" type="submit" style="margin-top:.5rem">Log out</button>
      </form>
    </nav>
  </aside>
  <div class="app-main">
    <div class="app-topbar">
      <div>
        <strong><?= e((string)($ws['name'] ?? 'Workspace')) ?></strong>
        <span class="muted small"> · <?= e((string)($ws['plan_name'] ?? 'Free plan')) ?></span>
      </div>
      <div class="credit-meter" title="Generation credits available">
        Credits: <strong><?= (int)($ws['credit_balance'] ?? 0) ?></strong>
      </div>
    </div>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?= $content ?>
  </div>
</div>
<script defer src="/assets/js/app.js"></script>
<?php if (!empty($pageScript)): ?><script defer src="/assets/js/<?= e($pageScript) ?>"></script><?php endif; ?>
</body>
</html>
