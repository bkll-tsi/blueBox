<?php

declare(strict_types=1);

use App\Controllers\ProposalController;

/**
 * Proposta comercial do negócio (TASK-15).
 *
 * O índice entrega o fragmento da aba "Proposta" para administrador e convidado
 * (sem valores para o convidado). O registro e a decisão de aprovação exigem
 * administrador; a solicitação de aprovação pertence ao convidado. Todas as
 * escritas usam CSRF e o controller reforça a autorização.
 *
 * @var \App\Core\Router $router
 */

$dealProposalsLeitura = ['session', 'auth', 'trial'];
$dealProposalsEscrita = ['session', 'auth', 'trial', 'csrf', 'perm:proposta.gerenciar'];
$dealProposalsSolicitacao = ['session', 'auth', 'trial', 'csrf'];

$router->get('/funil/negocios/{id}/propostas', [ProposalController::class, 'index'], $dealProposalsLeitura);
$router->post('/funil/negocios/{id}/propostas', [ProposalController::class, 'store'], $dealProposalsEscrita);
$router->post(
    '/funil/negocios/{id}/propostas/{propostaId}/aprovacao/solicitar',
    [ProposalController::class, 'requestApproval'],
    $dealProposalsSolicitacao
);
$router->post(
    '/funil/negocios/{id}/propostas/{propostaId}/aprovacao',
    [ProposalController::class, 'decideApproval'],
    $dealProposalsEscrita
);
