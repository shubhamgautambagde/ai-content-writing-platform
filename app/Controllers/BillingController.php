<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PlanRepo;
use App\Models\UsageRepo;
use App\Models\WorkspaceRepo;
use App\Services\Audit;
use App\Services\QuotaService;
use App\Services\Session;

class BillingController extends Controller
{
    public function index(): void
    {
        $wsId = $this->wsId();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $this->render('app/billing/index', [
            'pageTitle' => 'Billing & credits',
            'workspace' => WorkspaceRepo::find($wsId),
            'subscription' => PlanRepo::subscriptionFor($wsId),
            'plans'     => PlanRepo::active(),
            'usage'     => UsageRepo::page($wsId, $page, 15),
            'pager'     => $this->paginate(UsageRepo::page($wsId, 1, 1)['total'], 15, $page),
        ], 'app');
    }

    public function changePlan(): void
    {
        $wsId = $this->wsId();
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = PlanRepo::find($planId);
        if (!$plan || (int)$plan['is_active'] !== 1) {
            Session::flash('error', 'Selected plan is not available.');
            redirect_to('/app/billing');
        }
        WorkspaceRepo::setPlan($wsId, $planId);
        PlanRepo::subscribe($wsId, $planId, 'active');
        QuotaService::grant($wsId, (int)$plan['monthly_credits'], 'plan_change', 'Plan change to ' . $plan['name']);
        Audit::log('billing.plan_change', 'workspace', $wsId, ['plan' => $plan['slug']]);
        Session::flash('success', "Plan set to {$plan['name']}. Credits applied. (Manual record — no payment gateway is connected.)");
        redirect_to('/app/billing');
    }
}
