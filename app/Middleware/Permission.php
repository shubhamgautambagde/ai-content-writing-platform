<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;
use App\Services\Http;

class Permission
{
    public static function handle(string $permission): void
    {
        if (!Auth::can($permission)) {
            Http::abort(403, 'You do not have permission for this action.');
        }
    }
}
