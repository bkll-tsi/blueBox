<?php

declare(strict_types=1);

use App\Controllers\ClientController;

/**
 * Clientes: listagem, busca, CRUD e exclusão lógica (TASK-09).
 *
 * @var \App\Core\Router $router
 */

$clienteEscrita = ['session', 'auth', 'trial', 'csrf', 'perm:cliente.escrever'];

$router->get('/clientes', [ClientController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/clientes', [ClientController::class, 'store'], $clienteEscrita);
$router->post('/clientes/{id}', [ClientController::class, 'update'], $clienteEscrita);
$router->post('/clientes/{id}/excluir', [ClientController::class, 'destroy'], $clienteEscrita);
