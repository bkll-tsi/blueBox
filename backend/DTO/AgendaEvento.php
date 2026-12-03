<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\ExecucaoServico;
use App\Models\Tarefa;

/**
 * Evento unificado da Agenda (TASK-22).
 *
 * A Agenda é uma visão derivada: este DTO apenas transporta o que já existe
 * em tarefas, negócios e execuções. Nenhuma chave financeira (`valor`,
 * `total`, `previsao_ponderada`, etc.) faz parte do contrato — nem para o
 * administrador.
 */
final readonly class AgendaEvento
{
    public const TIPO_TAREFA = 'tarefa';
    public const TIPO_PREVISAO = 'previsao';
    public const TIPO_EXECUCAO = 'execucao';

    public const TIPOS = [
        self::TIPO_TAREFA,
        self::TIPO_PREVISAO,
        self::TIPO_EXECUCAO,
    ];

    public const STATUS_PENDENTES = [
        self::TIPO_TAREFA => ['pendente'],
        self::TIPO_PREVISAO => ['aberto'],
        self::TIPO_EXECUCAO => [
            ExecucaoServico::STATUS_PLANEJADO,
            ExecucaoServico::STATUS_EM_EXECUCAO,
            ExecucaoServico::STATUS_PAUSADO,
        ],
    ];

    public function __construct(
        public string $id,
        public string $tipo,
        public string $data,
        public ?string $hora,
        public string $titulo,
        public int $negocioId,
        public string $cliente,
        public int $responsavelId,
        public string $responsavel,
        public string $status,
        public bool $atrasado,
        public string $url,
    ) {}

    public static function deTarefa(Tarefa $tarefa, string $cliente): self
    {
        return new self(
            id: 'tarefa-' . $tarefa->id,
            tipo: self::TIPO_TAREFA,
            data: $tarefa->prazo?->format('Y-m-d') ?? '',
            hora: $tarefa->prazo?->format('H:i'),
            titulo: $tarefa->titulo,
            negocioId: $tarefa->negocioId,
            cliente: $cliente,
            responsavelId: $tarefa->responsavelId,
            responsavel: $tarefa->responsavelCompleto(),
            status: $tarefa->status,
            atrasado: false,
            url: '/funil/negocios/' . $tarefa->negocioId . '?aba=resumo',
        );
    }

    public static function deExecucao(ExecucaoServico $execucao): self
    {
        $servico = trim((string) $execucao->servicoNome);
        $cliente = trim((string) $execucao->clienteNome);
        $titulo = trim($servico . ($servico !== '' && $cliente !== '' ? ' · ' : '') . $cliente);

        return new self(
            id: 'execucao-' . $execucao->id,
            tipo: self::TIPO_EXECUCAO,
            data: $execucao->prazo?->format('Y-m-d') ?? '',
            hora: null,
            titulo: $titulo !== '' ? $titulo : 'Execução de serviço',
            negocioId: $execucao->negocioId,
            cliente: $cliente,
            responsavelId: $execucao->responsavelId,
            responsavel: trim((string) $execucao->responsavelNome . ' ' . (string) $execucao->responsavelSobrenome),
            status: $execucao->status,
            atrasado: false,
            url: '/servicos/execucao?execucao=' . $execucao->id,
        );
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            self::TIPO_TAREFA => 'Tarefa',
            self::TIPO_PREVISAO => 'Previsão de fechamento',
            self::TIPO_EXECUCAO => 'Execução',
            default => 'Compromisso',
        };
    }

    public function statusLabel(): string
    {
        if ($this->tipo === self::TIPO_TAREFA) {
            return $this->status === Tarefa::STATUS_PENDENTE ? 'Pendente' : ucfirst($this->status);
        }

        if ($this->tipo === self::TIPO_PREVISAO) {
            return 'Aberto';
        }

        return match ($this->status) {
            ExecucaoServico::STATUS_PLANEJADO => 'Planejado',
            ExecucaoServico::STATUS_EM_EXECUCAO => 'Em execução',
            ExecucaoServico::STATUS_PAUSADO => 'Pausado',
            ExecucaoServico::STATUS_CONCLUIDO => 'Concluído',
            ExecucaoServico::STATUS_CANCELADO => 'Cancelado',
            default => ucfirst($this->status),
        };
    }

    /**
     * Evento ainda pendente para fins de atraso. As consultas já excluem os
     * estados finais; a checagem aqui protege a regra de negócio no domínio.
     */
    public function estaPendente(): bool
    {
        return in_array($this->status, self::STATUS_PENDENTES[$this->tipo] ?? [], true);
    }

    public function comAtraso(bool $atrasado): self
    {
        if ($atrasado === $this->atrasado) {
            return $this;
        }

        return new self(
            id: $this->id,
            tipo: $this->tipo,
            data: $this->data,
            hora: $this->hora,
            titulo: $this->titulo,
            negocioId: $this->negocioId,
            cliente: $this->cliente,
            responsavelId: $this->responsavelId,
            responsavel: $this->responsavel,
            status: $this->status,
            atrasado: $atrasado,
            url: $this->url,
        );
    }

    /**
     * Contrato de saída JSON/view. Não inclui chave financeira alguma.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'data' => $this->data,
            'hora' => $this->hora,
            'titulo' => $this->titulo,
            'negocio_id' => $this->negocioId,
            'cliente' => $this->cliente,
            'responsavel_id' => $this->responsavelId,
            'responsavel' => $this->responsavel,
            'status' => $this->status,
            'atrasado' => $this->atrasado,
            'url' => $this->url,
        ];
    }
}
