<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Interacao;
use PDO;
use RuntimeException;

/**
 * Única porta de SQL da tabela `interacoes` (TASK-16).
 *
 * Toda leitura e escrita é escopada por `conta_id` e `negocio_id`. O repositório
 * não abre transação: o InteractionService é o dono. A timeline é ordenada pela
 * data da interação e, em caso de empate, pelo registro mais recente.
 */
final class InteracaoRepository
{
    private const COLUNAS = 'i.id, i.conta_id, i.negocio_id, i.canal, i.resumo,
                             i.data_interacao, i.criado_por, i.criado_em,
                             u.nome AS autor_nome, u.sobrenome AS autor_sobrenome';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Contato do cliente apenas para o cabeçalho da aba. Não armazena número
     * nem credenciais: lê o telefone já cadastrado no cliente da conta.
     *
     * @return array{nome:?string,telefone:?string}
     */
    public function contact(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.nome AS cliente_nome, c.telefone AS cliente_telefone
             FROM negocios n
             JOIN clientes c
               ON c.id = n.cliente_id
              AND c.conta_id = n.conta_id
             WHERE n.id = :negocio_id
               AND n.conta_id = :conta_id
               AND n.excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return ['nome' => null, 'telefone' => null];
        }

        $nome = trim((string) ($row['cliente_nome'] ?? ''));
        $telefone = trim((string) ($row['cliente_telefone'] ?? ''));

        return [
            'nome' => $nome === '' ? null : $nome,
            'telefone' => $telefone === '' ? null : $telefone,
        ];
    }

    /**
     * @return array<int, Interacao>
     */
    public function listByNegocio(
        int $negocioId,
        int $contaId,
        int $limite = 30,
        int $offset = 0
    ): array {
        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);

        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM interacoes i
             LEFT JOIN usuarios u
               ON u.id = i.criado_por
              AND u.conta_id = i.conta_id
             WHERE i.negocio_id = :negocio_id
               AND i.conta_id = :conta_id
             ORDER BY i.data_interacao DESC, i.criado_em DESC, i.id DESC
             LIMIT :limite OFFSET :offset'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $interacoes = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $interacoes[] = Interacao::fromRow($row);
            }
        }

        return $interacoes;
    }

    public function find(int $id, int $negocioId, int $contaId): ?Interacao
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUNAS . '
             FROM interacoes i
             LEFT JOIN usuarios u
               ON u.id = i.criado_por
              AND u.conta_id = i.conta_id
             WHERE i.id = :id
               AND i.negocio_id = :negocio_id
               AND i.conta_id = :conta_id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Interacao::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        string $resumo,
        string $dataInteracao,
        int $criadoPor
    ): Interacao {
        $stmt = $this->pdo->prepare(
            'INSERT INTO interacoes
                (conta_id, negocio_id, canal, resumo, data_interacao, criado_por, criado_em)
             VALUES
                (:conta_id, :negocio_id, :canal, :resumo, :data_interacao, :criado_por, NOW())'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':canal', Interacao::CANAL_WHATSAPP, PDO::PARAM_STR);
        $stmt->bindValue(':resumo', $resumo, PDO::PARAM_STR);
        $stmt->bindValue(':data_interacao', $dataInteracao, PDO::PARAM_STR);
        $stmt->bindValue(':criado_por', $criadoPor, PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();
        $interacao = $this->find($id, $negocioId, $contaId);

        if ($interacao === null) {
            throw new RuntimeException('Interação criada não encontrada.');
        }

        return $interacao;
    }
}
