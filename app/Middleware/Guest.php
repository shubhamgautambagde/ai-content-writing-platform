<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;

class Guest
{
    public static function handle(): void
    {
        if (Auth::id()) {
            redirect_to('/app/dashboard');
        }
    }
}
