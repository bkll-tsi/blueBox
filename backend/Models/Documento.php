<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Documento anexado a um negócio (TASK-14).
 *
 * A entidade carrega apenas metadados. O conteúdo do arquivo nunca passa pelo
 * domínio; o service resolve o caminho absoluto a partir de `storage/` e valida
 * que ele continua dentro do diretório da conta/negócio.
 */
final readonly class Documento
{
    public const EXTENSOES = ['pdf', 'png', 'jpg', 'jpeg', 'docx'];

    public const TIPOS = [
        'proposta' => 'Proposta',
        'contrato' => 'Contrato',
        'foto' => 'Foto',
        'planta' => 'Planta',
        'outro' => 'Outro',
    ];

    public function __construct(
        public int $id,
        public int $contaId,
        public int $negocioId,
        public string $nomeOriginal,
        public string $nomeArmazenado,
        public string $caminho,
        public string $mime,
        public string $extensao,
        public int $tamanho,
        public int $enviadoPor,
        public ?DateTimeImmutable $criadoEm,
        public ?DateTimeImmutable $excluidoEm,
        public ?string $enviadoPorNome = null,
        public ?string $enviadoPorSobrenome = null,
        public ?string $nomeExibicao = null,
        public string $tipoDocumento = 'outro',
        public ?string $tipoDocumentoNome = null,
        public ?string $link = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $extensao = mb_strtolower((string) ($row['extensao'] ?? ''), 'UTF-8');
        $tipo = mb_strtolower(trim((string) ($row['tipo_documento'] ?? 'outro')), 'UTF-8');

        return new self(
            id: (int) ($row['id'] ?? 0),
            contaId: (int) ($row['conta_id'] ?? 0),
            negocioId: (int) ($row['negocio_id'] ?? 0),
            nomeOriginal: (string) ($row['nome_original'] ?? ''),
            nomeArmazenado: (string) ($row['nome_armazenado'] ?? ''),
            caminho: (string) ($row['caminho'] ?? ''),
            mime: (string) ($row['mime'] ?? ''),
            extensao: in_array($extensao, self::EXTENSOES, true) ? $extensao : '',
            tamanho: (int) ($row['tamanho'] ?? 0),
            enviadoPor: (int) ($row['enviado_por'] ?? 0),
            criadoEm: self::date($row['criado_em'] ?? null),
            excluidoEm: self::date($row['excluido_em'] ?? null),
            enviadoPorNome: self::text($row['enviado_por_nome'] ?? null),
            enviadoPorSobrenome: self::text($row['enviado_por_sobrenome'] ?? null),
            nomeExibicao: self::text($row['nome_exibicao'] ?? null),
            tipoDocumento: isset(self::TIPOS[$tipo]) ? $tipo : 'outro',
            tipoDocumentoNome: self::text($row['tipo_documento_nome'] ?? null),
            link: self::text($row['link'] ?? null),
        );
    }

    public function isLink(): bool
    {
        return $this->link !== null && $this->link !== '';
    }

    public function titulo(): string
    {
        $titulo = $this->nomeExibicao;

        if ($titulo === null || $titulo === '') {
            $titulo = $this->isLink() ? $this->link : $this->nomeOriginal;
        }

        $titulo = trim((string) $titulo);

        return $titulo !== '' ? $titulo : 'Documento';
    }

    public function tipoDocumentoLabel(): string
    {
        if ($this->tipoDocumento === 'outro' && $this->tipoDocumentoNome !== null) {
            return $this->tipoDocumentoNome;
        }

        return self::TIPOS[$this->tipoDocumento] ?? self::TIPOS['outro'];
    }

    public function estaExcluido(): bool
    {
        return $this->excluidoEm !== null;
    }

    public function enviadoPorCompleto(): string
    {
        $nome = trim((string) $this->enviadoPorNome . ' ' . (string) $this->enviadoPorSobrenome);

        return $nome !== '' ? $nome : 'Usuário';
    }

    public function extensaoLabel(): string
    {
        if ($this->isLink()) {
            return 'LINK';
        }

        return match ($this->extensao) {
            'jpg', 'jpeg' => 'JPG',
            'docx' => 'DOCX',
            default => mb_strtoupper($this->extensao, 'UTF-8'),
        };
    }

    public function icone(): string
    {
        if ($this->isLink()) {
            return 'link';
        }

        return match ($this->extensao) {
            'pdf' => 'pdf',
            'png', 'jpg', 'jpeg' => 'imagem',
            'docx' => 'docx',
            default => 'arquivo',
        };
    }

    public function tamanhoFormatado(): string
    {
        if ($this->isLink()) {
            return '—';
        }

        if ($this->tamanho < 1024) {
            return $this->tamanho . ' B';
        }

        if ($this->tamanho < 1024 * 1024) {
            return number_format($this->tamanho / 1024, 1, ',', '.') . ' KB';
        }

        return number_format($this->tamanho / (1024 * 1024), 1, ',', '.') . ' MB';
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
            'nome_original' => $this->nomeOriginal,
            'nome_exibicao' => $this->nomeExibicao,
            'titulo' => $this->titulo(),
            'nome_armazenado' => $this->nomeArmazenado,
            'mime' => $this->mime,
            'extensao' => $this->extensao,
            'extensao_label' => $this->extensaoLabel(),
            'tipo_documento' => $this->tipoDocumento,
            'tipo_documento_label' => $this->tipoDocumentoLabel(),
            'link' => $this->link,
            'is_link' => $this->isLink(),
            'tamanho' => $this->tamanho,
            'tamanho_formatado' => $this->tamanhoFormatado(),
            'enviado_por' => $this->enviadoPor,
            'enviado_por_nome' => $this->enviadoPorCompleto(),
            'criado_em' => $this->criadoEm?->format('Y-m-d H:i:s'),
            'excluido_em' => $this->excluidoEm?->format('Y-m-d H:i:s'),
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
