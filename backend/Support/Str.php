<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Utilitários de texto e normalização.
 */
final class Str
{
    public static function collapseSpaces(?string $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return $value;
    }

    public static function lower(?string $value): string
    {
        return mb_strtolower(trim((string) $value), 'UTF-8');
    }

    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public static function length(?string $value): int
    {
        return mb_strlen(trim((string) $value), 'UTF-8');
    }

    public static function maskEmail(string $email): string
    {
        $email = trim($email);
        $at = strpos($email, '@');

        if ($at === false || $at < 1) {
            return $email;
        }

        $user = substr($email, 0, $at);
        $domain = substr($email, $at + 1);
        $visible = mb_substr($user, 0, 1, 'UTF-8');

        return $visible . str_repeat('*', max(2, mb_strlen($user, 'UTF-8') - 1)) . '@' . $domain;
    }
}
