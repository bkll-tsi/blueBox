<?php

declare(strict_types=1);

use App\Controllers\TaskController;

/**
 * Tarefas do negócio (TASK-13).
 *
 * O índice entrega o fragmento da seção "Tarefas" do Resumo. As escritas são
 * POST tradicionais/JSON com CSRF; a conclusão também é POST (nunca GET).
 *
 * @var \App\Core\Router $router
 */

$dealTasksLeitura = ['session', 'auth', 'trial'];
$dealTasksEscrita = ['session', 'auth', 'trial', 'csrf'];

$router->get('/funil/negocios/{id}/tarefas', [TaskController::class, 'index'], $dealTasksLeitura);
$router->post('/funil/negocios/{id}/tarefas', [TaskController::class, 'store'], $dealTasksEscrita);
$router->post('/funil/negocios/{id}/tarefas/{tarefaId}', [TaskController::class, 'update'], $dealTasksEscrita);
$router->post('/funil/negocios/{id}/tarefas/{tarefaId}/excluir', [TaskController::class, 'destroy'], $dealTasksEscrita);
