<?php

declare(strict_types=1);

use App\Controllers\InviteController;

/** @var \App\Core\Router $router */

/*
 * Rate limit de 10 tentativas por IP a cada 15 min fica no controller.
 * O alias rate: da base não tem política de convite e o padrão seria frouxo demais.
 */
$router->get('/convite/{token}', [InviteController::class, 'show'], ['session']);
$router->post('/convite/{token}', [InviteController::class, 'accept'], ['session', 'csrf']);
