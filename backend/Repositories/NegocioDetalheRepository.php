<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\HistoricoNegocio;
use App\Models\Negocio;
use DateTimeImmutable;
use PDO;

/**
 * Leitura escopada do detalhe do negócio.
 *
 * Toda consulta recebe `conta_id` e `negocio_id`. As tabelas das tarefas 13,
 * 16 e 17 podem ainda não existir no ambiente; nesse caso os sinais voltam
 * vazios sem quebrar o Resumo. Não há escrita, transação nem `SELECT *`.
 */
final class NegocioDetalheRepository
{
    private const HISTORICO_POR_PAGINA = 30;

    private PDO $pdo;

    private NegocioRepository $negocios;

    /** @var array<string, bool> */
    private array $tabelas = [];

    public function __construct(?PDO $pdo = null, ?NegocioRepository $negocios = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
    }

    public function find(int $id, int $contaId, bool $incluirValor = true): ?Negocio
    {
        if ($id <= 0 || $contaId <= 0) {
            return null;
        }

        return $this->negocios->find($id, $contaId, false, $incluirValor);
    }

    /**
     * Contato do cliente para o Resumo, sempre escopado pela conta do negócio.
     *
     * @return array{email:?string,telefone:?string}
     */
    public function clientContact(int $negocioId, int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.email, c.telefone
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
            return ['email' => null, 'telefone' => null];
        }

        return [
            'email' => $this->text($row['email'] ?? null),
            'telefone' => $this->text($row['telefone'] ?? null),
        ];
    }

    /**
     * Timeline do mais recente para o mais antigo.
     *
     * @return array<int, HistoricoNegocio>
     */
    public function history(
        int $negocioId,
        int $contaId,
        int $limite = self::HISTORICO_POR_PAGINA,
        int $offset = 0
    ): array {
        if (!$this->tabelaExiste('negocio_historico')) {
            return [];
        }

        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);

        $stmt = $this->pdo->prepare(
            'SELECT h.id, h.negocio_id, h.conta_id, h.usuario_id, h.tipo,
                    h.descricao, h.criado_em,
                    u.nome AS usuario_nome, u.sobrenome AS usuario_sobrenome
             FROM negocio_historico h
             LEFT JOIN usuarios u
               ON u.id = h.usuario_id
              AND u.conta_id = h.conta_id
             WHERE h.negocio_id = :negocio_id
               AND h.conta_id = :conta_id
             ORDER BY h.criado_em DESC, h.id DESC
             LIMIT :limite OFFSET :offset'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $itens = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $itens[] = HistoricoNegocio::fromRow($row);
            }
        }

        return $itens;
    }

    /**
     * Data da interação mais recente, usada apenas pelo score.
     */
    public function lastInteraction(int $negocioId, int $contaId): ?DateTimeImmutable
    {
        if (!$this->tabelaExiste('interacoes')) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT MAX(COALESCE(data_interacao, criado_em)) AS ultima
             FROM interacoes
             WHERE negocio_id = :negocio_id
               AND conta_id = :conta_id'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $valor = $stmt->fetchColumn();

        return is_string($valor) && $valor !== '' ? $this->date($valor) : null;
    }

    /**
     * Próxima tarefa pendente. A tabela pertence à TASK-13; sem ela, o score
     * segue sem o sinal de tarefa.
     *
     * @return array{titulo:string,prazo:?DateTimeImmutable,atrasada:bool}|null
     */
    public function nextTask(int $negocioId, int $contaId): ?array
    {
        if (!$this->tabelaExiste('tarefas')) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT titulo, prazo
             FROM tarefas
             WHERE negocio_id = :negocio_id
               AND conta_id = :conta_id
               AND status = 'pendente'
             ORDER BY (prazo IS NULL) ASC, prazo ASC, id ASC
             LIMIT 1"
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        $prazo = is_string($row['prazo'] ?? null) && $row['prazo'] !== ''
            ? $this->date((string) $row['prazo'])
            : null;
        $hoje = new DateTimeImmutable('today');

        return [
            'titulo' => (string) ($row['titulo'] ?? ''),
            'prazo' => $prazo,
            'atrasada' => $prazo !== null && $prazo < $hoje,
        ];
    }

    /**
     * Contagem e contato principal. A tabela pertence à TASK-17.
     *
     * @return array{total:int,principal:?string}
     */
    public function peopleSummary(int $negocioId, int $contaId): array
    {
        if (!$this->tabelaExiste('negocio_pessoas')) {
            return ['total' => 0, 'principal' => null];
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total,
                    MAX(CASE WHEN principal = 1 THEN nome END) AS principal
             FROM negocio_pessoas
             WHERE negocio_id = :negocio_id
               AND conta_id = :conta_id'
        );
        $stmt->bindValue(':negocio_id', $negocioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return ['total' => 0, 'principal' => null];
        }

        return [
            'total' => (int) ($row['total'] ?? 0),
            'principal' => $this->text($row['principal'] ?? null),
        ];
    }

    private function tabelaExiste(string $tabela): bool
    {
        if (array_key_exists($tabela, $this->tabelas)) {
            return $this->tabelas[$tabela];
        }

        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = :tabela
             LIMIT 1'
        );
        $stmt->bindValue(':tabela', $tabela, PDO::PARAM_STR);
        $stmt->execute();

        return $this->tabelas[$tabela] = $stmt->fetchColumn() !== false;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function date(string $value): ?DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
