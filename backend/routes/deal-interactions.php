<?php

declare(strict_types=1);

use App\Controllers\InteractionController;

/**
 * Histórico manual de WhatsApp do negócio (TASK-16).
 *
 * O índice entrega o fragmento da aba WhatsApp; o registro usa CSRF e rate
 * limit padrão por IP. Não existe PUT/DELETE no MVP: a interação é imutável.
 * O alias `/whatsapp` atende o encaixe assíncrono do detalhe (TASK-12), que
 * aponta para o nome da aba; ambas as rotas entregam o mesmo fragmento.
 *
 * @var \App\Core\Router $router
 */

$dealInteractionsLeitura = ['session', 'auth', 'trial'];
$dealInteractionsEscrita = ['session', 'auth', 'trial', 'csrf', 'rate:padrao'];

$router->get('/funil/negocios/{id}/interacoes', [InteractionController::class, 'index'], $dealInteractionsLeitura);
$router->get('/funil/negocios/{id}/whatsapp', [InteractionController::class, 'index'], $dealInteractionsLeitura);
$router->post('/funil/negocios/{id}/interacoes', [InteractionController::class, 'store'], $dealInteractionsEscrita);
