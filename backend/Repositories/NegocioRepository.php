<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Enums\StatusUsuario;
use App\Models\Negocio;
use App\Models\Usuario;
use App\Support\Money;
use PDO;

/**
 * Única porta de SQL do agregado "negócio" e do quadro do funil.
 *
 * Todas as leituras são escopadas por conta_id. Existem duas projeções: a
 * administrativa inclui `n.valor`; a de colaborador não seleciona a coluna em
 * nenhum ponto. O repositório não abre transação: o DealService é o dono.
 */
final class NegocioRepository
{
    public const LIMITE_FUNIL = 600;

    private const COLUNAS_BASE = 'n.id, n.conta_id, n.titulo, n.cliente_id, n.responsavel_id,
                                  n.servico_id, n.etapa, n.origem, n.previsao_fechamento, n.status,
                                  n.condicao_pagamento, n.concorrente, n.motivo_perda,
                                  n.data_fechamento, n.fechado_por, n.criado_por, n.criado_em,
                                  n.atualizado_em, n.excluido_em';

    private PDO $pdo;

    private ?bool $tarefasDisponivel = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Consulta única do quadro, com dias na etapa e próxima tarefa.
     *
     * @param array{responsavel?:int|null,cliente?:int|null,origem?:string|null,de?:string|null,ate?:string|null,prioridades?:bool} $filtros
     * @return array<int, Negocio>
     */
    public function listFunnel(int $contaId, bool $admin, array $filtros = []): array
    {
        [$where, $params] = $this->whereFunnel($contaId, $filtros);

        $sql = 'SELECT ' . $this->colunasComContexto($admin) . '
                FROM negocios n
                JOIN clientes c
                  ON c.id = n.cliente_id
                 AND c.conta_id = n.conta_id
                JOIN usuarios u
                  ON u.id = n.responsavel_id
                 AND u.conta_id = n.conta_id
                LEFT JOIN servicos s
                  ON s.id = n.servico_id
                 AND s.conta_id = n.conta_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY n.previsao_fechamento ASC, n.id DESC
                LIMIT :limite';

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limite', self::LIMITE_FUNIL, PDO::PARAM_INT);
        $stmt->execute();

        $negocios = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $negocios[] = Negocio::fromRow($row);
            }
        }

        return $negocios;
    }

    /**
     * @param bool $incluirValor Use false para qualquer resposta de colaborador.
     */
    public function find(
        int $id,
        int $contaId,
        bool $forUpdate = false,
        bool $incluirValor = true
    ): ?Negocio {
        $sql = 'SELECT ' . $this->colunasComContexto($incluirValor) . '
                FROM negocios n
                JOIN clientes c
                  ON c.id = n.cliente_id
                 AND c.conta_id = n.conta_id
                JOIN usuarios u
                  ON u.id = n.responsavel_id
                 AND u.conta_id = n.conta_id
                LEFT JOIN servicos s
                  ON s.id = n.servico_id
                 AND s.conta_id = n.conta_id
                WHERE n.id = :id
                  AND n.conta_id = :conta_id
                  AND n.excluido_em IS NULL
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Negocio::fromRow($row) : null;
    }

    /**
     * Responsáveis ativos da conta para filtros e formulário.
     *
     * @return array<int, Usuario>
     */
    public function responsaveisAtivos(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.conta_id, u.nome, u.sobrenome, u.email, u.whatsapp,
                    u.papel, u.status, u.pode_editar_negocio, u.pode_excluir_negocio,
                    u.pode_fechar_negocio, u.email_confirmado_em, u.session_version,
                    u.ultimo_acesso_em, '' AS senha_hash,
                    c.nome_empresa, c.status_conta, c.trial_fim, c.plano_codigo
             FROM usuarios u
             JOIN contas c ON c.id = u.conta_id
             WHERE u.conta_id = :conta_id
               AND u.status = :status
               AND u.excluido_em IS NULL
               AND c.excluido_em IS NULL
             ORDER BY u.nome ASC, u.sobrenome ASC"
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status', StatusUsuario::Ativo->value, PDO::PARAM_STR);
        $stmt->execute();

        $usuarios = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $usuarios[] = Usuario::fromRow($row);
            }
        }

        return $usuarios;
    }

    public function clientePertenceConta(int $clienteId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM clientes
             WHERE id = :id
               AND conta_id = :conta_id
               AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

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

    public function servicoAtivo(int $servicoId, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM servicos
             WHERE id = :id
               AND conta_id = :conta_id
               AND ativo = 1
               AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->bindValue(':id', $servicoId, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        int $contaId,
        string $titulo,
        int $clienteId,
        int $responsavelId,
        ?int $servicoId,
        ?int $valorCentavos,
        string $etapa,
        string $origem,
        string $previsaoFechamento,
        ?string $condicaoPagamento,
        ?string $concorrente,
        int $criadoPor
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO negocios
                (conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
                 previsao_fechamento, status, condicao_pagamento, concorrente, criado_por)
             VALUES
                (:conta_id, :titulo, :cliente_id, :responsavel_id, :servico_id, :valor, :etapa, :origem,
                 :previsao_fechamento, :status, :condicao_pagamento, :concorrente, :criado_por)'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':titulo', $titulo, PDO::PARAM_STR);
        $stmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
        $stmt->bindValue(':responsavel_id', $responsavelId, PDO::PARAM_INT);
        $stmt->bindValue(':servico_id', $servicoId, $servicoId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':valor', Money::decimal($valorCentavos), $valorCentavos === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':etapa', $etapa, PDO::PARAM_STR);
        $stmt->bindValue(':origem', $origem, PDO::PARAM_STR);
        $stmt->bindValue(':previsao_fechamento', $previsaoFechamento, PDO::PARAM_STR);
        $stmt->bindValue(':status', Negocio::STATUS_ABERTO, PDO::PARAM_STR);
        $stmt->bindValue(':condicao_pagamento', $condicaoPagamento, $condicaoPagamento === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':concorrente', $concorrente, $concorrente === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':criado_por', $criadoPor, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atualiza o negócio. Para colaborador, `$atualizarValor` é falso e a
     * coluna `valor` nem aparece no UPDATE.
     */
    public function update(
        int $id,
        int $contaId,
        string $titulo,
        int $clienteId,
        int $responsavelId,
        ?int $servicoId,
        string $etapa,
        string $origem,
        string $previsaoFechamento,
        ?string $condicaoPagamento,
        ?string $concorrente,
        bool $atualizarValor,
        ?int $valorCentavos
    ): bool {
        $sets = [
            'titulo = :titulo',
            'cliente_id = :cliente_id',
            'responsavel_id = :responsavel_id',
            'servico_id = :servico_id',
            'etapa = :etapa',
            'origem = :origem',
            'previsao_fechamento = :previsao_fechamento',
            'condicao_pagamento = :condicao_pagamento',
            'concorrente = :concorrente',
            'atualizado_em = NOW()',
        ];

        $params = [
            'titulo' => $titulo,
            'cliente_id' => $clienteId,
            'responsavel_id' => $responsavelId,
            'servico_id' => $servicoId,
            'etapa' => $etapa,
            'origem' => $origem,
            'previsao_fechamento' => $previsaoFechamento,
            'condicao_pagamento' => $condicaoPagamento,
            'concorrente' => $concorrente,
            'id' => $id,
            'conta_id' => $contaId,
        ];

        if ($atualizarValor) {
            $sets[] = 'valor = :valor';
            $params['valor'] = Money::decimal($valorCentavos);
        }

        $stmt = $this->pdo->prepare(
            'UPDATE negocios
             SET ' . implode(', ', $sets) . '
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL'
        );

        foreach ($params as $nome => $valor) {
            $tipo = in_array($nome, ['cliente_id', 'responsavel_id', 'servico_id', 'id', 'conta_id'], true)
                ? ($valor === null ? PDO::PARAM_NULL : PDO::PARAM_INT)
                : ($valor === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':' . $nome, $valor, $tipo);
        }
        $stmt->bindValue(':status', Negocio::STATUS_ABERTO, PDO::PARAM_STR);

        return $stmt->execute();
    }

    public function softDelete(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE negocios
             SET excluido_em = NOW(),
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status', Negocio::STATUS_ABERTO, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Fecha o negócio como ganho.
     *
     * O WHERE repete as invariantes do banco (etapa de Fechamento e valor
     * preenchido) para que nenhuma chamada feche um negócio incompleto.
     */
    public function closeAsWon(int $id, int $contaId, int $atorId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE negocios
             SET status = :status_ganho,
                 data_fechamento = NOW(),
                 fechado_por = :fechado_por,
                 motivo_perda = NULL,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status_aberto
               AND etapa = :etapa_fechamento
               AND valor IS NOT NULL
               AND excluido_em IS NULL'
        );
        $stmt->bindValue(':status_ganho', Negocio::STATUS_GANHO, PDO::PARAM_STR);
        $stmt->bindValue(':fechado_por', $atorId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status_aberto', Negocio::STATUS_ABERTO, PDO::PARAM_STR);
        $stmt->bindValue(':etapa_fechamento', 'fechamento', PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Fecha o negócio como perdido, gravando motivo e, se informado, o
     * concorrente. O concorrente anterior é mantido quando o campo vem vazio.
     */
    public function closeAsLost(
        int $id,
        int $contaId,
        int $atorId,
        string $motivoPerda,
        ?string $concorrente
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE negocios
             SET status = :status_perdido,
                 data_fechamento = NOW(),
                 fechado_por = :fechado_por,
                 motivo_perda = :motivo_perda,
                 concorrente = COALESCE(:concorrente, concorrente),
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status_aberto
               AND excluido_em IS NULL'
        );
        $stmt->bindValue(':status_perdido', Negocio::STATUS_PERDIDO, PDO::PARAM_STR);
        $stmt->bindValue(':fechado_por', $atorId, PDO::PARAM_INT);
        $stmt->bindValue(':motivo_perda', $motivoPerda, PDO::PARAM_STR);
        $stmt->bindValue(':concorrente', $concorrente, $concorrente === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status_aberto', Negocio::STATUS_ABERTO, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function moveStage(int $id, int $contaId, string $etapa): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE negocios
             SET etapa = :etapa,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = :status
               AND excluido_em IS NULL'
        );
        $stmt->bindValue(':etapa', $etapa, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':status', Negocio::STATUS_ABERTO, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Projeção por papel. A projeção de colaborador não inclui n.valor.
     */
    private function colunasComContexto(bool $admin): string
    {
        $colunas = $admin ? self::COLUNAS_BASE . ', n.valor' : self::COLUNAS_BASE;

        $colunas .= ', c.nome AS cliente_nome, c.cidade, c.uf,
                     u.nome AS responsavel_nome, u.sobrenome AS responsavel_sobrenome,
                     s.nome AS servico_nome,
                     DATEDIFF(CURDATE(), COALESCE(
                         (SELECT MAX(h.criado_em)
                          FROM negocio_historico h
                          WHERE h.negocio_id = n.id
                            AND h.conta_id = n.conta_id
                            AND h.tipo = \'etapa\'),
                         n.criado_em
                     )) AS dias_etapa';

        if ($this->temTarefas()) {
            $colunas .= ',
                     (SELECT MIN(t.prazo)
                      FROM tarefas t
                      WHERE t.negocio_id = n.id
                        AND t.status = \'pendente\') AS proxima_tarefa';
        } else {
            // A tabela tarefas pertence à TASK-13. Até ela existir, o card
            // mostra "Sem tarefa".
            $colunas .= ', NULL AS proxima_tarefa';
        }

        return $colunas;
    }

    /**
     * @param array{responsavel?:int|null,cliente?:int|null,origem?:string|null,de?:string|null,ate?:string|null,prioridades?:bool} $filtros
     * @return array{0:array<int, string>,1:array<string, mixed>}
     */
    private function whereFunnel(int $contaId, array $filtros): array
    {
        $where = [
            'n.conta_id = :conta_id',
            'n.status = :status_aberto',
            'n.excluido_em IS NULL',
        ];
        $params = [
            'conta_id' => $contaId,
            'status_aberto' => Negocio::STATUS_ABERTO,
        ];

        $responsavel = (int) ($filtros['responsavel'] ?? 0);
        if ($responsavel > 0) {
            $where[] = 'n.responsavel_id = :responsavel';
            $params['responsavel'] = $responsavel;
        }

        $cliente = (int) ($filtros['cliente'] ?? 0);
        if ($cliente > 0) {
            $where[] = 'n.cliente_id = :cliente';
            $params['cliente'] = $cliente;
        }

        $origem = (string) ($filtros['origem'] ?? '');
        if ($origem !== '') {
            $where[] = 'n.origem = :origem';
            $params['origem'] = $origem;
        }

        $de = (string) ($filtros['de'] ?? '');
        if ($de !== '') {
            $where[] = 'n.previsao_fechamento >= :de';
            $params['de'] = $de;
        }

        $ate = (string) ($filtros['ate'] ?? '');
        if ($ate !== '') {
            $where[] = 'n.previsao_fechamento <= :ate';
            $params['ate'] = $ate;
        }

        if (($filtros['prioridades'] ?? false) === true) {
            $where[] = '(n.previsao_fechamento < CURDATE()
                         OR n.previsao_fechamento <= DATE_ADD(CURDATE(), INTERVAL 7 DAY))';
        }

        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $params
     */
    private function bindParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $nome => $valor) {
            $tipo = in_array($nome, ['conta_id', 'responsavel', 'cliente'], true)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;
            $stmt->bindValue(':' . $nome, $valor, $tipo);
        }
    }

    private function temTarefas(): bool
    {
        if ($this->tarefasDisponivel !== null) {
            return $this->tarefasDisponivel;
        }

        $stmt = $this->pdo->query("SHOW TABLES LIKE 'tarefas'");
        $this->tarefasDisponivel = $stmt !== false && $stmt->fetchColumn() !== false;

        return $this->tarefasDisponivel;
    }
}
