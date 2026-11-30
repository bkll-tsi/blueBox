<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

/**
 * Logs de aplicação e segurança.
 * Nunca grava senha, código de confirmação, token ou hash.
 */
final class Logger
{
    /** @param array<string, mixed> $context */
    public static function app(string $message, array $context = []): void
    {
        self::write('app', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function security(string $message, array $context = []): void
    {
        self::write('security', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private static function write(string $channel, string $message, array $context): void
    {
        try {
            $dir = BASE_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            $line = sprintf(
                "[%s] %s%s\n",
                date('Y-m-d H:i:s'),
                $message,
                $context === [] ? '' : ' ' . json_encode(self::redact($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );

            file_put_contents($dir . '/' . $channel . '-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // Log nunca deve derrubar a requisição.
        }
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function redact(array $context): array
    {
        $blocked = ['senha', 'password', 'senha_hash', 'password_hash', 'codigo', 'code', 'codigo_hash', 'token', 'token_hash', '_csrf'];

        foreach ($context as $key => $value) {
            $normalized = strtolower((string) $key);
            foreach ($blocked as $needle) {
                if (str_contains($normalized, $needle)) {
                    $context[$key] = '[REDACTED]';
                    continue 2;
                }
            }

            if (is_array($value)) {
                $context[$key] = self::redact($value);
            }
        }

        return $context;
    }
}
