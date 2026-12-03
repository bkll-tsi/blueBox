<?php

declare(strict_types=1);

use App\Controllers\AccountDeletionController;

/**
 * Exclusão de conta e purga de dados pessoais (TASK-24 — LGPD).
 *
 * O POST usa `auth` (não `trial`) porque a conta pode estar bloqueada por
 * trial/plano. O limite de senha é aplicado dentro do service, com a chave
 * `conta-exclusao:usuario:{id}`.
 *
 * A página de confirmação é pública: a sessão já foi destruída e nenhum dado
 * pessoal é exibido.
 *
 * @var \App\Core\Router $router
 */

$router->post(
    '/configuracoes/conta/excluir',
    [AccountDeletionController::class, 'request'],
    ['session', 'auth', 'csrf', 'perm:conta.excluir']
);

$router->get('/conta/exclusao-solicitada', [AccountDeletionController::class, 'confirmed']);
