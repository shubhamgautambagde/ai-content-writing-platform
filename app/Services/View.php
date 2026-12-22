<?php
declare(strict_types=1);

namespace App\Services;

class View
{
    public static function render(string $template, array $data = [], string $layout = 'public'): void
    {
        $data['flashMessages'] = Session::pullFlashes();
        $data['authUser'] = Auth::user();
        $data['authWorkspace'] = Auth::workspace();
        $data['can'] = fn(string $permission): bool => Auth::can($permission);

        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/app/Views/' . $template . '.php';
        $content = ob_get_clean();

        $data['content'] = $content;
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        ob_end_flush();
    }

    public static function renderPartial(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/app/Views/' . $template . '.php';
        return (string)ob_get_clean();
    }
}
