<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PlanRepo;
use App\Models\UserRepo;
use App\Models\WorkspaceRepo;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Db;
use App\Services\Http;
use App\Services\QuotaService;
use App\Services\Session;
use App\Services\Validator;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->render('auth/login', ['pageTitle' => 'Log in'], 'public');
    }

    public function login(): void
    {
        $input = Http::input();
        $email = (string)($input['email'] ?? '');
        $password = (string)($input['password'] ?? '');
        if ($email === '' || $password === '' || !Auth::attempt($email, $password)) {
            Session::putOld(['email' => $email]);
            Session::flash('error', 'Invalid email or password, or the account is suspended.');
            redirect_to('/login');
        }
        Session::flash('success', 'Welcome back, ' . (Auth::user()['full_name'] ?? '') . '.');
        redirect_to('/app/dashboard');
    }

    public function registerForm(): void
    {
        $this->render('auth/register', ['pageTitle' => 'Create account'], 'public');
    }

    public function register(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'full_name' => 'required|max:120',
            'email'     => 'required|email|max:190',
            'password'  => 'required|min:12',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/register');
        }
        $safe = $v->valid();
        if ($safe['password'] !== (string)($input['password_confirm'] ?? '')) {
            Session::flash('error', 'Password confirmation does not match.');
            redirect_to('/register');
        }
        foreach (Auth::validatePassword($safe['password']) as $error) {
            Session::flash('error', $error);
        }
        if (UserRepo::findByEmail($safe['email'])) {
            Session::flash('error', 'An account with this email already exists. Try logging in instead.');
            redirect_to('/register');
        }

        Db::beginTransaction();
        try {
            $userId = UserRepo::create([
                'email' => $safe['email'],
                'password_hash' => password_hash($safe['password'], PASSWORD_DEFAULT),
                'full_name' => $safe['full_name'],
            ]);
            $slug = str_slug($safe['full_name']) . '-' . $userId;
            $wsId = WorkspaceRepo::create($safe['full_name'] . "'s workspace", $userId, $slug);
            $adminRole = WorkspaceRepo::roleId('workspace_admin');
            if ($adminRole) {
                WorkspaceRepo::addMember($wsId, $userId, $adminRole);
            }
            $plans = PlanRepo::active();
            $free = null;
            foreach ($plans as $p) {
                if ($p['slug'] === 'free') {
                    $free = $p;
                }
            }
            $free = $free ?: ($plans[0] ?? null);
            if ($free) {
                WorkspaceRepo::setPlan($wsId, (int)$free['id']);
                QuotaService::grant($wsId, (int)$free['monthly_credits'], 'credit_grant', 'Welcome plan grant');
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            Session::flash('error', 'Registration could not be completed. Please try again.');
            redirect_to('/register');
        }

        Session::regenerate();
        Session::set('user_id', $userId);
        Session::set('active_ws', $wsId);
        Db::run('UPDATE users SET last_login_at = :t WHERE id = :id', [':t' => now_utc(), ':id' => $userId]);
        Db::insert('auth_sessions', [
            'user_id' => $userId, 'session_hash' => hash('sha256', (string)session_id()),
            'ip_address' => Http::ip(), 'user_agent' => Http::userAgent(),
            'last_active_at' => now_utc(), 'created_at' => now_utc(),
        ]);
        Audit::log('auth.register', 'user', $userId);
        Session::flash('success', 'Workspace created. Add your first brief to get started.');
        redirect_to('/app/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'You have been logged out.');
        redirect_to('/');
    }
}
