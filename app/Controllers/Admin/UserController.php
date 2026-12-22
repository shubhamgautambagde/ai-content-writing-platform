<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\UserRepo;
use App\Services\Audit;
use App\Services\Db;
use App\Services\Http;
use App\Services\Session;

class UserController extends Controller
{
    public function index(): void
    {
        $this->render('admin/users', ['pageTitle' => 'Users', 'rows' => UserRepo::all()], 'admin');
    }

    public function update(array $params): void
    {
        $user = UserRepo::find((int)$params['id']);
        if (!$user) {
            Http::abort(404, 'User not found.');
        }
        $input = Http::input();
        if (isset($input['status']) && in_array($input['status'], ['active', 'suspended'], true)) {
            UserRepo::setStatus((int)$user['id'], $input['status']);
        }
        if (isset($input['global_role'])) {
            UserRepo::setGlobalRole((int)$user['id'], $input['global_role'] === 'super_admin' ? 'super_admin' : null);
        }
        Audit::log('admin.user_update', 'user', (int)$user['id'], ['status' => $input['status'] ?? null, 'role' => $input['global_role'] ?? null]);
        Session::flash('success', 'User updated.');
        redirect_to('/admin/users');
    }
}
