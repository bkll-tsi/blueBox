<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Contagens dos dados que serão anonimizados/removidos na exclusão de conta.
 *
 * Não carrega nenhum dado pessoal: apenas quantidades, para o relatório da
 * rotina de purga e do modo --dry-run.
 */
final readonly class AccountDeletionSummary
{
    public function __construct(
        public int $contaId,
        public int $usuarios = 0,
        public int $clientes = 0,
        public int $negocios = 0,
        public int $pessoas = 0,
        public int $interacoes = 0,
        public int $historico = 0,
        public int $execucoes = 0,
        public int $documentos = 0,
        public int $convites = 0,
    ) {}

    public static function vazio(int $contaId): self
    {
        return new self($contaId);
    }

    public function total(): int
    {
        return $this->usuarios
            + $this->clientes
            + $this->negocios
            + $this->pessoas
            + $this->interacoes
            + $this->historico
            + $this->execucoes
            + $this->documentos
            + $this->convites;
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'conta_id' => $this->contaId,
            'usuarios' => $this->usuarios,
            'clientes' => $this->clientes,
            'negocios' => $this->negocios,
            'pessoas' => $this->pessoas,
            'interacoes' => $this->interacoes,
            'historico' => $this->historico,
            'execucoes' => $this->execucoes,
            'documentos' => $this->documentos,
            'convites' => $this->convites,
        ];
    }
}
