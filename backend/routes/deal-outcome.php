<?php

declare(strict_types=1);

use App\Controllers\DealOutcomeController;

/**
 * Ganho e perda do negócio (TASK-18).
 *
 * O GET entrega o fragmento da barra de ações do Resumo; os POSTs fecham o
 * negócio. A autorização é repetida no controller/serviço (o middleware `perm`
 * permanece declarado para a implementação definitiva da base).
 *
 * @var \App\Core\Router $router
 */

$dealOutcomeLeitura = ['session', 'auth', 'trial'];
$dealOutcomeEscrita = ['session', 'auth', 'trial', 'csrf', 'perm:negocio.fechar'];

$router->get('/funil/negocios/{id}/acoes', [DealOutcomeController::class, 'actions'], $dealOutcomeLeitura);
$router->post('/funil/negocios/{id}/ganho', [DealOutcomeController::class, 'win'], $dealOutcomeEscrita);
$router->post('/funil/negocios/{id}/perdido', [DealOutcomeController::class, 'lose'], $dealOutcomeEscrita);
$router->post('/funil/negocios/{id}/motivos', [DealOutcomeController::class, 'storeReason'], $dealOutcomeEscrita);
$router->post('/funil/negocios/{id}/motivos/excluir', [DealOutcomeController::class, 'destroyReasons'], $dealOutcomeEscrita);
$router->post('/funil/negocios/{id}/motivos/{motivoId}/excluir', [DealOutcomeController::class, 'destroyReason'], $dealOutcomeEscrita);
