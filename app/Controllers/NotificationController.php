<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\NotificationRepo;
use App\Services\Http;

class NotificationController extends Controller
{
    public function index(): void
    {
        $this->render('app/notifications/index', [
            'pageTitle' => 'Notifications', 'rows' => NotificationRepo::allFor($this->userId(), 30),
        ], 'app');
    }

    public function markRead(array $params): void
    {
        NotificationRepo::markRead((int)$params['id'], $this->userId());
        if (Http::wantsJson()) {
            $this->jsonOk(['read' => true]);
        }
        redirect_to('/app/notifications');
    }
}
