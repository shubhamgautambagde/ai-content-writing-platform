<?php
declare(strict_types=1);

/**
 * Protected setup wizard.
 * 1. Environment checks  2. Database connection + schema import  3. Admin account  4. Lock file.
 * After success the wizard refuses to run until storage/installed.lock is removed (CLI only).
 */

define('APP_ROOT_DIR', dirname(__DIR__));
require_once APP_ROOT_DIR . '/app/Services/functions.php';

$lockFile = APP_ROOT_DIR . '/storage/installed.lock';
$messages = [];
$done = false;

function installMessage(string $text, bool $ok = true): void
{
    global $messages;
    $messages[] = ['ok' => $ok, 'text' => $text];
}

function splitSqlStatements(string $sql): array
{
    $sql = preg_replace('/--[^\r\n]*/', '', $sql) ?? '';
    $sql = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_general_ci', $sql);
    return array_filter(array_map('trim', preg_split('/;\s*\R/', $sql)));
}

function importSqlFile(mysqli $db, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Cannot read $file");
    }
    foreach (splitSqlStatements($sql) as $statement) {
        if ($statement === '') {
            continue;
        }
        if (!$db->query($statement)) {
            throw new RuntimeException('SQL error: ' . $db->error . ' near ' . substr($statement, 0, 120));
        }
    }
}

if (is_file($lockFile)) {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><title>Installer locked</title>'
       . '<body style="font-family:sans-serif;max-width:560px;margin:4rem auto;padding:1rem">'
       . '<h1>Installer locked</h1><p>The setup wizard has already run. Delete <code>storage/installed.lock</code>'
       . ' only from the server shell when intentionally reinstalling, then remove the install directory after setup.</p></body>';
    exit;
}

$requiredExtensions = ['pdo_mysql', 'curl', 'openssl', 'mbstring', 'json', 'fileinfo'];
$missingExt = array_filter($requiredExtensions, fn($ext) => !extension_loaded($ext));
$phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
$storageWritable = is_writable(APP_ROOT_DIR . '/storage');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$missingExt && $phpOk && $storageWritable) {
    $dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $dbPort = (int)($_POST['db_port'] ?? 3306);
    $dbName = trim((string)($_POST['db_name'] ?? 'cw_platform'));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPassword = (string)($_POST['admin_password'] ?? '');
    $adminName = trim((string)($_POST['admin_name'] ?? 'Administrator'));
    $siteName = trim((string)($_POST['site_name'] ?? 'Content For Teams'));
    $loadDemo = !empty($_POST['load_demo']);

    try {
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Administrator email is invalid.');
        }
        if (mb_strlen($adminPassword) < 12 || !preg_match('/[A-Za-z]/', $adminPassword) || !preg_match('/\d/', $adminPassword)) {
            throw new RuntimeException('Administrator password must be at least 12 characters and include a letter and a digit.');
        }

        $mysqli = new mysqli($dbHost, $dbUser, $dbPass, '', $dbPort);
        if ($mysqli->connect_errno) {
            throw new RuntimeException('Database connection failed: ' . $mysqli->connect_error);
        }
        $mysqli->set_charset('utf8mb4');
        $mysqli->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $mysqli->select_db($dbName);
        installMessage("Connected to MySQL/MariaDB; database `{$dbName}` ready.");

        importSqlFile($mysqli, APP_ROOT_DIR . '/database/schema.sql');
        installMessage('Schema imported (all tables, indexes, foreign keys).');
        importSqlFile($mysqli, APP_ROOT_DIR . '/database/seeds/seed_roles_permissions.sql');
        installMessage('Roles, permissions, default plans and system presets seeded.');
        if ($loadDemo && is_file(APP_ROOT_DIR . '/database/seeds/seed_demo.sql')) {
            importSqlFile($mysqli, APP_ROOT_DIR . '/database/seeds/seed_demo.sql');
            installMessage('Fictional demo data loaded (remove before production use).');
        }

        $secretKey = base64_encode(random_bytes(32));
        $configLocal = "<?php\nreturn [\n"
            . "    'app' => ['name' => " . var_export($siteName, true) . ", 'env' => 'production', 'debug' => false],\n"
            . "    'db' => ['host' => " . var_export($dbHost, true) . ", 'port' => {$dbPort}, 'name' => " . var_export($dbName, true)
            . ", 'user' => " . var_export($dbUser, true) . ", 'pass' => " . var_export($dbPass, true) . ", 'charset' => 'utf8mb4'],\n"
            . "    'security' => ['secret_key' => " . var_export($secretKey, true) . "],\n"
            . "    'mail' => ['transport' => 'log', 'from_email' => 'no-reply@example.com', 'from_name' => " . var_export($siteName, true) . "],\n];\n";
        if (file_put_contents(APP_ROOT_DIR . '/config/config.local.php', $configLocal, LOCK_EX) === false) {
            throw new RuntimeException('Could not write config/config.local.php (check permissions).');
        }
        installMessage('config/config.local.php written with an encrypted-secret key; it is excluded from public tracking.');

        // Create administrator through PDO (now configured).
        require APP_ROOT_DIR . '/app/bootstrap.php';
        $pdo = \App\Services\Db::pdo();
        $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, full_name, global_role, status, locale, timezone, created_at, updated_at)
                               VALUES (:e, :h, :n, "super_admin", "active", "en", "UTC", :t1, :t2)');
        $stmt->execute([':e' => mb_strtolower($adminEmail), ':h' => $hash, ':n' => $adminName,
            ':t1' => now_utc(), ':t2' => now_utc()]);
        $adminId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO workspaces (name, slug, owner_id, plan_id, credit_balance, status, created_at, updated_at)
                               VALUES (:n, :s, :u, 1, 10, "active", :t1, :t2)');
        $slug = 'admin-workspace-' . $adminId;
        $stmt->execute([':n' => $siteName . ' workspace', ':s' => $slug, ':u' => $adminId,
            ':t1' => now_utc(), ':t2' => now_utc()]);
        $wsId = (int)$pdo->lastInsertId();

        $roleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'workspace_admin'")->fetchColumn();
        $pdo->prepare('INSERT INTO workspace_members (workspace_id, user_id, role_id, created_at) VALUES (:w, :u, :r, :t)')
            ->execute([':w' => $wsId, ':u' => $adminId, ':r' => $roleId, ':t' => now_utc()]);
        installMessage("Super administrator created (user #{$adminId}) with workspace #{$wsId}.");

        file_put_contents($lockFile, "installed=" . now_utc() . "\n", LOCK_EX);
        $done = true;
        installMessage('Installer locked via storage/installed.lock. Delete the install directory on the host after review.');
    } catch (Throwable $e) {
        installMessage('Install failed: ' . $e->getMessage(), false);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="robots" content="noindex,nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup wizard</title>
  <link rel="stylesheet" href="../public/assets/css/app.css">
</head>
<body>
<main class="container" style="max-width:680px;margin-top:2rem">
  <h1>AI Content Writing Platform — setup</h1>
  <div class="card">
    <h2>1. Environment check</h2>
    <ul>
      <li>PHP <?= e(PHP_VERSION) ?> <?= $phpOk ? '<span class="badge approved">ok</span>' : '<span class="badge failed">needs ≥ 8.1 (8.3+ recommended)</span>' ?></li>
      <?php foreach ($requiredExtensions as $ext): ?>
        <li><code><?= e($ext) ?></code> <?= extension_loaded($ext) ? '<span class="badge approved">loaded</span>' : '<span class="badge failed">missing</span>' ?></li>
      <?php endforeach; ?>
      <li>storage/ writable: <?= $storageWritable ? '<span class="badge approved">yes</span>' : '<span class="badge failed">no</span>' ?></li>
    </ul>
  </div>

  <?php if ($messages): ?>
    <div class="card">
      <?php foreach ($messages as $m): ?>
        <div class="flash <?= $m['ok'] ? 'success' : 'error' ?>"><?= e($m['text']) ?></div>
      <?php endforeach; ?>
      <?php if ($done): ?>
        <p><a class="btn btn-primary" href="/login">Go to login</a> <a class="btn btn-secondary" href="/">Public site</a></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!$done): ?>
  <div class="card">
    <h2>2. Database and administrator</h2>
    <form method="post">
      <div class="form-grid two">
        <div class="field"><label>DB host</label><input class="input" name="db_host" value="127.0.0.1" required></div>
        <div class="field"><label>DB port</label><input class="input" name="db_port" type="number" value="3306" required></div>
        <div class="field"><label>Database name</label><input class="input" name="db_name" value="cw_platform" required></div>
        <div class="field"><label>DB user</label><input class="input" name="db_user" required></div>
      </div>
      <div class="field"><label>DB password</label><input class="input" name="db_pass" type="password" autocomplete="new-password"></div>
      <hr>
      <div class="form-grid two">
        <div class="field"><label>Admin name</label><input class="input" name="admin_name" value="Administrator" required></div>
        <div class="field"><label>Admin email</label><input class="input" name="admin_email" type="email" required></div>
      </div>
      <div class="field"><label>Admin password (min 12 chars, letter + digit)</label><input class="input" name="admin_password" type="password" required autocomplete="new-password"></div>
      <div class="field"><label>Site name</label><input class="input" name="site_name" value="Content For Teams"></div>
      <div class="field checkbox-row">
        <input type="checkbox" name="load_demo" value="1" id="load_demo">
        <label for="load_demo">Load fictional demo data (development only; never in production)</label>
      </div>
      <button class="btn btn-primary" type="submit">Run installation</button>
    </form>
  </div>
  <p class="muted small">The database user should be scoped to this application database after install. Secrets are written only to <code>config/config.local.php</code>, outside the public folder.</p>
  <?php endif; ?>
</main>
</body>
</html>
