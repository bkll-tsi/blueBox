<?php

declare(strict_types=1);

/**
 * Credenciais padrão para o MySQL do XAMPP.
 * Em ambiente local, copie config.local.example.php para config.local.php e ajuste.
 */
return [
    'host' => getenv('BLUEBOX_DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('BLUEBOX_DB_PORT') ?: 3306),
    'database' => getenv('BLUEBOX_DB_DATABASE') ?: 'bluebox',
    'username' => getenv('BLUEBOX_DB_USERNAME') ?: 'root',
    'password' => getenv('BLUEBOX_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
