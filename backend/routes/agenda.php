<?php

declare(strict_types=1);

use App\Controllers\AgendaController;

/**
 * Agenda (TASK-22 — tela Could / D-13).
 *
 * Rotas somente leitura, autenticadas e liberadas no trial. O escopo por
 * papel (colaborador x administrador) é aplicado no AgendaService. Requisições
 * POST nas mesmas URLs recebem 405 pelo roteador.
 *
 * @var \App\Core\Router $router
 */
$router->get('/agenda', [AgendaController::class, 'index'], ['session', 'auth', 'trial']);
$router->get('/agenda/dados', [AgendaController::class, 'data'], ['session', 'auth', 'trial']);
