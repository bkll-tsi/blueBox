<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Documento;
use PDO;

/**
 * Única porta de SQL da tabela `documentos`.
 *
 * Toda consulta é escopada por `conta_id` e `negocio_id`. Exclusões são lógicas
 * e o repositório não abre transação: o DocumentService é o dono.
 */
final class DocumentoRepository
{
    private const COLUNAS = 'd.id, d.conta_id, d.negocio_id, d.nome_original, d.nome_exibicao,
                             d.nome_armazenado, d.caminho, d.mime, d.extensao,
                             d.tipo_documento, d.tipo_documento_nome, d.link,
                             d.tamanho, d.enviado_por, d.criado_em, d.excluido_em,
                             u.nome AS enviado_por_nome, u.sobrenome AS enviado_por_sobrenome';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @return array<int, Documento>
     */
    public function listByNegocio(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM documentos d
             LEFT JOIN usuarios u
               ON u.id = d.enviado_por
              AND u.conta_id = d.conta_id
             WHERE d.negocio_id = :negocio_id
               AND d.conta_id = :conta_id
               AND d.excluido_em IS NULL
             ORDER BY d.criado_em DESC, d.id DESC'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        $documentos = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $documentos[] = Documento::fromRow($row);
            }
        }

        return $documentos;
    }

    public function find(
        int $id,
        int $negocioId,
        int $contaId,
        bool $incluirExcluido = false,
        bool $forUpdate = false
    ): ?Documento {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM documentos d
                LEFT JOIN usuarios u
                  ON u.id = d.enviado_por
                 AND u.conta_id = d.conta_id
                WHERE d.id = :id
                  AND d.negocio_id = :negocio_id
                  AND d.conta_id = :conta_id';

        if (!$incluirExcluido) {
            $sql .= ' AND d.excluido_em IS NULL';
        }

        $sql .= ' LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Documento::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        string $nomeOriginal,
        ?string $nomeExibicao,
        string $nomeArmazenado,
        string $caminho,
        string $mime,
        string $extensao,
        string $tipoDocumento,
        ?string $tipoDocumentoNome,
        ?string $link,
        int $tamanho,
        int $enviadoPor
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO documentos
                (conta_id, negocio_id, nome_original, nome_exibicao, nome_armazenado, caminho,
                 mime, extensao, tipo_documento, tipo_documento_nome, link, tamanho, enviado_por)
             VALUES
                (:conta_id, :negocio_id, :nome_original, :nome_exibicao, :nome_armazenado, :caminho,
                 :mime, :extensao, :tipo_documento, :tipo_documento_nome, :link, :tamanho, :enviado_por)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'negocio_id' => $negocioId,
            'nome_original' => $nomeOriginal,
            'nome_exibicao' => $nomeExibicao,
            'nome_armazenado' => $nomeArmazenado,
            'caminho' => $caminho,
            'mime' => $mime,
            'extensao' => $extensao,
            'tipo_documento' => $tipoDocumento,
            'tipo_documento_nome' => $tipoDocumentoNome,
            'link' => $link,
            'tamanho' => $tamanho,
            'enviado_por' => $enviadoPor,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function softDelete(int $id, int $negocioId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE documentos
             SET excluido_em = NOW()
             WHERE id = :id
               AND negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
