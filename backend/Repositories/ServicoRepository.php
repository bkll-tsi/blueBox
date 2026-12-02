<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Servico;
use App\Support\Money;
use PDO;

/**
 * Única porta de SQL do catálogo de serviços.
 *
 * Todas as consultas são escopadas por conta_id. Existem duas projeções:
 * a administrativa inclui valor_referencia; a de colaborador não inclui a
 * coluna, nem no SQL nem no objeto resultante. O repositório não abre nem
 * confirma transação: o ServiceCatalogService é o dono.
 */
final class ServicoRepository
{
    public const POR_PAGINA = 20;

    private const COLUNAS_ADMIN = 's.id, s.conta_id, s.nome, s.descricao, s.valor_referencia,
                                   s.ativo, s.criado_em, s.excluido_em';

    private const COLUNAS_COLABORADOR = 's.id, s.conta_id, s.nome, s.descricao,
                                         s.ativo, s.criado_em, s.excluido_em';

    /** @var array<string, string> */
    private const ORDENACAO = [
        'nome' => 's.nome',
        'criado' => 's.criado_em',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Projeção administrativa: inclui o valor de referência.
     *
     * @param array{busca?:string,status?:string} $filtros
     * @return array<int, Servico>
     */
    public function listAdmin(
        int $contaId,
        array $filtros = [],
        int $limite = self::POR_PAGINA,
        int $offset = 0,
        string $ordem = 'nome',
        string $direcao = 'asc'
    ): array {
        return $this->listar(
            self::COLUNAS_ADMIN,
            $contaId,
            $filtros,
            $limite,
            $offset,
            $ordem,
            $direcao
        );
    }

    /**
     * Projeção de colaborador: não seleciona valor_referencia.
     *
     * @param array{busca?:string,status?:string} $filtros
     * @return array<int, Servico>
     */
    public function listColaborador(
        int $contaId,
        array $filtros = [],
        int $limite = self::POR_PAGINA,
        int $offset = 0,
        string $ordem = 'nome',
        string $direcao = 'asc'
    ): array {
        return $this->listar(
            self::COLUNAS_COLABORADOR,
            $contaId,
            $filtros,
            $limite,
            $offset,
            $ordem,
            $direcao
        );
    }

    /**
     * @param array{busca?:string,status?:string} $filtros
     */
    public function count(int $contaId, array $filtros = []): int
    {
        [$where, $params] = $this->where($contaId, $filtros);

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM servicos s WHERE ' . implode(' AND ', $where)
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function find(int $id, int $contaId, bool $forUpdate = false): ?Servico
    {
        $sql = 'SELECT ' . self::COLUNAS_ADMIN . '
                FROM servicos s
                WHERE s.id = :id
                  AND s.conta_id = :conta_id
                  AND s.excluido_em IS NULL
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Servico::fromRow($row) : null;
    }

    public function create(
        int $contaId,
        string $nome,
        ?string $descricao,
        ?int $valorReferenciaCentavos,
        bool $ativo
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO servicos
                (conta_id, nome, descricao, valor_referencia, ativo)
             VALUES
                (:conta_id, :nome, :descricao, :valor_referencia, :ativo)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'nome' => $nome,
            'descricao' => $descricao,
            'valor_referencia' => Money::decimal($valorReferenciaCentavos),
            'ativo' => $ativo ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        int $contaId,
        string $nome,
        ?string $descricao,
        ?int $valorReferenciaCentavos,
        bool $ativo
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE servicos
             SET nome = :nome,
                 descricao = :descricao,
                 valor_referencia = :valor_referencia,
                 ativo = :ativo,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'nome' => $nome,
            'descricao' => $descricao,
            'valor_referencia' => Money::decimal($valorReferenciaCentavos),
            'ativo' => $ativo ? 1 : 0,
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function softDelete(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE servicos
             SET excluido_em = NOW(),
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array{busca?:string,status?:string} $filtros
     * @return array<int, Servico>
     */
    private function listar(
        string $colunas,
        int $contaId,
        array $filtros,
        int $limite,
        int $offset,
        string $ordem,
        string $direcao
    ): array {
        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);
        $ordem = self::ORDENACAO[$ordem] ?? self::ORDENACAO['nome'];
        $direcao = strtolower($direcao) === 'desc' ? 'DESC' : 'ASC';

        [$where, $params] = $this->where($contaId, $filtros);

        $sql = 'SELECT ' . $colunas . '
                FROM servicos s
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ' . $ordem . ' ' . $direcao . ', s.nome ASC
                LIMIT :limite OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $servicos = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $servicos[] = Servico::fromRow($row);
            }
        }

        return $servicos;
    }

    /**
     * @param array{busca?:string,status?:string} $filtros
     * @return array{0:array<int, string>,1:array<string, mixed>}
     */
    private function where(int $contaId, array $filtros): array
    {
        $where = ['s.conta_id = :conta_id', 's.excluido_em IS NULL'];
        $params = ['conta_id' => $contaId];

        $busca = trim((string) ($filtros['busca'] ?? ''));
        if ($busca !== '') {
            $where[] = "s.nome LIKE :busca ESCAPE '\\\\'";
            $params['busca'] = $this->like($busca);
        }

        $status = (string) ($filtros['status'] ?? 'todos');
        if ($status === 'ativos') {
            $where[] = 's.ativo = :ativo';
            $params['ativo'] = 1;
        } elseif ($status === 'inativos') {
            $where[] = 's.ativo = :ativo';
            $params['ativo'] = 0;
        }

        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $params
     */
    private function bindParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $type = in_array($name, ['conta_id', 'ativo'], true) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(':' . $name, $value, $type);
        }
    }

    private function like(string $value): string
    {
        $escaped = strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]);

        return '%' . $escaped . '%';
    }
}
