<?php

declare(strict_types=1);

use App\Controllers\CommentController;

/**
 * Comentários da aba Histórico (TASK-12).
 *
 * Publicar exige apenas autenticação e CSRF. Edição/exclusão exigem que o
 * usuário seja o autor; a checagem acontece no servidor. O histórico do sistema
 * continua somente leitura e não possui rotas de escrita.
 *
 * @var \App\Core\Router $router
 */

$dealCommentsEscrita = ['session', 'auth', 'trial', 'csrf'];

$router->post('/funil/negocios/{id}/comentarios', [CommentController::class, 'store'], $dealCommentsEscrita);
$router->post('/funil/negocios/{id}/comentarios/{comentarioId}', [CommentController::class, 'update'], $dealCommentsEscrita);
$router->post('/funil/negocios/{id}/comentarios/{comentarioId}/excluir', [CommentController::class, 'destroy'], $dealCommentsEscrita);
