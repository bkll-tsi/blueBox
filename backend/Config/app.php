<?php

declare(strict_types=1);

/**
 * Configurações gerais da aplicação.
 * Valores podem ser sobrescritos por backend/Config/config.local.php e variáveis de ambiente.
 */
return [
    'name' => 'Blue Box',
    'env' => getenv('BLUEBOX_ENV') ?: 'local',
    'debug' => filter_var(getenv('BLUEBOX_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) (getenv('BLUEBOX_APP_URL') ?: 'http://localhost/blueBox'), '/'),
    'timezone' => 'America/Sao_Paulo',
    'trial_days' => 14,
    'dashboard_meta_centavos' => 41_600_000,
    'email_code_minutes' => 30,
    'email_code_attempts' => 5,
    'email_code_resend_per_day' => 5,
    'password_min' => 12,
    'password_max' => 128,
];
