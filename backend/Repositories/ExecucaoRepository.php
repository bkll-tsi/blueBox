<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\ExecucaoServico;
use PDO;

/**
 * Única porta de SQL das execuções de serviço.
 *
 * Todas as consultas são escopadas por conta_id. O repositório não abre nem
 * confirma transação: o ExecutionService é o dono.
 *
 * A listagem, os contadores e as transições de status pertencem à TASK-19.
 * A criação automática e a leitura idempotente por negócio continuam aqui
 * porque atendem ao fechamento do negócio (TASK-18).
 */
final class ExecucaoRepository
{
    public const POR_PAGINA = 20;

    private const COLUNAS = 'e.id, e.conta_id, e.negocio_id, e.servico_id, e.cliente_id,
                             e.responsavel_id, e.status, e.prazo, e.iniciado_em, e.concluido_em,
                             e.observacoes, e.criado_em';

    private const COLUNAS_LISTA = self::COLUNAS . ',
                             s.nome AS servico_nome,
                             c.nome AS cliente_nome,
                             u.nome AS responsavel_nome,
                             u.sobrenome AS responsavel_sobrenome,
                             n.titulo AS negocio_titulo';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @param array{status?:string,responsavel?:int,cliente?:int,de?:string,ate?:string} $filtros
     * @return array<int, ExecucaoServico>
     */
    public function list(
        int $contaId,
        array $filtros = [],
        int $limite = self::POR_PAGINA,
        int $offset = 0
    ): array {
        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);

        [$where, $params] = $this->where($contaId, $filtros);

        $sql = 'SELECT ' . self::COLUNAS_LISTA . '
                FROM execucoes_servico e
                JOIN servicos s ON s.id = e.servico_id
                JOIN clientes c ON c.id = e.cliente_id
                JOIN usuarios u ON u.id = e.responsavel_id
                JOIN negocios n ON n.id = e.negocio_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY e.prazo ASC, e.id DESC
                LIMIT :limite OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $execucoes = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $execucoes[] = ExecucaoServico::fromRow($row);
            }
        }

        return $execucoes;
    }

    /**
     * @param array{status?:string,responsavel?:int,cliente?:int,de?:string,ate?:string} $filtros
     */
    public function count(int $contaId, array $filtros = []): int
    {
        [$where, $params] = $this->where($contaId, $filtros);

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM execucoes_servico e
             WHERE ' . implode(' AND ', $where)
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function find(int $id, int $contaId, bool $forUpdate = false): ?ExecucaoServico
    {
        $sql = 'SELECT ' . self::COLUNAS_LISTA . '
                FROM execucoes_servico e
                JOIN servicos s ON s.id = e.servico_id
                JOIN clientes c ON c.id = e.cliente_id
                JOIN usuarios u ON u.id = e.responsavel_id
                JOIN negocios n ON n.id = e.negocio_id
                WHERE e.id = :id
                  AND e.conta_id = :conta_id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? ExecucaoServico::fromRow($row) : null;
    }

    /**
     * Indicadores da tela em uma única agregação escopada pela conta.
     *
     * @return array{em_execucao:int,concluidos_mes:int,pausados:int,atrasados:int}
     */
    public function counters(int $contaId, string $hoje, string $inicioMes, string $inicioProximoMes): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'em_execucao' THEN 1 ELSE 0 END), 0) AS em_execucao,
                COALESCE(SUM(CASE
                    WHEN status = 'concluido'
                     AND concluido_em >= :inicio_mes
                     AND concluido_em < :inicio_proximo_mes
                    THEN 1 ELSE 0 END), 0) AS concluidos_mes,
                COALESCE(SUM(CASE WHEN status = 'pausado' THEN 1 ELSE 0 END), 0) AS pausados,
                COALESCE(SUM(CASE
                    WHEN prazo IS NOT NULL
                     AND prazo < :hoje
                     AND status IN ('planejado', 'em_execucao', 'pausado')
                    THEN 1 ELSE 0 END), 0) AS atrasados
             FROM execucoes_servico
             WHERE conta_id = :conta_id"
        );
        $stmt->bindValue(':inicio_mes', $inicioMes, PDO::PARAM_STR);
        $stmt->bindValue(':inicio_proximo_mes', $inicioProximoMes, PDO::PARAM_STR);
        $stmt->bindValue(':hoje', $hoje, PDO::PARAM_STR);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'em_execucao' => (int) ($row['em_execucao'] ?? 0),
            'concluidos_mes' => (int) ($row['concluidos_mes'] ?? 0),
            'pausados' => (int) ($row['pausados'] ?? 0),
            'atrasados' => (int) ($row['atrasados'] ?? 0),
        ];
    }

    public function changeStatus(
        int $id,
        int $contaId,
        string $status,
        ?string $iniciadoEm,
        ?string $concluidoEm,
        ?string $observacoes
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE execucoes_servico
             SET status = :status,
                 iniciado_em = :iniciado_em,
                 concluido_em = :concluido_em,
                 observacoes = :observacoes
             WHERE id = :id
               AND conta_id = :conta_id'
        );
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':iniciado_em', $iniciadoEm, $iniciadoEm === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':concluido_em', $concluidoEm, $concluidoEm === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':observacoes', $observacoes, $observacoes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function findByNegocio(int $negocioId, int $contaId, bool $forUpdate = false): ?ExecucaoServico
    {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM execucoes_servico e
                WHERE e.negocio_id = :negocio_id
                  AND e.conta_id = :conta_id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? ExecucaoServico::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        int $negocioId,
        int $servicoId,
        int $clienteId,
        int $responsavelId,
        string $status,
        ?string $prazo,
        ?string $observacoes
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO execucoes_servico
                (conta_id, negocio_id, servico_id, cliente_id, responsavel_id, status,
                 prazo, observacoes)
             VALUES
                (:conta_id, :negocio_id, :servico_id, :cliente_id, :responsavel_id, :status,
                 :prazo, :observacoes)'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':servico_id', $servicoId, PDO::PARAM_INT);
        $stmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
        $stmt->bindValue(':responsavel_id', $responsavelId, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':prazo', $prazo, $prazo === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':observacoes', $observacoes, $observacoes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{status?:string,responsavel?:int,cliente?:int,de?:string,ate?:string} $filtros
     * @return array{0:array<int, string>,1:array<string, mixed>}
     */
    private function where(int $contaId, array $filtros): array
    {
        $where = ['e.conta_id = :conta_id'];
        $params = ['conta_id' => $contaId];

        $status = trim((string) ($filtros['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'e.status = :status';
            $params['status'] = $status;
        }

        $responsavel = (int) ($filtros['responsavel'] ?? 0);
        if ($responsavel > 0) {
            $where[] = 'e.responsavel_id = :responsavel';
            $params['responsavel'] = $responsavel;
        }

        $cliente = (int) ($filtros['cliente'] ?? 0);
        if ($cliente > 0) {
            $where[] = 'e.cliente_id = :cliente';
            $params['cliente'] = $cliente;
        }

        $de = trim((string) ($filtros['de'] ?? ''));
        if ($de !== '') {
            $where[] = 'e.prazo >= :de';
            $params['de'] = $de;
        }

        $ate = trim((string) ($filtros['ate'] ?? ''));
        if ($ate !== '') {
            $where[] = 'e.prazo <= :ate';
            $params['ate'] = $ate;
        }

        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $params
     */
    private function bindParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
    }
}
