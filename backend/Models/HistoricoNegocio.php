<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Evento imutável da timeline do negócio.
 *
 * O histórico guarda apenas autoria, tipo, descrição e data. `dados_json`
 * nunca é exposto por esta entidade: além de não ser necessário na timeline,
 * ele pode conter payload legado com chaves financeiras.
 */
final readonly class HistoricoNegocio
{
    public function __construct(
        public int $id,
        public int $negocioId,
        public int $contaId,
        public ?int $usuarioId,
        public ?string $usuarioNome,
        public ?string $usuarioSobrenome,
        public string $tipo,
        public string $descricao,
        public ?DateTimeImmutable $criadoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            usuarioId: isset($row['usuario_id']) && $row['usuario_id'] !== null
                ? (int) $row['usuario_id']
                : null,
            usuarioNome: self::text($row['usuario_nome'] ?? null),
            usuarioSobrenome: self::text($row['usuario_sobrenome'] ?? null),
            tipo: (string) ($row['tipo'] ?? 'edicao'),
            descricao: (string) ($row['descricao'] ?? ''),
            criadoEm: self::date($row['criado_em'] ?? null),
        );
    }

    public function autor(): string
    {
        $nome = trim((string) $this->usuarioNome . ' ' . (string) $this->usuarioSobrenome);

        return $nome !== '' ? $nome : 'Sistema';
    }

    public function autorIniciais(): string
    {
        $nome = $this->autor();
        $partes = preg_split('/\s+/u', $nome) ?: [];
        $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : 'S';
        $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

        return mb_strtoupper($primeira . $segunda, 'UTF-8');
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            'criacao' => 'Criação',
            'etapa' => 'Etapa',
            'edicao' => 'Edição',
            'interacao' => 'Interação',
            'tarefa' => 'Tarefa',
            'documento' => 'Documento',
            'proposta' => 'Proposta',
            'pessoa' => 'Pessoa',
            'ganho' => 'Ganho',
            'perda' => 'Perda',
            default => ucfirst($this->tipo),
        };
    }

    public function tipoTom(): string
    {
        return match ($this->tipo) {
            'criacao' => 'success',
            'etapa' => 'primary',
            'interacao' => 'info',
            'tarefa' => 'warning',
            'documento' => 'neutral',
            'proposta' => 'primary',
            'pessoa' => 'neutral',
            'ganho' => 'success',
            'perda' => 'danger',
            default => 'neutral',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'negocio_id' => $this->negocioId,
            'usuario_id' => $this->usuarioId,
            'autor' => $this->autor(),
            'autor_iniciais' => $this->autorIniciais(),
            'tipo' => $this->tipo,
            'tipo_label' => $this->tipoLabel(),
            'descricao' => $this->descricao,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
        ];
    }

    private static function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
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
