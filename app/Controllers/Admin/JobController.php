<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\JobRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\JobService;
use App\Services\Session;

class JobController extends Controller
{
    public function index(): void
    {
        $this->render('admin/jobs', [
            'pageTitle' => 'Platform jobs',
            'counts' => JobRepo::statusCounts(),
            'rows' => JobRepo::failedForAdmin(),
        ], 'admin');
    }

    public function retry(array $params): void
    {
        try {
            JobService::retry((int)$params['id'], 0, true);
            Audit::log('admin.job_retry', 'generation_jobs', (int)$params['id']);
            Session::flash('success', 'Job requeued by administrator.');
        } catch (\Throwable $e) {
            Session::flash('error', 'Job could not be requeued.');
        }
        redirect_to('/admin/jobs');
    }
}
