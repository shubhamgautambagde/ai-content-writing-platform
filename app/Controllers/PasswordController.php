<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserRepo;
use App\Services\Auth;
use App\Services\Config;
use App\Services\Db;
use App\Services\Http;
use App\Services\MailService;
use App\Services\Session;
use App\Services\Validator;

class PasswordController extends Controller
{
    public function forgotForm(): void
    {
        $this->render('auth/forgot', ['pageTitle' => 'Reset password'], 'public');
    }

    public function forgotSend(): void
    {
        $input = Http::input();
        $v = Validator::make($input, ['email' => 'required|email']);
        if ($v->fails()) {
            $this->failValidation($v, '/forgot-password');
        }
        $email = mb_strtolower(trim((string)$input['email']));
        // Throttle: at most 5 reset issues per email per hour.
        $since = date('Y-m-d H:i:s', time() - 3600);
        $recent = (int)Db::value(
            'SELECT COUNT(*) FROM password_reset_tokens WHERE created_at >= :s AND user_id = (SELECT id FROM users WHERE email = :e)',
            [':s' => $since, ':e' => $email]
        );
        if ($recent >= 5) {
            Session::flash('error', 'Too many reset requests. Please wait an hour before retrying.');
            redirect_to('/forgot-password');
        }
        $user = UserRepo::findByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $ttl = (int)Config::get('security.reset_token_ttl_min', 60) * 60;
            Db::insert('password_reset_tokens', [
                'user_id'    => (int)$user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + $ttl),
                'created_at' => now_utc(),
            ]);
            $scheme = Http::isHttps() ? 'https' : 'http';
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            $link = "{$scheme}://{$host}/reset-password?token={$token}";
            MailService::send($user['email'], 'Reset your password',
                "Hi {$user['full_name']},\n\nUse this link to choose a new password (valid for "
                . (int)Config::get('security.reset_token_ttl_min', 60) . " minutes):\n{$link}\n\nIf you did not request this, ignore the message.");
        }
        // Always answer identically to avoid email enumeration.
        Session::flash('success', 'If that email exists, a reset link has been sent. Check your inbox (and the mail log if mail delivery is disabled).');
        redirect_to('/login');
    }

    public function resetForm(): void
    {
        $token = (string)($_GET['token'] ?? '');
        $row = $token === '' ? null : Db::one(
            'SELECT * FROM password_reset_tokens WHERE token_hash = :h AND used_at IS NULL AND expires_at > :now',
            [':h' => hash('sha256', $token), ':now' => now_utc()]
        );
        if (!$row) {
            Session::flash('error', 'This reset link is invalid or expired. Request a new one.');
            redirect_to('/forgot-password');
        }
        $this->render('auth/reset', ['pageTitle' => 'Choose new password', 'token' => $token], 'public');
    }

    public function resetSave(): void
    {
        $input = Http::input();
        $token = (string)($input['token'] ?? '');
        $row = Db::one(
            'SELECT * FROM password_reset_tokens WHERE token_hash = :h AND used_at IS NULL AND expires_at > :now',
            [':h' => hash('sha256', $token), ':now' => now_utc()]
        );
        if (!$row) {
            Session::flash('error', 'This reset link is invalid or expired.');
            redirect_to('/forgot-password');
        }
        $v = Validator::make($input, ['password' => 'required|min:12']);
        if ($v->fails() || ($input['password'] ?? '') !== ($input['password_confirm'] ?? '')) {
            Session::flash('error', 'Password must be at least 12 characters and confirmed.');
            redirect_to('/reset-password?token=' . urlencode($token));
        }
        foreach (Auth::validatePassword((string)$input['password']) as $error) {
            Session::flash('error', $error);
            redirect_to('/reset-password?token=' . urlencode($token));
        }
        Db::run('UPDATE password_reset_tokens SET used_at = :t WHERE id = :id',
            [':t' => now_utc(), ':id' => $row['id']]);
        Db::run('DELETE FROM password_reset_tokens WHERE user_id = :u AND id <> :id',
            [':u' => $row['user_id'], ':id' => $row['id']]);
        UserRepo::updatePassword((int)$row['user_id'], password_hash((string)$input['password'], PASSWORD_DEFAULT));
        Session::flash('success', 'Password updated. Please log in with the new password.');
        redirect_to('/login');
    }
}
