<?php
declare(strict_types=1);

namespace App\Services;

class Auth
{
    private static ?array $user = null;
    private static ?array $workspace = null;
    private static ?array $membership = null;
    private static ?array $permissions = null;

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return is_int($id) ? $id : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = self::id();
        if ($id === null) {
            return null;
        }
        $row = Db::one('SELECT * FROM users WHERE id = :id LIMIT 1', [':id' => $id]);
        return self::$user = $row ?: null;
    }

    public static function isSuperAdmin(): bool
    {
        $u = self::user();
        return $u !== null && ($u['global_role'] ?? '') === 'super_admin' && $u['status'] === 'active';
    }

    public static function attempt(string $email, string $password): bool
    {
        if (self::throttled($email)) {
            Audit::log('security.login_throttled', 'auth', null, ['email' => $email]);
            return false;
        }
        $row = Db::one('SELECT * FROM users WHERE email = :email LIMIT 1', [':email' => mb_strtolower(trim($email))]);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            self::recordAttempt($email, 0);
            return false;
        }
        if ($row['status'] !== 'active') {
            self::recordAttempt($email, 0);
            Audit::log('security.login_suspended', 'user', (int)$row['id']);
            return false;
        }
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE users SET password_hash = :h WHERE id = :id', [':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $row['id']]);
        }

        Session::regenerate();
        Session::set('user_id', (int)$row['id']);
        self::$user = $row;

        Db::run('UPDATE users SET last_login_at = :t WHERE id = :id', [':t' => now_utc(), ':id' => $row['id']]);
        self::recordAttempt($email, 1);
        self::recordSession((int)$row['id']);
        Audit::log('auth.login', 'user', (int)$row['id']);
        return true;
    }

    public static function logout(): void
    {
        $userId = self::id();
        $hash = hash('sha256', (string)session_id());
        if ($userId !== null) {
            Db::run('UPDATE auth_sessions SET revoked_at = :t WHERE user_id = :u AND session_hash = :h',
                [':t' => now_utc(), ':u' => $userId, ':h' => $hash]);
            Audit::log('auth.logout', 'user', $userId);
        }
        Session::destroy();
    }

    public static function workspace(): ?array
    {
        if (self::$workspace !== null) {
            return self::$workspace;
        }
        $wsId = Session::get('active_ws');
        if (!is_int($wsId)) {
            $member = Db::one(
                'SELECT w.id, w.name, w.plan_id, w.credit_balance, w.status
                 FROM workspace_members m JOIN workspaces w ON w.id = m.workspace_id
                 WHERE m.user_id = :u ORDER BY m.id ASC LIMIT 1',
                [':u' => self::id() ?? 0]
            );
            if (!$member) {
                return null;
            }
            $wsId = (int)$member['id'];
            Session::set('active_ws', $wsId);
        }
        $row = Db::one('SELECT * FROM workspaces WHERE id = :id AND status = :st LIMIT 1',
            [':id' => $wsId, ':st' => 'active']);
        return self::$workspace = $row ?: null;
    }

    public static function workspaceId(): ?int
    {
        $ws = self::workspace();
        return $ws ? (int)$ws['id'] : null;
    }

    public static function membership(): ?array
    {
        if (self::$membership !== null) {
            return self::$membership;
        }
        $wsId = self::workspaceId();
        if ($wsId === null) {
            return null;
        }
        $row = Db::one(
            'SELECT m.*, r.name AS role_name, r.label AS role_label
             FROM workspace_members m JOIN roles r ON r.id = m.role_id
             WHERE m.workspace_id = :w AND m.user_id = :u LIMIT 1',
            [':w' => $wsId, ':u' => self::id() ?? 0]
        );
        return self::$membership = $row ?: null;
    }

    public static function can(string $permission): bool
    {
        if (self::isSuperAdmin()) {
            return true;
        }
        if (self::$permissions === null) {
            self::$permissions = [];
            $m = self::membership();
            if ($m) {
                $rows = Db::all(
                    'SELECT p.name FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id
                     WHERE rp.role_id = :r',
                    [':r' => (int)$m['role_id']]
                );
                foreach ($rows as $r) {
                    self::$permissions[$r['name']] = true;
                }
            }
        }
        return !empty(self::$permissions[$permission]);
    }

    public static function validatePassword(string $password): array
    {
        $errors = [];
        $min = (int)Config::get('security.password_min_len', 12);
        if (mb_strlen($password) < $min) {
            $errors[] = "Password must be at least {$min} characters.";
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Password must include at least one letter and one digit.';
        }
        return $errors;
    }

    private static function throttled(string $email): bool
    {
        $window = (int)Config::get('security.login_window_min', 10) * 60;
        $max = (int)Config::get('security.login_max_attempts', 5);
        $since = date('Y-m-d H:i:s', time() - $window);
        $count = (int)Db::value(
            'SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at >= :since AND (ip_address = :ip OR email = :em)',
            [':since' => $since, ':ip' => Http::ip(), ':em' => mb_strtolower(trim($email))]
        );
        return $count >= $max;
    }

    private static function recordAttempt(string $email, int $success): void
    {
        Db::insert('login_attempts', [
            'ip_address' => Http::ip(),
            'email'      => mb_strtolower(trim($email)),
            'success'    => $success,
            'created_at' => now_utc(),
        ]);
    }

    private static function recordSession(int $userId): void
    {
        Db::insert('auth_sessions', [
            'user_id'       => $userId,
            'session_hash'  => hash('sha256', (string)session_id()),
            'ip_address'    => Http::ip(),
            'user_agent'    => Http::userAgent(),
            'last_active_at' => now_utc(),
            'created_at'    => now_utc(),
        ]);
    }
}
