<?php

declare(strict_types=1);

use App\Controllers\SignupController;

/** @var \App\Core\Router $router */

$router->get('/cadastro/responsavel', [SignupController::class, 'step1'], ['session']);
$router->post('/cadastro/responsavel', [SignupController::class, 'storeStep1'], ['session', 'csrf', 'rate:cadastro:ip']);

$router->get('/cadastro/empresa', [SignupController::class, 'step2'], ['session']);
$router->post('/cadastro/empresa', [SignupController::class, 'storeStep2'], ['session', 'csrf']);

$router->get('/cadastro/confirmar', [SignupController::class, 'step3'], ['session']);
$router->post('/cadastro/confirmar', [SignupController::class, 'confirm'], ['session', 'csrf', 'rate:confirmacao:ip']);
$router->post('/cadastro/reenviar-codigo', [SignupController::class, 'resendCode'], ['session', 'csrf']);

$router->get('/cadastro/sucesso', [SignupController::class, 'success'], ['session']);
