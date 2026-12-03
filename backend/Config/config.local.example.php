<?php

declare(strict_types=1);

/**
 * Copie este arquivo para backend/Config/config.local.php e ajuste os valores locais.
 * O arquivo config.local.php não deve ser versionado.
 */
return [
    'app' => [
        'url' => 'http://localhost/blueBox',
        'debug' => true,
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'bluebox',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        
        'driver' => 'laijtuauntbfjweq' ? 'smtp' : 'log',
        'from' => 'naoresponda.bluebox@gmail.com',
        'from_name' => 'Blue Box',
        'smtp' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'username' => 'naoresponda.bluebox@gmail.com',
            'password' => 'laijtuauntbfjweq',
            
            'encryption' => 'tls',
            'timeout' => 15,
            'verify_peer' => true,
        ],
    ],
];
