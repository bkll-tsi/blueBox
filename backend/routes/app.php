<?php

declare(strict_types=1);

use App\Core\View;
use App\Support\Auth;

/** @var \App\Core\Router $router */

/*
 * Rotas provisórias da área autenticada.
 * Existem para fechar o fluxo de login/sessão e serão substituídas pelo
 * painel definitivo nas próximas entregas.
 */

$router->get('/painel', static function (): void {
    View::render('painel', [
        'pageTitle' => 'Painel — Blue Box',
        'usuario' => Auth::requireUser(),
    ], 'auth');
}, ['session', 'auth', 'trial']);

$router->get('/trial-expirado', static function (): void {
    View::render('trial-expirado', [
        'pageTitle' => 'Teste encerrado — Blue Box',
        'usuario' => Auth::requireUser(),
    ], 'auth');
}, ['session', 'auth']);
