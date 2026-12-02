<?php

declare(strict_types=1);

use App\Controllers\DocumentController;

/**
 * Documentos do negócio (TASK-14).
 *
 * O índice entrega o fragmento da aba "Documentos". Upload e exclusão são POST
 * com CSRF; o upload tem rate limit próprio. Download é autenticado e escopado
 * pela conta/negócio, com `attachment` no controller.
 *
 * @var \App\Core\Router $router
 */

$dealDocumentsLeitura = ['session', 'auth', 'trial'];
$dealDocumentsEscrita = ['session', 'auth', 'trial', 'csrf'];
$dealDocumentsUpload = ['session', 'auth', 'trial', 'csrf', 'rate:upload'];

$router->get('/funil/negocios/{id}/documentos', [DocumentController::class, 'index'], $dealDocumentsLeitura);
$router->post('/funil/negocios/{id}/documentos', [DocumentController::class, 'store'], $dealDocumentsUpload);
$router->get('/funil/negocios/{id}/documentos/{docId}', [DocumentController::class, 'download'], $dealDocumentsLeitura);
$router->post('/funil/negocios/{id}/documentos/{docId}/excluir', [DocumentController::class, 'destroy'], $dealDocumentsEscrita);
