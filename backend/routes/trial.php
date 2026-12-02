<?php

declare(strict_types=1);

use App\Controllers\TrialController;

/**
 * Tela de trial encerrado e catálogo de planos (TASK-08).
 *
 * A rota está na whitelist do TrialMiddleware: contas bloqueadas ou com trial
 * vencido continuam acessando esta página para entender o bloqueio e sair.
 *
 * @var \App\Core\Router $router
 */
$router->get('/trial-expirado', [TrialController::class, 'index'], ['session', 'auth']);
