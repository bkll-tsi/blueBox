<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Notificação interna de um usuário.
 *
 * Hoje é usada para menções em comentários, mas o tipo fica no registro para
 * permitir novos eventos sem alterar o contrato de leitura.
 */
final readonly class Notificacao
{
    public function __construct(
        public int $id,
        public int $contaId,
        public int $usuarioId,
        public int $negocioId,
        public ?int $comentarioId,
        public string $tipo,
        public string $titulo,
        public string $mensagem,
        public string $url,
        public ?DateTimeImmutable $lidaEm,
        public ?DateTimeImmutable $criadoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            usuarioId: (int) ($row['usuario_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            comentarioId: isset($row['comentario_id']) && $row['comentario_id'] !== null
                ? (int) $row['comentario_id']
                : null,
            tipo: (string) ($row['tipo'] ?? 'mencao'),
            titulo: (string) ($row['titulo'] ?? ''),
            mensagem: (string) ($row['mensagem'] ?? ''),
            url: (string) ($row['url'] ?? ''),
            lidaEm: self::date($row['lida_em'] ?? null),
            criadoEm: self::date($row['criado_em'] ?? null),
        );
    }

    public function isLida(): bool
    {
        return $this->lidaEm !== null;
    }

    /**
     * Destino de navegação da notificação.
     *
     * Menções abrem o card como modal sobre o funil. Notificações antigas que
     * foram gravadas apontando direto para o detalhe são normalizadas aqui.
     */
    public function urlDestino(): string
    {
        if ($this->tipo === 'mencao' && $this->negocioId > 0) {
            return url('/funil?negocio=' . $this->negocioId . '&aba=historico');
        }

        return $this->url;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'usuario_id' => $this->usuarioId,
            'negocio_id' => $this->negocioId,
            'comentario_id' => $this->comentarioId,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'mensagem' => $this->mensagem,
            'url' => $this->url,
            'lida_em' => $this->lidaEm?->format('Y-m-d H:i:s'),
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'lida' => $this->isLida(),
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
