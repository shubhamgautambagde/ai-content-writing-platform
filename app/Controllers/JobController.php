<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\JobRepo;
use App\Services\Http;
use App\Services\JobService;
use App\Services\Session;

class JobController extends Controller
{
    public function index(): void
    {
        $status = (string)($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = JobRepo::list($this->wsId(), $status, $page, 10);
        $this->render('app/jobs/index', [
            'pageTitle' => 'Generation jobs', 'rows' => $result['rows'],
            'pager' => $this->paginate($result['total'], 10, $page), 'status' => $status,
        ], 'app');
    }

    public function retry(array $params): void
    {
        try {
            JobService::retry((int)$params['id'], $this->userId());
            Session::flash('success', 'Job queued for retry.');
        } catch (\Throwable $e) {
            Session::flash('error', 'This job cannot be retried right now.');
        }
        redirect_to('/app/jobs');
    }
}
