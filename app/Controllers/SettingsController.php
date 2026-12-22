<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserRepo;
use App\Models\WorkspaceRepo;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\ProviderService;
use App\Services\Http;
use App\Services\QuotaService;
use App\Services\Session;
use App\Services\SettingService;
use App\Services\Validator;

class SettingsController extends Controller
{
    public function profile(): void
    {
        $this->render('app/settings/profile', ['pageTitle' => 'Profile settings'], 'app');
    }

    public function saveProfile(): void
    {
        $input = Http::input();
        $v = Validator::make($input, ['full_name' => 'required|max:120', 'locale' => 'max:10', 'timezone' => 'max:64']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/settings/profile');
        }
        $safe = $v->valid();
        UserRepo::updateProfile($this->userId(), $safe['full_name'], $safe['locale'] ?: 'en', $safe['timezone'] ?: 'UTC');
        Audit::log('settings.profile', 'user', $this->userId());
        Session::flash('success', 'Profile saved.');
        redirect_to('/app/settings/profile');
    }

    public function savePassword(): void
    {
        $input = Http::input();
        $user = Auth::user();
        if (!$user || !password_verify((string)($input['current_password'] ?? ''), $user['password_hash'])) {
            Session::flash('error', 'Current password is incorrect.');
            redirect_to('/app/settings/profile');
        }
        $password = (string)($input['password'] ?? '');
        if ($password !== (string)($input['password_confirm'] ?? '')) {
            Session::flash('error', 'New passwords do not match.');
            redirect_to('/app/settings/profile');
        }
        foreach (Auth::validatePassword($password) as $error) {
            Session::flash('error', $error);
            redirect_to('/app/settings/profile');
        }
        UserRepo::updatePassword($this->userId(), password_hash($password, PASSWORD_DEFAULT));
        Audit::log('security.password_changed', 'user', $this->userId());
        Session::flash('success', 'Password updated.');
        redirect_to('/app/settings/profile');
    }

    public function workspace(): void
    {
        $wsId = $this->wsId();
        $this->render('app/settings/workspace', [
            'pageTitle' => 'Workspace settings',
            'workspace'  => WorkspaceRepo::find($wsId),
            'members'    => WorkspaceRepo::members($wsId),
            'roles'      => ['workspace_admin' => 'Workspace admin', 'editor' => 'Editor', 'writer' => 'Writer', 'viewer' => 'Viewer'],
        ], 'app');
    }

    public function saveWorkspace(): void
    {
        $wsId = $this->wsId();
        $input = Http::input();
        $v = Validator::make($input, ['name' => 'required|max:120', 'brand_color' => 'max:9', 'support_email' => 'email|max:190']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/settings/workspace');
        }
        $safe = $v->valid();
        \App\Services\Db::run('UPDATE workspaces SET name = :n, brand_color = :c, support_email = :e, updated_at = :t WHERE id = :id',
            [':n' => $safe['name'], ':c' => $safe['brand_color'] ?: null, ':e' => $safe['support_email'] ?: null, ':t' => now_utc(), ':id' => $wsId]);

        if (!empty($input['member_email']) && !empty($input['member_role'])) {
            $member = UserRepo::findByEmail((string)$input['member_email']);
            $roleId = WorkspaceRepo::roleId((string)$input['member_role']);
            if (!$member || !$roleId) {
                Session::flash('error', 'Member not found or role invalid. Invite the person to register first, or check the role name.');
            } else {
                WorkspaceRepo::addMember($wsId, (int)$member['id'], $roleId);
                Audit::log('workspace.member_added', 'workspace', $wsId, ['user_id' => $member['id'], 'role' => $input['member_role']]);
                Session::flash('success', 'Member updated.');
            }
        }
        redirect_to('/app/settings/workspace');
    }

    public function provider(): void
    {
        $wsId = $this->wsId();
        $this->render('app/settings/provider', [
            'pageTitle' => 'AI provider',
            'configured' => ProviderService::configured($wsId),
            'maskedKey' => ProviderService::maskedKey($wsId),
            'baseUrl'   => (string)SettingService::get('workspace', $wsId, 'provider_base_url', ''),
            'model'     => (string)SettingService::get('workspace', $wsId, 'provider_model', ''),
            'enabled'   => (string)SettingService::get('workspace', $wsId, 'provider_enabled', '0') === '1',
        ], 'app');
    }

    public function saveProvider(): void
    {
        $wsId = $this->wsId();
        $input = Http::input();
        if (!empty($input['action']) && $input['action'] === 'revoke') {
            SettingService::forgetSecret('workspace', $wsId, 'provider_api_key');
            SettingService::set('workspace', $wsId, 'provider_enabled', '0');
            Audit::log('provider.revoked', 'workspace', $wsId);
            Session::flash('success', 'Provider connection revoked; local template mode remains available.');
            redirect_to('/app/settings/provider');
        }
        $v = Validator::make($input, ['provider_base_url' => 'max:190', 'provider_model' => 'max:80']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/settings/provider');
        }
        $key = isset($input['api_key']) && trim((string)$input['api_key']) !== '' ? trim((string)$input['api_key']) : null;
        ProviderService::saveSettings($wsId, $v->valid(), $key);
        Audit::log('provider.settings_saved', 'workspace', $wsId, ['key_provided' => $key !== null]);
        Session::flash('success', 'Provider settings saved. Run “Test connection” before relying on it.');
        redirect_to('/app/settings/provider');
    }
}
