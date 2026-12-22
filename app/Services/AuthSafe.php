<?php
declare(strict_types=1);

namespace App\Services;

/** Thin indirection so non-controller services can check admin status without import cycles. */
class AuthSafe
{
    public static function isAdmin(): bool
    {
        return Auth::isSuperAdmin();
    }

    public static function id(): ?int
    {
        return Auth::id();
    }

    public static function workspaceId(): ?int
    {
        return Auth::workspaceId();
    }
}
