<?php

declare(strict_types=1);

use App\Controllers\PersonController;

/**
 * Pessoas do negócio (TASK-17).
 *
 * O índice entrega o fragmento da aba Pessoas. Cadastro e exclusão são POST com
 * CSRF; a exclusão é autorizada no servidor (administrador ou criador). Toda
 * operação é escopada pela conta autenticada e pelo negócio da URL.
 *
 * @var \App\Core\Router $router
 */

$dealPersonsLeitura = ['session', 'auth', 'trial'];
$dealPersonsEscrita = ['session', 'auth', 'trial', 'csrf'];

$router->get('/funil/negocios/{id}/pessoas', [PersonController::class, 'index'], $dealPersonsLeitura);
$router->post('/funil/negocios/{id}/pessoas', [PersonController::class, 'store'], $dealPersonsEscrita);
$router->post('/funil/negocios/{id}/pessoas/{pessoaId}/excluir', [PersonController::class, 'destroy'], $dealPersonsEscrita);
