<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\StatusConvite;
use DateTimeImmutable;

/**
 * Convite de colaborador. O token opaco nunca é persistido nem exposto:
 * apenas token_hash existe no banco e fica fora de toArray().
 */
final readonly class Convite
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $email,
        public ?string $nome,
        public StatusConvite $status,
        public DateTimeImmutable $expiraEm,
        public bool $vagaReservada,
        public ?DateTimeImmutable $aceitoEm,
        public ?Conta $conta,
        public bool $contaExcluida,
        private string $tokenHash,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $contaId = (int) ($row['conta_id'] ?? 0);
        $status = StatusConvite::tryFrom((string) ($row['status'] ?? '')) ?? StatusConvite::Cancelado;
        $excluida = isset($row['conta_excluida_em']) && $row['conta_excluida_em'] !== null && $row['conta_excluida_em'] !== '';

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: $contaId,
            email: (string) ($row['email'] ?? ''),
            nome: isset($row['nome']) && $row['nome'] !== '' ? (string) $row['nome'] : null,
            status: $status,
            expiraEm: self::date($row['expira_em'] ?? null) ?? new DateTimeImmutable('@0'),
            vagaReservada: (bool) (int) ($row['vaga_reservada'] ?? 0),
            aceitoEm: self::date($row['aceito_em'] ?? null),
            conta: $contaId > 0 ? Conta::fromRow($row, $contaId) : null,
            contaExcluida: $excluida,
            tokenHash: (string) ($row['token_hash'] ?? ''),
        );
    }

    public function tokenHash(): string
    {
        return $this->tokenHash;
    }

    public function expirado(?DateTimeImmutable $agora = null): bool
    {
        if ($this->status->isExpirado()) {
            return true;
        }

        return $this->expiraEm <= ($agora ?? new DateTimeImmutable());
    }

    /**
     * Pendente, dentro do prazo e com a conta ainda existente.
     */
    public function podeSerAceito(?DateTimeImmutable $agora = null): bool
    {
        return $this->status->isPendente()
            && !$this->expirado($agora)
            && !$this->contaExcluida
            && $this->conta !== null
            && !$this->conta->statusConta->isExcluido();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'email' => $this->email,
            'nome' => $this->nome,
            'status' => $this->status->value,
            'expira_em' => $this->expiraEm->format('Y-m-d H:i:s'),
            'vaga_reservada' => $this->vagaReservada,
            'aceito_em' => $this->aceitoEm?->format('Y-m-d H:i:s'),
            'conta' => $this->conta?->toArray(),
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
