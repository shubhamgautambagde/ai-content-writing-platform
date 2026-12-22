<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DocumentRepo;
use App\Models\JobRepo;
use App\Models\NotificationRepo;
use App\Models\ProjectRepo;
use App\Models\ReviewRepo;
use App\Models\UsageRepo;
use App\Services\Auth;

class DashboardController extends Controller
{
    public function index(): void
    {
        $wsId = $this->wsId();
        $this->render('app/dashboard', [
            'pageTitle'    => 'Dashboard',
            'docCounts'    => DocumentRepo::counts($wsId),
            'projectCounts' => ProjectRepo::counts($wsId),
            'pending'      => ReviewRepo::pending($wsId),
            'jobs'         => JobRepo::recent($wsId, 6),
            'spent30'      => UsageRepo::spentLast30Days($wsId),
            'balance'      => (int)(Auth::workspace()['credit_balance'] ?? 0),
            'unread'       => NotificationRepo::unreadCount($this->userId()),
        ], 'app');
    }
}
