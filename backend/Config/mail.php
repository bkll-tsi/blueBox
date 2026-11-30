<?php

declare(strict_types=1);

/**
 * Configuração de e-mail.
 *
 * driver:
 *   - log  → grava em storage/logs/mail.log (padrão local);
 *   - mail → usa mail() do PHP (exige SMTP configurado no php.ini);
 *   - smtp → conecta direto ao servidor configurado em "smtp".
 */
return [
    'driver' => getenv('BLUEBOX_MAIL_DRIVER') ?: 'log',
    'from' => getenv('BLUEBOX_MAIL_FROM') ?: 'no-reply@bluebox.local',
    'from_name' => getenv('BLUEBOX_MAIL_FROM_NAME') ?: 'Blue Box',
    'smtp' => [
        'host' => getenv('BLUEBOX_SMTP_HOST') ?: '',
        'port' => (int) (getenv('BLUEBOX_SMTP_PORT') ?: 587),
        'username' => getenv('BLUEBOX_SMTP_USERNAME') ?: '',
        'password' => getenv('BLUEBOX_SMTP_PASSWORD') ?: '',
        'encryption' => getenv('BLUEBOX_SMTP_ENCRYPTION') ?: 'tls',
        'timeout' => (int) (getenv('BLUEBOX_SMTP_TIMEOUT') ?: 15),
        'verify_peer' => filter_var(getenv('BLUEBOX_SMTP_VERIFY_PEER') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    ],
];
