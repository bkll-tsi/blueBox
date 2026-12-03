<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Contato envolvido em um negócio (TASK-17).
 *
 * A pessoa pertence ao negócio — não ao cadastro de clientes. O contato
 * principal é o decisor/referência da negociação; no máximo um por negócio,
 * garantido pelo service dentro da mesma transação.
 */
final readonly class Pessoa
{
    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public string $nome,
        public ?string $email,
        public ?string $telefone,
        public ?string $cargo,
        public bool $principal,
        public ?int $criadoPor,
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
            negocioId: (int) ($row['negocio_id'] ?? 0),
            nome: (string) ($row['nome'] ?? ''),
            email: self::text($row['email'] ?? null),
            telefone: self::text($row['telefone'] ?? null),
            cargo: self::text($row['cargo'] ?? null),
            principal: (int) ($row['principal'] ?? 0) === 1,
            criadoPor: self::intOrNull($row['criado_por'] ?? null),
            criadoEm: self::date($row['criado_em'] ?? null),
        );
    }

    public function telefoneDigitos(): string
    {
        return preg_replace('/\D+/', '', (string) $this->telefone) ?? '';
    }

    public function telefoneFormatado(): ?string
    {
        $digitos = $this->telefoneDigitos();

        if ($digitos === '') {
            return null;
        }

        if (strlen($digitos) === 11) {
            return sprintf(
                '(%s) %s %s-%s',
                substr($digitos, 0, 2),
                substr($digitos, 2, 1),
                substr($digitos, 3, 4),
                substr($digitos, 7, 4)
            );
        }

        if (strlen($digitos) === 10) {
            return sprintf(
                '(%s) %s-%s',
                substr($digitos, 0, 2),
                substr($digitos, 2, 4),
                substr($digitos, 6, 4)
            );
        }

        return $this->telefone;
    }

    public function iniciais(): string
    {
        $partes = preg_split('/\s+/u', trim($this->nome)) ?: [];
        $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : '';
        $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

        $iniciais = mb_strtoupper($primeira . $segunda, 'UTF-8');

        return $iniciais !== '' ? $iniciais : '?';
    }

    /**
     * Representação segura para view/JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'telefone_digitos' => $this->telefoneDigitos(),
            'telefone_formatado' => $this->telefoneFormatado(),
            'cargo' => $this->cargo,
            'principal' => $this->principal,
            'criado_por' => $this->criadoPor,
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

    private static function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = (int) $value;

        return $value > 0 ? $value : null;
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
