<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CommentContent;
use DateTimeImmutable;

/**
 * Comentário publicado por um usuário no negócio (TASK-12).
 *
 * Diferente do histórico do sistema, o comentário pertence ao autor e pode ser
 * editado ou excluído apenas por ele. O conteúdo é armazenado já sanitizado.
 */
final readonly class ComentarioNegocio
{
    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public int $usuarioId,
        public ?string $usuarioNome,
        public ?string $usuarioSobrenome,
        public string $conteudo,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $atualizadoEm,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            usuarioId: (int) ($row['usuario_id'] ?? 0),
            usuarioNome: self::text($row['usuario_nome'] ?? null),
            usuarioSobrenome: self::text($row['usuario_sobrenome'] ?? null),
            conteudo: CommentContent::sanitize($row['conteudo'] ?? ''),
            criadoEm: self::date($row['criado_em'] ?? null),
            atualizadoEm: self::date($row['atualizado_em'] ?? null),
        );
    }

    public function autor(): string
    {
        $nome = trim((string) $this->usuarioNome . ' ' . (string) $this->usuarioSobrenome);

        return $nome !== '' ? $nome : 'Usuário';
    }

    public function autorIniciais(): string
    {
        $partes = preg_split('/\s+/u', $this->autor()) ?: [];
        $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : '?';
        $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

        $iniciais = mb_strtoupper($primeira . $segunda, 'UTF-8');

        return $iniciais !== '' ? $iniciais : '?';
    }

    public function podeEditar(Usuario $usuario): bool
    {
        return $this->usuarioId === $usuario->id;
    }

    public function foiEditado(): bool
    {
        return $this->atualizadoEm !== null
            && $this->criadoEm !== null
            && $this->atualizadoEm > $this->criadoEm;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'usuario_id' => $this->usuarioId,
            'autor' => $this->autor(),
            'autor_iniciais' => $this->autorIniciais(),
            'conteudo' => $this->conteudo,
            'conteudo_texto' => CommentContent::plainText($this->conteudo),
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'atualizado_em' => $this->atualizadoEm?->format('Y-m-d H:i:s'),
            'editado' => $this->foiEditado(),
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
