<?php

declare(strict_types=1);

namespace App\DTO;

use DateTimeImmutable;

/**
 * Item da lista "Atividades de hoje" do painel.
 *
 * Reúne tarefas pendentes com prazo hoje e negócios abertos com previsão de
 * fechamento para hoje. O DTO é a fronteira entre repositório e view: nenhum
 * campo financeiro é exposto aqui.
 */
final readonly class DashboardActivity
{
    public const TIPO_TAREFA = 'tarefa';
    public const TIPO_NEGOCIO = 'negocio';

    public function __construct(
        public string $tipo,
        public int $id,
        public int $negocioId,
        public string $titulo,
        public string $contexto,
        public ?DateTimeImmutable $dataHora,
        public string $horario,
        public bool $atrasada,
        public string $url,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'id' => $this->id,
            'negocio_id' => $this->negocioId,
            'titulo' => $this->titulo,
            'contexto' => $this->contexto,
            'horario' => $this->horario,
            'atrasada' => $this->atrasada,
            'url' => $this->url,
        ];
    }
}
