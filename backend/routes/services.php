<?php

declare(strict_types=1);

use App\Controllers\ServiceCatalogController;

/**
 * Catálogo de serviços: listagem, CRUD e exclusão lógica (TASK-10).
 *
 * A leitura é liberada a administrador e colaborador. As rotas de escrita são
 * protegidas por CSRF e o controller reforça a exigência de administrador.
 *
 * @var \App\Core\Router $router
 */

$servicoEscrita = ['session', 'auth', 'trial', 'csrf', 'perm:servico.escrever'];

$router->get('/servicos', [ServiceCatalogController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/servicos', [ServiceCatalogController::class, 'store'], $servicoEscrita);
$router->post('/servicos/{id}', [ServiceCatalogController::class, 'update'], $servicoEscrita);
$router->post('/servicos/{id}/excluir', [ServiceCatalogController::class, 'destroy'], $servicoEscrita);
