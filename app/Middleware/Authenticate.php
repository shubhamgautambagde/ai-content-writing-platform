<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;
use App\Services\Http;

class Authenticate
{
    public static function handle(): void
    {
        if (!Auth::id()) {
            if (Http::wantsJson()) {
                Http::abort(401, 'Authentication required.');
            }
            redirect_to('/login');
        }
    }
}
