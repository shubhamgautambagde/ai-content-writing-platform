<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Auth;
use App\Services\Db;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;
use App\Services\View;

abstract class Controller
{
    protected function render(string $template, array $data = [], string $layout = 'public'): void
    {
        View::render($template, $data, $layout);
    }

    protected function jsonOk(mixed $data = null, int $status = 200): void
    {
        json_response(true, $data, null, $status);
    }

    protected function jsonFail(string $code, string $message, int $status = 422): void
    {
        json_response(false, null, ['code' => $code, 'message' => $message], $status);
    }

    protected function requireAuth(): void
    {
        if (!Auth::id()) {
            if (Http::wantsJson()) {
                Http::abort(401, 'Authentication required.');
            }
            redirect_to('/login');
        }
    }

    protected function requirePerm(string $permission): void
    {
        if (!Auth::can($permission)) {
            Http::abort(403, 'You do not have permission for this action.');
        }
    }

    protected function wsId(): int
    {
        $wsId = Auth::workspaceId();
        if ($wsId === null) {
            Http::abort(403, 'No active workspace.');
        }
        return $wsId;
    }

    protected function userId(): int
    {
        return (int)Auth::id();
    }

    /** On validation failure: flash errors, old input, redirect back; for JSON send 422. */
    protected function failValidation(Validator $v, string $backUrl): void
    {
        Session::putOld(Http::input());
        foreach ($v->errors() as $field => $messages) {
            foreach ($messages as $message) {
                Session::flash('error', $message);
            }
        }
        if (Http::wantsJson()) {
            $this->jsonFail('validation_failed', $v->firstError() ?? 'Invalid input.', 422);
        }
        redirect_to($backUrl);
    }

    protected function paginate(int $total, int $per, int $page): array
    {
        return [
            'total' => $total,
            'pages' => max(1, (int)ceil($total / $per)),
            'page'  => $page,
            'per'   => $per,
        ];
    }
}
