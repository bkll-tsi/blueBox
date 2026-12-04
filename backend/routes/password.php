<?php

declare(strict_types=1);

use App\Controllers\PasswordController;

/** @var \App\Core\Router $router */

$router->get('/recuperar-senha', [PasswordController::class, 'showRequest'], ['session']);
$router->post('/recuperar-senha', [PasswordController::class, 'sendCode'], ['session', 'csrf', 'rate:recuperacao']);

$router->get('/redefinir-senha', [PasswordController::class, 'showReset'], ['session']);
$router->post('/redefinir-senha/validar', [PasswordController::class, 'verifyCode'], ['session', 'csrf', 'rate:recuperacao']);
$router->post('/redefinir-senha/reenviar', [PasswordController::class, 'resendCode'], ['session', 'csrf', 'rate:recuperacao']);
$router->post('/redefinir-senha', [PasswordController::class, 'reset'], ['session', 'csrf']);
$router->get('/senha-redefinida', [PasswordController::class, 'showSuccess'], ['session']);
