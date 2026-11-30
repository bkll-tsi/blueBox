<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\Papel;
use App\Models\Enums\StatusUsuario;
use DateTimeImmutable;

/**
 * Usuário (administrador ou colaborador) e regras de autenticação.
 */
final readonly class Usuario
{
    public function __construct(
        public int $id,
        public int $contaId,
        public string $nome,
        public string $sobrenome,
        public string $email,
        public string $whatsapp,
        public Papel $papel,
        public StatusUsuario $status,
        public bool $podeEditarNegocio,
        public bool $podeExcluirNegocio,
        public bool $podeFecharNegocio,
        public ?DateTimeImmutable $emailConfirmadoEm,
        public int $sessionVersion,
        public ?DateTimeImmutable $ultimoAcessoEm,
        public Conta $conta,
        private string $senhaHash,
    ) {}

    /**
     * @param array<string, mixed> $row Linha com usuarios + contas.
     */
    public static function fromRow(array $row): self
    {
        $contaId = (int) ($row['conta_id'] ?? 0);

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: $contaId,
            nome: (string) ($row['nome'] ?? ''),
            sobrenome: (string) ($row['sobrenome'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            whatsapp: (string) ($row['whatsapp'] ?? ''),
            papel: Papel::from((string) ($row['papel'] ?? Papel::Colaborador->value)),
            status: StatusUsuario::from((string) ($row['status'] ?? StatusUsuario::Pendente->value)),
            podeEditarNegocio: (bool) (int) ($row['pode_editar_negocio'] ?? 0),
            podeExcluirNegocio: (bool) (int) ($row['pode_excluir_negocio'] ?? 0),
            podeFecharNegocio: (bool) (int) ($row['pode_fechar_negocio'] ?? 0),
            emailConfirmadoEm: self::date($row['email_confirmado_em'] ?? null),
            sessionVersion: (int) ($row['session_version'] ?? 0),
            ultimoAcessoEm: self::date($row['ultimo_acesso_em'] ?? null),
            conta: Conta::fromRow($row, $contaId),
            senhaHash: (string) ($row['senha_hash'] ?? ''),
        );
    }

    /**
     * Hash de senha é exposto apenas para o serviço de autenticação.
     */
    public function senhaHash(): string
    {
        return $this->senhaHash;
    }

    public function isAdmin(): bool
    {
        return $this->papel->isAdmin();
    }

    public function estaAtivo(): bool
    {
        return $this->status->isAtivo();
    }

    public function emailConfirmado(): bool
    {
        return $this->emailConfirmadoEm !== null;
    }

    /**
     * E-mail ainda pendente de confirmação (não revelar em caso de usuário inativo).
     */
    public function emailPendente(): bool
    {
        return $this->status->isPendente()
            || ($this->status !== StatusUsuario::Inativo && !$this->emailConfirmado());
    }

    public function podeAutenticar(): bool
    {
        return $this->estaAtivo()
            && $this->emailConfirmado()
            && !$this->conta->statusConta->isExcluido();
    }

    public function sessaoValida(int $sessionVersion): bool
    {
        return $sessionVersion > 0 && $this->sessionVersion === $sessionVersion;
    }

    public function pode(string $acao): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return match ($acao) {
            'negocio.editar' => $this->podeEditarNegocio,
            'negocio.excluir' => $this->podeExcluirNegocio,
            'negocio.fechar' => $this->podeFecharNegocio,
            default => false,
        };
    }

    /**
     * Representação segura para sessão, JSON e views. Nunca inclui senha_hash.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'nome' => $this->nome,
            'sobrenome' => $this->sobrenome,
            'email' => $this->email,
            'whatsapp' => $this->whatsapp,
            'papel' => $this->papel->value,
            'status' => $this->status->value,
            'pode_editar_negocio' => $this->podeEditarNegocio,
            'pode_excluir_negocio' => $this->podeExcluirNegocio,
            'pode_fechar_negocio' => $this->podeFecharNegocio,
            'email_confirmado_em' => $this->emailConfirmadoEm?->format('Y-m-d H:i:s'),
            'session_version' => $this->sessionVersion,
            'ultimo_acesso_em' => $this->ultimoAcessoEm?->format('Y-m-d H:i:s'),
            'conta' => $this->conta->toArray(),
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
