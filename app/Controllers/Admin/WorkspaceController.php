<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\PlanRepo;
use App\Models\WorkspaceRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;

class WorkspaceController extends Controller
{
    public function index(): void
    {
        $this->render('admin/workspaces', [
            'pageTitle' => 'Workspaces', 'rows' => WorkspaceRepo::all(), 'plans' => PlanRepo::all(),
        ], 'admin');
    }

    public function update(array $params): void
    {
        $ws = WorkspaceRepo::find((int)$params['id']);
        if (!$ws) {
            Http::abort(404, 'Workspace not found.');
        }
        $input = Http::input();
        if (!empty($input['plan_id'])) {
            $plan = PlanRepo::find((int)$input['plan_id']);
            if ($plan) {
                WorkspaceRepo::setPlan((int)$ws['id'], (int)$plan['id']);
            }
        }
        if (isset($input['credit_adjust']) && (int)$input['credit_adjust'] !== 0) {
            WorkspaceRepo::adjustBalance((int)$ws['id'], (int)$input['credit_adjust'], trim((string)($input['reason'] ?? 'Admin adjustment')));
        }
        Audit::log('admin.workspace_update', 'workspace', (int)$ws['id']);
        Session::flash('success', 'Workspace updated.');
        redirect_to('/admin/workspaces');
    }
}
