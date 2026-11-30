<?php

declare(strict_types=1);

require __DIR__ . '/backend/bootstrap.php';

use App\Core\Request;
use App\Core\Router;

$router = new Router();
require __DIR__ . '/backend/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', Request::pathFromGlobals());
