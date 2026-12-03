<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\DTO\AgendaEvento;
use App\Models\Enums\StatusUsuario;
use App\Models\ExecucaoServico;
use App\Models\Negocio;
use App\Models\Tarefa;
use App\Models\Usuario;
use PDO;
use PDOStatement;

/**
 * Consultas de leitura da Agenda (TASK-22).
 *
 * A Agenda não grava nada e não possui tabela própria. Cada método lê uma
 * fonte já existente e devolve `AgendaEvento`; o `AgendaService` mescla,
 * calcula atraso e aplica o limite. Toda consulta é escopada por `conta_id`
 * e o filtro por responsável é opcional, aplicado sem repetir placeholder.
 */
final class AgendaRepository
{
    private const COLUNAS_USUARIO = 'u.id, u.conta_id, u.nome, u.sobrenome, u.email,
                                          u.whatsapp, u.papel, u.status, u.pode_editar_negocio,
                                          u.pode_excluir_negocio, u.pode_fechar_negocio,
                                          u.email_confirmado_em, u.session_version,
                                          u.ultimo_acesso_em, \'\' AS senha_hash,
                                          c.nome_empresa, c.status_conta, c.trial_fim,
                                          c.plano_codigo';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Tarefas pendentes com prazo dentro do intervalo semiaberto.
     *
     * @return array<int, AgendaEvento>
     */
    public function tarefas(
        int $contaId,
        string $inicio,
        string $fim,
        ?int $responsavelId = null
    ): array {
        $where = [
            't.conta_id = :conta_id',
            't.status = :status',
            't.prazo >= :inicio',
            't.prazo < :fim',
        ];
        $params = [
            'conta_id' => $contaId,
            'status' => Tarefa::STATUS_PENDENTE,
            'inicio' => $inicio,
            'fim' => $fim,
        ];

        if ($responsavelId !== null) {
            $where[] = 't.responsavel_id = :responsavel_id';
            $params['responsavel_id'] = $responsavelId;
        }

        $sql = 'SELECT t.id, t.conta_id, t.negocio_id, t.titulo, t.prazo, t.status,
                       t.responsavel_id, t.criado_por,
                       c.nome AS cliente_nome,
                       u.nome AS responsavel_nome,
                       u.sobrenome AS responsavel_sobrenome
                FROM tarefas t
                JOIN negocios n
                  ON n.id = t.negocio_id
                 AND n.conta_id = t.conta_id
                 AND n.excluido_em IS NULL
                JOIN clientes c
                  ON c.id = n.cliente_id
                 AND c.conta_id = n.conta_id
                JOIN usuarios u
                  ON u.id = t.responsavel_id
                 AND u.conta_id = t.conta_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY t.prazo ASC, t.id ASC';

        $eventos = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $tarefa = Tarefa::fromRow($row);
            $eventos[] = AgendaEvento::deTarefa(
                $tarefa,
                trim((string) ($row['cliente_nome'] ?? ''))
            );
        }

        return $eventos;
    }

    /**
     * Previsões de fechamento de negócios abertos dentro do intervalo.
     *
     * @return array<int, AgendaEvento>
     */
    public function previsoes(
        int $contaId,
        string $inicio,
        string $fim,
        ?int $responsavelId = null
    ): array {
        $where = [
            'n.conta_id = :conta_id',
            'n.status = :status',
            'n.excluido_em IS NULL',
            'n.previsao_fechamento >= :inicio',
            'n.previsao_fechamento < :fim',
        ];
        $params = [
            'conta_id' => $contaId,
            'status' => Negocio::STATUS_ABERTO,
            'inicio' => $inicio,
            'fim' => $fim,
        ];

        if ($responsavelId !== null) {
            $where[] = 'n.responsavel_id = :responsavel_id';
            $params['responsavel_id'] = $responsavelId;
        }

        $sql = 'SELECT n.id, n.titulo, n.previsao_fechamento, n.responsavel_id, n.status,
                       c.nome AS cliente_nome,
                       u.nome AS responsavel_nome,
                       u.sobrenome AS responsavel_sobrenome
                FROM negocios n
                JOIN clientes c
                  ON c.id = n.cliente_id
                 AND c.conta_id = n.conta_id
                JOIN usuarios u
                  ON u.id = n.responsavel_id
                 AND u.conta_id = n.conta_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY n.previsao_fechamento ASC, n.id ASC';

        $eventos = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $id = (int) ($row['id'] ?? 0);

            $eventos[] = new AgendaEvento(
                id: 'previsao-' . $id,
                tipo: AgendaEvento::TIPO_PREVISAO,
                data: (string) ($row['previsao_fechamento'] ?? ''),
                hora: null,
                titulo: (string) ($row['titulo'] ?? ''),
                negocioId: $id,
                cliente: trim((string) ($row['cliente_nome'] ?? '')),
                responsavelId: (int) ($row['responsavel_id'] ?? 0),
                responsavel: trim(
                    (string) ($row['responsavel_nome'] ?? '')
                    . ' '
                    . (string) ($row['responsavel_sobrenome'] ?? '')
                ),
                status: (string) ($row['status'] ?? 'aberto'),
                atrasado: false,
                url: '/funil/negocios/' . $id,
            );
        }

        return $eventos;
    }

    /**
     * Execuções ativas com prazo dentro do intervalo.
     *
     * @return array<int, AgendaEvento>
     */
    public function execucoes(
        int $contaId,
        string $inicio,
        string $fim,
        ?int $responsavelId = null
    ): array {
        $where = [
            'e.conta_id = :conta_id',
            'e.status IN (:planejado, :em_execucao, :pausado)',
            'e.prazo >= :inicio',
            'e.prazo < :fim',
        ];
        $params = [
            'conta_id' => $contaId,
            'planejado' => ExecucaoServico::STATUS_PLANEJADO,
            'em_execucao' => ExecucaoServico::STATUS_EM_EXECUCAO,
            'pausado' => ExecucaoServico::STATUS_PAUSADO,
            'inicio' => $inicio,
            'fim' => $fim,
        ];

        if ($responsavelId !== null) {
            $where[] = 'e.responsavel_id = :responsavel_id';
            $params['responsavel_id'] = $responsavelId;
        }

        $sql = 'SELECT e.id, e.conta_id, e.negocio_id, e.servico_id, e.cliente_id,
                       e.responsavel_id, e.status, e.prazo,
                       s.nome AS servico_nome,
                       c.nome AS cliente_nome,
                       u.nome AS responsavel_nome,
                       u.sobrenome AS responsavel_sobrenome
                FROM execucoes_servico e
                JOIN servicos s
                  ON s.id = e.servico_id
                 AND s.conta_id = e.conta_id
                JOIN clientes c
                  ON c.id = e.cliente_id
                 AND c.conta_id = e.conta_id
                JOIN negocios n
                  ON n.id = e.negocio_id
                 AND n.conta_id = e.conta_id
                 AND n.excluido_em IS NULL
                JOIN usuarios u
                  ON u.id = e.responsavel_id
                 AND u.conta_id = e.conta_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY e.prazo ASC, e.id ASC';

        $eventos = [];

        foreach ($this->fetchAll($sql, $params) as $row) {
            $eventos[] = AgendaEvento::deExecucao(ExecucaoServico::fromRow($row));
        }

        return $eventos;
    }

    /**
     * Responsáveis ativos da conta para o filtro do administrador.
     *
     * @return array<int, Usuario>
     */
    public function responsaveis(int $contaId): array
    {
        $sql = 'SELECT ' . self::COLUNAS_USUARIO . '
                FROM usuarios u
                JOIN contas c ON c.id = u.conta_id
                WHERE u.conta_id = :conta_id
                  AND u.status = :status
                  AND u.excluido_em IS NULL
                  AND c.excluido_em IS NULL
                ORDER BY u.nome ASC, u.sobrenome ASC';

        $usuarios = [];

        foreach ($this->fetchAll($sql, [
            'conta_id' => $contaId,
            'status' => StatusUsuario::Ativo->value,
        ]) as $row) {
            $usuarios[] = Usuario::fromRow($row);
        }

        return $usuarios;
    }

    /**
     * Valida o `responsavel` do administrador contra a conta da sessão,
     * evitando IDOR no select e em consultas filtradas.
     */
    public function responsavelAtivo(int $usuarioId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM usuarios
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status', StatusUsuario::Ativo->value, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, int|string> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->prepare($sql, $params);
        $rows = [];

        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, int|string> $params
     */
    private function prepare(string $sql, array $params): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $nome => $valor) {
            $stmt->bindValue(
                ':' . $nome,
                $valor,
                is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        return $stmt;
    }
}
