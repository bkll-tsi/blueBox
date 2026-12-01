<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Conta;
use App\Models\Usuario;
use RuntimeException;

/**
 * Usuário autenticado na requisição corrente.
 *
 * Os dados são recarregados do banco pelo AuthMiddleware a cada request;
 * nenhuma permissão é lida da sessão.
 */
final class Auth
{
    private static ?Usuario $user = null;

    public static function set(?Usuario $user): void
    {
        self::$user = $user;
    }

    public static function user(): ?Usuario
    {
        return self::$user;
    }

    /**
     * Use em controllers já protegidos pelo middleware `auth`.
     */
    public static function requireUser(): Usuario
    {
        if (self::$user === null) {
            throw new RuntimeException('Usuário não autenticado.');
        }

        return self::$user;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function id(): int
    {
        return self::$user?->id ?? 0;
    }

    public static function contaId(): int
    {
        return self::$user?->contaId ?? 0;
    }

    public static function conta(): ?Conta
    {
        return self::$user?->conta;
    }

    public static function isAdmin(): bool
    {
        return self::$user?->isAdmin() ?? false;
    }
}
