<?php

declare(strict_types=1);

use App\Controllers\AuthController;

/** @var \App\Core\Router $router */

$router->get('/login', [AuthController::class, 'showLogin'], ['session']);
$router->post('/login', [AuthController::class, 'login'], ['session', 'csrf', 'rate:login']);
$router->post('/logout', [AuthController::class, 'logout'], ['session', 'auth', 'csrf']);
