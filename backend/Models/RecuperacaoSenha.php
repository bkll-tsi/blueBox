<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Código de recuperação de senha.
 *
 * O hash do código nunca é exposto em toArray(); ele é usado apenas pelo
 * serviço de recuperação para comparar com hash_equals().
 */
final readonly class RecuperacaoSenha
{
    public function __construct(
        public int $id,
        public int $usuarioId,
        public string $codigoHash,
        public DateTimeImmutable $expiraEm,
        public int $tentativas,
        public ?DateTimeImmutable $usadoEm,
        public ?string $ip,
        public ?DateTimeImmutable $criadoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            usuarioId: (int) ($row['usuario_id'] ?? 0),
            codigoHash: (string) ($row['codigo_hash'] ?? ''),
            expiraEm: self::date($row['expira_em'] ?? null) ?? new DateTimeImmutable('@0'),
            tentativas: (int) ($row['tentativas'] ?? 0),
            usadoEm: self::date($row['usado_em'] ?? null),
            ip: isset($row['ip']) && $row['ip'] !== '' ? (string) $row['ip'] : null,
            criadoEm: self::date($row['criado_em'] ?? null),
        );
    }

    public function estaUsado(): bool
    {
        return $this->usadoEm !== null;
    }

    public function expirado(?DateTimeImmutable $agora = null): bool
    {
        return $this->expiraEm <= ($agora ?? new DateTimeImmutable());
    }

    public function podeValidar(int $maxTentativas, ?DateTimeImmutable $agora = null): bool
    {
        return !$this->estaUsado()
            && !$this->expirado($agora)
            && $this->tentativas < max(1, $maxTentativas);
    }

    /**
     * Representação segura para sessão, JSON e views. Nunca inclui codigo_hash.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->usuarioId,
            'expira_em' => $this->expiraEm->format('Y-m-d H:i:s'),
            'tentativas' => $this->tentativas,
            'usado_em' => $this->usadoEm?->format('Y-m-d H:i:s'),
            'ip' => $this->ip,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
        ];
    }

    private static function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
