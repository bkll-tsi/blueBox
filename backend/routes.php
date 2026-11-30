<?php

declare(strict_types=1);

use App\Core\Response;

/** @var \App\Core\Router $router */

$router->get('/', static function (): void {
    Response::redirect('/login');
});

foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
}
