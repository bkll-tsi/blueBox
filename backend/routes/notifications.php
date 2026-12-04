<?php

declare(strict_types=1);

use App\Controllers\NotificationController;

/**
 * Notificações internas (menções em comentários).
 *
 * @var \App\Core\Router $router
 */

$router->post('/notificacoes/ler', [NotificationController::class, 'markAllRead'], ['session', 'auth', 'trial', 'csrf']);
