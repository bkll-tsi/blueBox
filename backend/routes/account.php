<?php

declare(strict_types=1);

use App\Controllers\AccountController;

/**
 * Dados cadastrais, status e alteração de porte da conta (TASK-07).
 *
 * O TrialMiddleware já libera GET /configuracoes/conta para contas
 * bloqueadas/trial vencido, permitindo exibir o status e a orientação.
 *
 * @var \App\Core\Router $router
 */

$adminMiddleware = ['session', 'auth', 'trial', 'csrf'];

$router->get('/configuracoes/conta', [AccountController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/configuracoes/conta', [AccountController::class, 'update'], $adminMiddleware);
$router->post('/configuracoes/conta/porte', [AccountController::class, 'changePorte'], $adminMiddleware);
