<?php
$status = (int)($GLOBALS['_http_status'] ?? http_response_code());
$titles = [403 => 'Access denied', 404 => 'Page not found', 401 => 'Sign in required', 422 => 'Invalid submission', 429 => 'Too many requests', 500 => 'Server error'];
$title = $titles[$status] ?? 'Something went wrong';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($title) ?> · Error</title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<main class="container" style="max-width:560px;margin-top:6rem;text-align:center">
  <h1><?= (int)$status ?></h1>
  <h2><?= e($title) ?></h2>
  <p class="muted">
    <?php if ($status === 403): ?>You do not have permission to view this resource, or it belongs to another workspace.
    <?php elseif ($status === 404): ?>The page or record you requested does not exist or was moved.
    <?php elseif ($status === 401): ?>Please log in to continue.
    <?php elseif ($status === 429): ?>Please wait a moment and try again.
    <?php else: ?>A technical error occurred. Details were logged for the administrator.<?php endif; ?>
  </p>
  <p style="margin-top:1.5rem">
    <a class="btn btn-primary" href="/">Back to home</a>
    <?php if (str_starts_with((string)($_SERVER['REQUEST_URI'] ?? ''), '/app')): ?>
      <a class="btn btn-secondary" href="/app/dashboard">Dashboard</a>
    <?php endif; ?>
  </p>
</main>
</body>
</html>
