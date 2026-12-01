<?php

declare(strict_types=1);

namespace App\DTO;

use DateTimeImmutable;

/**
 * Linha da equipe na tela de configurações.
 *
 * Reúne administrador, colaborador e convite pendente no mesmo formato,
 * sem expor token, senha ou qualquer dado de outra conta.
 */
final readonly class TeamMember
{
    public function __construct(
        public int $id,
        public string $tipo,
        public string $nome,
        public string $sobrenome,
        public string $email,
        public string $papel,
        public string $status,
        public bool $podeEditarNegocio,
        public bool $podeExcluirNegocio,
        public bool $podeFecharNegocio,
        public ?DateTimeImmutable $expiraEm,
        public ?DateTimeImmutable $ultimoAcessoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            tipo: (string) ($row['tipo'] ?? 'usuario'),
            nome: (string) ($row['nome'] ?? ''),
            sobrenome: (string) ($row['sobrenome'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            papel: (string) ($row['papel'] ?? 'colaborador'),
            status: (string) ($row['status'] ?? 'pendente'),
            podeEditarNegocio: (bool) (int) ($row['pode_editar_negocio'] ?? 0),
            podeExcluirNegocio: (bool) (int) ($row['pode_excluir_negocio'] ?? 0),
            podeFecharNegocio: (bool) (int) ($row['pode_fechar_negocio'] ?? 0),
            expiraEm: self::date($row['expira_em'] ?? null),
            ultimoAcessoEm: self::date($row['ultimo_acesso_em'] ?? null),
        );
    }

    public function isAdmin(): bool
    {
        return $this->papel === 'administrador';
    }

    public function isConvite(): bool
    {
        return $this->tipo === 'convite';
    }

    public function isAtivo(): bool
    {
        return $this->status === 'ativo';
    }

    public function isInativo(): bool
    {
        return $this->status === 'inativo';
    }

    public function isPendente(): bool
    {
        return $this->status === 'pendente';
    }

    public function nomeCompleto(): string
    {
        return trim($this->nome . ' ' . $this->sobrenome);
    }

    public function iniciais(): string
    {
        $nome = $this->nome !== '' ? $this->nome : $this->email;
        $sobrenome = $this->sobrenome;
        $primeira = mb_substr($nome, 0, 1, 'UTF-8');
        $segunda = $sobrenome !== '' ? mb_substr($sobrenome, 0, 1, 'UTF-8') : '';

        return mb_strtoupper($primeira . $segunda, 'UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'nome' => $this->nome,
            'sobrenome' => $this->sobrenome,
            'email' => $this->email,
            'papel' => $this->papel,
            'status' => $this->status,
            'pode_editar_negocio' => $this->podeEditarNegocio,
            'pode_excluir_negocio' => $this->podeExcluirNegocio,
            'pode_fechar_negocio' => $this->podeFecharNegocio,
            'expira_em' => $this->expiraEm?->format('Y-m-d H:i:s'),
            'ultimo_acesso_em' => $this->ultimoAcessoEm?->format('Y-m-d H:i:s'),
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
