<?php
/** @var string $content */
use App\Services\Config;
use App\Services\Http;

$siteName = (string)Config::get('app.name', 'Content Platform');
$path = Http::path();
$isPrivate = str_starts_with($path, '/app') || in_array($path, ['/login', '/register', '/forgot-password', '/reset-password'], true);
$robots = $isPrivate ? 'noindex,nofollow' : 'index,follow';
$currentUser = $authUser ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(trim(($pageTitle ?? '') . ' · ' . $siteName, '· ')) ?></title>
  <meta name="description" content="<?= e((string)Config::get('app.tagline', '')) ?>">
  <meta name="robots" content="<?= $robots ?>">
  <meta property="og:title" content="<?= e(($pageTitle ?? $siteName) . ' · ' . $siteName) ?>">
  <meta property="og:type" content="website">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body>
<header class="site-header">
  <div class="container">
    <a class="brand" href="/"><?= e($siteName) ?><span>.</span></a>
    <nav class="nav-links" aria-label="Main">
      <a href="/features">Features</a>
      <a href="/pricing">Pricing</a>
      <a href="/faq">FAQ</a>
      <a href="/contact">Contact</a>
      <?php if ($currentUser): ?>
        <a href="/app/dashboard">Dashboard</a>
        <a class="btn btn-primary btn-sm" href="/app/dashboard">Open workspace</a>
      <?php else: ?>
        <a href="/login">Log in</a>
        <a class="btn btn-primary btn-sm" href="/register">Sign up</a>
      <?php endif; ?>
    </nav>
    <button class="nav-toggle" data-toggle="mobile-nav" aria-label="Toggle menu" aria-expanded="false">☰</button>
  </div>
  <nav id="mobile-nav" class="mobile-nav" aria-label="Mobile">
    <a href="/features">Features</a>
    <a href="/pricing">Pricing</a>
    <a href="/faq">FAQ</a>
    <a href="/contact">Contact</a>
    <?php if ($currentUser): ?>
      <a href="/app/dashboard">Dashboard</a>
    <?php else: ?>
      <a href="/login">Log in</a>
      <a href="/register">Sign up</a>
    <?php endif; ?>
  </nav>
</header>

<main class="container">
  <?php require __DIR__ . '/../partials/flash.php'; ?>
  <?= $content ?>
</main>

<footer class="site-footer">
  <div class="container">
    <span>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
    <span>
      <a href="/privacy">Privacy</a> · <a href="/terms">Terms</a> ·
      Contact: <?= e((string)Config::get('app.support_email', 'support@example.com')) ?>
    </span>
  </div>
</footer>
<script defer src="/assets/js/app.js"></script>
</body>
</html>
