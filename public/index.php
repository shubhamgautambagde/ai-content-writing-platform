<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Services\Csrf;
use App\Services\Http;
use App\Services\Router;
use App\Services\Session;

Session::start();

// The installer runs before settings/sessions exist; lock it after first use (see install/).
if (!str_starts_with(Http::path(), '/install')) {
    Csrf::verifyOrAbort();
}

$router = new Router(
    require APP_ROOT . '/routes/api.php',
    require APP_ROOT . '/routes/web.php'
);
$router->dispatch(Http::method(), Http::path());
