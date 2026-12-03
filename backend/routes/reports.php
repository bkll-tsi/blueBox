<?php

declare(strict_types=1);

use App\Controllers\ReportController;

/**
 * Relatórios e indicadores (TASK-21).
 *
 * Leitura autenticada, com escopo por papel aplicado no ReportService. O
 * endpoint JSON devolve somente os dados agregados e nunca valores ao
 * colaborador.
 *
 * @var \App\Core\Router $router
 */
$router->get('/relatorios', [ReportController::class, 'index'], ['session', 'auth', 'trial']);
$router->get('/relatorios/dados', [ReportController::class, 'data'], ['session', 'auth', 'trial']);
