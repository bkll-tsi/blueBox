<?php

declare(strict_types=1);

use App\Controllers\ExecutionController;

/**
 * Serviços em execução (TASK-19).
 *
 * A leitura é liberada a administrador e colaborador. O POST de atualização
 * exige CSRF e o controller reforça que somente o administrador escreve.
 *
 * @var \App\Core\Router $router
 */

$router->get('/servicos/execucao', [ExecutionController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/servicos/execucao/{id}', [ExecutionController::class, 'update'], ['session', 'auth', 'trial', 'csrf']);
