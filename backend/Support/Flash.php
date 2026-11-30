<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Mensagens flash (PRG).
 */
final class Flash
{
    public static function success(string $message): void
    {
        self::push('success', $message);
    }

    public static function error(string $message): void
    {
        self::push('error', $message);
    }

    public static function warning(string $message): void
    {
        self::push('warning', $message);
    }

    public static function info(string $message): void
    {
        self::push('info', $message);
    }

    /**
     * @return array<int, array{type:string,message:string}>
     */
    public static function get(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }

        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return is_array($messages) ? $messages : [];
    }

    private static function push(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}
