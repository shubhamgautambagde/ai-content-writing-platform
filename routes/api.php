<?php
declare(strict_types=1);

use App\Controllers\Api\GenerateApiController;
use App\Controllers\Api\DocumentApiController;
use App\Controllers\Api\ProviderApiController;
use App\Controllers\NotificationController;

return [
    // Generation
    ['POST', '/api/generate/outline', [GenerateApiController::class, 'outline'], ['auth', 'perm:job.run']],
    ['POST', '/api/generate/draft', [GenerateApiController::class, 'draft'], ['auth', 'perm:job.run']],
    ['GET', '/api/jobs/{id}', [GenerateApiController::class, 'jobStatus'], ['auth']],

    // Document autosave
    ['POST', '/api/documents/{id}/save', [DocumentApiController::class, 'save'], ['auth', 'perm:document.edit']],

    // Provider connection test (workspace admin only)
    ['POST', '/api/provider/test', [ProviderApiController::class, 'test'], ['auth', 'perm:workspace.manage']],

    // Notifications
    ['POST', '/app/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth']],
];
