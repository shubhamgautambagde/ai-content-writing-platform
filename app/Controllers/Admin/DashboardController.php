<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\JobRepo;
use App\Models\PlanRepo;
use App\Models\UserRepo;
use App\Models\WorkspaceRepo;
use App\Services\Db;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->render('admin/dashboard', [
            'pageTitle' => 'Admin overview',
            'users'     => count(UserRepo::all()),
            'workspaces' => count(WorkspaceRepo::all()),
            'plans'     => count(PlanRepo::active()),
            'jobCounts' => JobRepo::statusCounts(),
            'failedJobs' => JobRepo::failedForAdmin(),
            'recentAudit' => Db::all('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 15'),
            'newContacts' => (int)Db::value("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"),
        ], 'admin');
    }
}
