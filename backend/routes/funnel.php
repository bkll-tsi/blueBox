<?php

declare(strict_types=1);

use App\Controllers\DealWriteController;
use App\Controllers\FunnelController;

/**
 * Funil de vendas (TASK-11): quadro, CRUD do negócio e movimentação.
 *
 * Leitura e movimentação são liberadas a administrador e colaborador. As
 * escritas de edição/exclusão também passam pela matriz do PermissionService
 * dentro do controller; o middleware `perm` permanece na rota para a
 * implementação definitiva da base.
 *
 * @var \App\Core\Router $router
 */

$funilLeitura = ['session', 'auth', 'trial'];
$funilCriacao = ['session', 'auth', 'trial', 'csrf', 'perm:negocio.criar'];
$funilEdicao = ['session', 'auth', 'trial', 'csrf', 'perm:negocio.editar'];
$funilExclusao = ['session', 'auth', 'trial', 'csrf', 'perm:negocio.excluir'];
$funilMovimento = ['session', 'auth', 'trial', 'csrf', 'perm:negocio.mover'];

$router->get('/funil', [FunnelController::class, 'index'], $funilLeitura);
$router->post('/funil/negocios', [DealWriteController::class, 'store'], $funilCriacao);
$router->post('/funil/negocios/{id}', [DealWriteController::class, 'update'], $funilEdicao);
$router->post('/funil/negocios/{id}/excluir', [DealWriteController::class, 'destroy'], $funilExclusao);
$router->post('/funil/negocios/{id}/etapa', [DealWriteController::class, 'moveStage'], $funilMovimento);
