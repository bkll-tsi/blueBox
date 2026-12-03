<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Interação manual de WhatsApp de um negócio (TASK-16).
 *
 * O registro é somente leitura depois de criado: não há chat, envio de mensagem
 * nem integração com a API do WhatsApp. O autor chega preenchido nas leituras
 * que fazem o join com `usuarios`; a data da interação pode ser retroativa, mas
 * nunca futura.
 */
final readonly class Interacao
{
    public const CANAL_WHATSAPP = 'whatsapp';

    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public string $canal,
        public string $resumo,
        public ?DateTimeImmutable $dataInteracao,
        public int $criadoPor,
        public ?DateTimeImmutable $criadoEm,
        public ?string $autorNome = null,
        public ?string $autorSobrenome = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $canal = self::text($row['canal'] ?? null) ?? self::CANAL_WHATSAPP;

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            canal: $canal === '' ? self::CANAL_WHATSAPP : $canal,
            resumo: (string) ($row['resumo'] ?? ''),
            dataInteracao: self::date($row['data_interacao'] ?? null),
            criadoPor: (int) ($row['criado_por'] ?? 0),
            criadoEm: self::date($row['criado_em'] ?? null),
            autorNome: self::text($row['autor_nome'] ?? null),
            autorSobrenome: self::text($row['autor_sobrenome'] ?? null),
        );
    }

    public function autorCompleto(): string
    {
        $nome = trim((string) $this->autorNome . ' ' . (string) $this->autorSobrenome);

        return $nome !== '' ? $nome : 'Usuário';
    }

    public function autorIniciais(): string
    {
        $partes = preg_split('/\s+/u', $this->autorCompleto()) ?: [];
        $primeira = isset($partes[0]) ? mb_substr($partes[0], 0, 1, 'UTF-8') : '?';
        $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';

        return mb_strtoupper($primeira . $segunda, 'UTF-8');
    }

    public function dataHora(): ?string
    {
        return $this->dataInteracao?->format('Y-m-d H:i:s');
    }

    public function dataHoraInput(): ?string
    {
        return $this->dataInteracao?->format('Y-m-d\TH:i');
    }

    /**
     * Representação segura para a fronteira de view/JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'conta_id' => $this->contaId,
            'negocio_id' => $this->negocioId,
            'canal' => $this->canal,
            'resumo' => $this->resumo,
            'data_interacao' => $this->dataInteracao?->format('Y-m-d H:i:s'),
            'data_interacao_input' => $this->dataHoraInput(),
            'criado_por' => $this->criadoPor,
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'autor' => $this->autorCompleto(),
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
