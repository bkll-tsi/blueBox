<?php

declare(strict_types=1);

use App\Controllers\LandingController;

/** @var \App\Core\Router $router */

$router->get('/', [LandingController::class, 'show']);

foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
}
