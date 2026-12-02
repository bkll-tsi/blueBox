<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Cliente;
use PDO;

/**
 * Única porta de SQL da tabela de clientes.
 *
 * Todas as consultas são escopadas por conta_id. O repositório não abre nem
 * confirma transação: o ClientService é o dono.
 */
final class ClienteRepository
{
    public const POR_PAGINA = 20;

    private const COLUNAS = 'c.id, c.conta_id, c.nome, c.email, c.telefone, c.documento,
                             c.cidade, c.uf, c.observacoes, c.criado_por, c.criado_em, c.excluido_em';

    /** @var array<string, string> */
    private const ORDENACAO = [
        'nome' => 'c.nome',
        'cidade' => 'c.cidade',
        'criado' => 'c.criado_em',
    ];

    private PDO $pdo;

    private ?bool $negociosDisponivel = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * @param array{busca?:string,nome?:string,email?:string,telefone?:string,cidade?:string} $filtros
     * @return array<int, Cliente>
     */
    public function list(
        int $contaId,
        array $filtros = [],
        int $limite = self::POR_PAGINA,
        int $offset = 0,
        string $ordem = 'nome',
        string $direcao = 'asc'
    ): array {
        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);
        $ordem = self::ORDENACAO[$ordem] ?? self::ORDENACAO['nome'];
        $direcao = strtolower($direcao) === 'desc' ? 'DESC' : 'ASC';

        [$where, $params] = $this->where($contaId, $filtros);

        if ($this->temNegocios()) {
            $from = 'FROM clientes c
                     LEFT JOIN negocios n
                            ON n.cliente_id = c.id
                           AND n.conta_id = c.conta_id
                           AND n.excluido_em IS NULL';
            $colunas = self::COLUNAS . ', COUNT(n.id) AS total_negocios';
            $group = '
                      GROUP BY c.id';
        } else {
            // A tabela negocios é contrato da TASK-11. Enquanto ela não existir,
            // a listagem continua disponível com contador zero.
            $from = 'FROM clientes c';
            $colunas = self::COLUNAS . ', 0 AS total_negocios';
            $group = '';
        }

        $sql = 'SELECT ' . $colunas . '
                ' . $from . '
                WHERE ' . implode(' AND ', $where) . $group . '
                ORDER BY ' . $ordem . ' ' . $direcao . ', c.nome ASC
                LIMIT :limite OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, $name === 'conta_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $clientes = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $clientes[] = Cliente::fromRow($row);
            }
        }

        return $clientes;
    }

    /**
     * @param array{busca?:string,nome?:string,email?:string,telefone?:string,cidade?:string} $filtros
     */
    public function count(int $contaId, array $filtros = []): int
    {
        [$where, $params] = $this->where($contaId, $filtros);

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM clientes c WHERE ' . implode(' AND ', $where)
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function find(int $id, int $contaId, bool $forUpdate = false): ?Cliente
    {
        $sql = 'SELECT ' . self::COLUNAS . '
                FROM clientes c
                WHERE c.id = :id
                  AND c.conta_id = :conta_id
                  AND c.excluido_em IS NULL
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

        return is_array($row) ? Cliente::fromRow($row) : null;
    }

    public function documentoExiste(int $contaId, string $documento, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT 1
                FROM clientes
                WHERE conta_id = :conta_id
                  AND documento = :documento';

        $params = [
            'conta_id' => $contaId,
            'documento' => $documento,
        ];

        if ($ignorarId !== null) {
            $sql .= ' AND id <> :ignorar_id';
            $params['ignorar_id'] = $ignorarId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        int $contaId,
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $documento,
        ?string $cidade,
        ?string $uf,
        ?string $observacoes,
        int $criadoPor
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO clientes
                (conta_id, nome, email, telefone, documento, cidade, uf, observacoes, criado_por)
             VALUES
                (:conta_id, :nome, :email, :telefone, :documento, :cidade, :uf, :observacoes, :criado_por)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'nome' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'documento' => $documento,
            'cidade' => $cidade,
            'uf' => $uf,
            'observacoes' => $observacoes,
            'criado_por' => $criadoPor > 0 ? $criadoPor : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        int $contaId,
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $documento,
        ?string $cidade,
        ?string $uf,
        ?string $observacoes
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE clientes
             SET nome = :nome,
                 email = :email,
                 telefone = :telefone,
                 documento = :documento,
                 cidade = :cidade,
                 uf = :uf,
                 observacoes = :observacoes,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'nome' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'documento' => $documento,
            'cidade' => $cidade,
            'uf' => $uf,
            'observacoes' => $observacoes,
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function softDelete(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE clientes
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

    public function countNegocios(int $clienteId, int $contaId): int
    {
        if (!$this->temNegocios()) {
            return 0;
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM negocios
             WHERE conta_id = :conta_id
               AND cliente_id = :cliente_id
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'cliente_id' => $clienteId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    private function temNegocios(): bool
    {
        if ($this->negociosDisponivel !== null) {
            return $this->negociosDisponivel;
        }

        $stmt = $this->pdo->query("SHOW TABLES LIKE 'negocios'");
        $this->negociosDisponivel = $stmt !== false && $stmt->fetchColumn() !== false;

        return $this->negociosDisponivel;
    }

    /**
     * @param array{busca?:string,nome?:string,email?:string,telefone?:string,cidade?:string} $filtros
     * @return array{0:array<int, string>,1:array<string, mixed>}
     */
    private function where(int $contaId, array $filtros): array
    {
        $where = ['c.conta_id = :conta_id', 'c.excluido_em IS NULL'];
        $params = ['conta_id' => $contaId];

        $busca = trim((string) ($filtros['busca'] ?? ''));
        if ($busca !== '') {
            $like = $this->like($busca);
            $condicao = "(c.nome LIKE :busca_nome ESCAPE '\\\\'
                         OR c.email LIKE :busca_email ESCAPE '\\\\'
                         OR c.telefone LIKE :busca_telefone ESCAPE '\\\\'
                         OR c.cidade LIKE :busca_cidade ESCAPE '\\\\'";
            $params['busca_nome'] = $like;
            $params['busca_email'] = $like;
            $params['busca_telefone'] = $like;
            $params['busca_cidade'] = $like;

            // O telefone é persistido sem máscara; permite buscar "(11) 98888-7777".
            $digitosBusca = preg_replace('/\D+/', '', $busca) ?? '';
            if ($digitosBusca !== '' && $digitosBusca !== $busca) {
                $condicao .= " OR c.telefone LIKE :busca_telefone_digitos ESCAPE '\\\\'";
                $params['busca_telefone_digitos'] = $this->like($digitosBusca);
            }

            $where[] = $condicao . ')';
        }

        $colunas = [
            'nome' => 'c.nome',
            'email' => 'c.email',
            'telefone' => 'c.telefone',
            'cidade' => 'c.cidade',
        ];

        foreach ($colunas as $campo => $coluna) {
            $valor = trim((string) ($filtros[$campo] ?? ''));
            if ($valor === '') {
                continue;
            }

            if ($campo === 'telefone') {
                $valor = preg_replace('/\D+/', '', $valor) ?? '';
                if ($valor === '') {
                    continue;
                }
            }

            $param = 'filtro_' . $campo;
            $where[] = $coluna . ' LIKE :' . $param . " ESCAPE '\\\\'";
            $params[$param] = $this->like($valor);
        }

        return [$where, $params];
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
