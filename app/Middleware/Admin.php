<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;
use App\Services\Http;

class Admin
{
    public static function handle(): void
    {
        if (!Auth::isSuperAdmin()) {
            Http::abort(403, 'Administrator access required.');
        }
    }
}
