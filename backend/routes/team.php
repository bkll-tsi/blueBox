<?php

declare(strict_types=1);

use App\Controllers\TeamController;

/**
 * Equipe, convites, vagas e permissões (TASK-06).
 *
 * @var \App\Core\Router $router
 */

$adminMiddleware = ['session', 'auth', 'trial', 'csrf'];

$router->get('/configuracoes/equipe', [TeamController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/configuracoes/equipe/convites', [TeamController::class, 'invite'], $adminMiddleware);
$router->post('/configuracoes/equipe/convites/{id}/cancelar', [TeamController::class, 'cancelInvite'], $adminMiddleware);
$router->post('/configuracoes/equipe/convites/{id}/reenviar', [TeamController::class, 'resendInvite'], $adminMiddleware);
$router->post('/configuracoes/equipe/{id}/permissoes', [TeamController::class, 'updatePermissions'], $adminMiddleware);
$router->post('/configuracoes/equipe/{id}/remover', [TeamController::class, 'remove'], $adminMiddleware);
$router->post('/configuracoes/equipe/{id}/reativar', [TeamController::class, 'reactivate'], $adminMiddleware);
