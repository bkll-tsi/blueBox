<?php

declare(strict_types=1);

use App\Controllers\DealDetailController;

/**
 * Detalhe do negócio (TASK-12): shell, Resumo e Histórico.
 *
 * Somente leitura. O modal usa a mesma rota com `?modal=1`; a paginação do
 * histórico é servida por fragmento HTML em `{id}/historico?pagina=N`.
 *
 * @var \App\Core\Router $router
 */

$dealDetailLeitura = ['session', 'auth', 'trial'];

$router->get('/funil/negocios/{id}', [DealDetailController::class, 'show'], $dealDetailLeitura);
$router->get('/funil/negocios/{id}/historico', [DealDetailController::class, 'history'], $dealDetailLeitura);
$router->get('/funil/negocios/{id}/historico/aba', [DealDetailController::class, 'historyTab'], $dealDetailLeitura);
