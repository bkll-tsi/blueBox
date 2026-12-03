<?php

declare(strict_types=1);

use App\Controllers\DashboardController;

/**
 * Painel de gestão (TASK-20).
 *
 * Rota autenticada e protegida pelo middleware `trial`. O painel é
 * server-side: não expõe endpoints JSON nesta tarefa.
 *
 * @var \App\Core\Router $router
 */
$router->get('/painel', [DashboardController::class, 'index'], ['session', 'auth', 'trial']);
