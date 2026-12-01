<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\Usuario;

/**
 * Resultado de uma tentativa de autenticação.
 */
final readonly class LoginResult
{
    private function __construct(
        public bool $ok,
        public ?Usuario $usuario,
        public ?string $destino,
        public ?string $erro,
        public ?string $codigo,
        public ?int $retryAfter,
    ) {}

    public static function sucesso(Usuario $usuario, string $destino): self
    {
        return new self(
            ok: true,
            usuario: $usuario,
            destino: $destino,
            erro: null,
            codigo: null,
            retryAfter: null,
        );
    }

    public static function falha(string $codigo, string $erro, ?int $retryAfter = null): self
    {
        return new self(
            ok: false,
            usuario: null,
            destino: null,
            erro: $erro,
            codigo: $codigo,
            retryAfter: $retryAfter,
        );
    }
}
