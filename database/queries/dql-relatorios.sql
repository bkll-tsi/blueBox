-- ============================================================
-- DQL — CONSULTAS DE RELATÓRIOS — BLUE BOX
-- Banco: MySQL 8 / MariaDB 10.4+ (XAMPP)
-- Uso: mysql -u root bluebox < database/queries/dql-relatorios.sql
-- As consultas são somente leitura (SELECT) e respeitam conta_id.
-- Ajuste as variáveis abaixo para a conta e o período desejados.
-- ============================================================

USE bluebox;

SET @conta_id := 1;
SET @inicio := DATE_FORMAT(CURDATE(), '%Y-01-01');
SET @fim := NOW();

-- ------------------------------------------------------------
-- 1. VISÃO GERAL DA CONTA
-- ------------------------------------------------------------
SELECT
    c.id,
    c.nome_empresa,
    c.cnpj,
    c.porte,
    c.ramo_atividade,
    c.status_conta,
    c.plano_codigo,
    c.trial_fim,
    (SELECT COUNT(*) FROM usuarios u
      WHERE u.conta_id = c.id AND u.excluido_em IS NULL) AS usuarios,
    (SELECT COUNT(*) FROM clientes cl
      WHERE cl.conta_id = c.id AND cl.excluido_em IS NULL) AS clientes,
    (SELECT COUNT(*) FROM negocios n
      WHERE n.conta_id = c.id AND n.excluido_em IS NULL) AS negocios
FROM contas c
WHERE c.id = @conta_id;

-- ------------------------------------------------------------
-- 2. FUNIL POR ETAPA (NEGÓCIOS ABERTOS)
-- Probabilidades: 10/25/40/60/80/90
-- ------------------------------------------------------------
SELECT
    n.etapa,
    COUNT(*) AS negocios,
    COALESCE(SUM(n.valor), 0) AS valor_total,
    ROUND(SUM(
        COALESCE(n.valor, 0) *
        CASE n.etapa
            WHEN 'prospeccao' THEN 0.10
            WHEN 'qualificacao' THEN 0.25
            WHEN 'envio_proposta' THEN 0.40
            WHEN 'reuniao_agendada' THEN 0.60
            WHEN 'negociacao' THEN 0.80
            WHEN 'fechamento' THEN 0.90
            ELSE 0
        END
    ), 2) AS previsao_ponderada,
    SUM(CASE WHEN n.previsao_fechamento < CURDATE() THEN 1 ELSE 0 END) AS atrasados,
    SUM(CASE WHEN n.previsao_fechamento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS quentes
FROM negocios n
WHERE n.conta_id = @conta_id
  AND n.status = 'aberto'
  AND n.excluido_em IS NULL
GROUP BY n.etapa
ORDER BY FIELD(n.etapa,
    'prospeccao', 'qualificacao', 'envio_proposta',
    'reuniao_agendada', 'negociacao', 'fechamento');

-- ------------------------------------------------------------
-- 3. FATURAMENTO POR MÊS (NEGÓCIOS GANHOS)
-- ------------------------------------------------------------
SELECT
    DATE_FORMAT(n.data_fechamento, '%Y-%m') AS mes,
    COUNT(*) AS ganhos,
    COALESCE(SUM(n.valor), 0) AS faturamento,
    ROUND(AVG(n.valor), 2) AS ticket_medio
FROM negocios n
WHERE n.conta_id = @conta_id
  AND n.status = 'ganho'
  AND n.excluido_em IS NULL
  AND n.data_fechamento >= @inicio
  AND n.data_fechamento <= @fim
GROUP BY DATE_FORMAT(n.data_fechamento, '%Y-%m')
ORDER BY mes;

-- ------------------------------------------------------------
-- 4. CONVERSÃO DO PERÍODO
-- ------------------------------------------------------------
SELECT
    SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) AS ganhos,
    SUM(CASE WHEN n.status = 'perdido' THEN 1 ELSE 0 END) AS perdidos,
    ROUND(
        SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) /
        NULLIF(SUM(CASE WHEN n.status IN ('ganho', 'perdido') THEN 1 ELSE 0 END), 0) * 100,
        2
    ) AS conversao_percentual,
    ROUND(AVG(CASE WHEN n.status = 'ganho' THEN n.valor END), 2) AS ticket_medio_ganho,
    ROUND(AVG(CASE
        WHEN n.status = 'ganho' THEN TIMESTAMPDIFF(DAY, n.criado_em, n.data_fechamento)
    END), 1) AS ciclo_medio_dias
FROM negocios n
WHERE n.conta_id = @conta_id
  AND n.excluido_em IS NULL
  AND n.data_fechamento >= @inicio
  AND n.data_fechamento <= @fim;

-- ------------------------------------------------------------
-- 5. RANKING POR VENDEDOR
-- ------------------------------------------------------------
SELECT
    u.id AS usuario_id,
    CONCAT(u.nome, ' ', u.sobrenome) AS vendedor,
    SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) AS ganhos,
    SUM(CASE WHEN n.status = 'perdido' THEN 1 ELSE 0 END) AS perdidos,
    COALESCE(SUM(CASE WHEN n.status = 'ganho' THEN n.valor ELSE 0 END), 0) AS faturamento,
    ROUND(
        SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) /
        NULLIF(SUM(CASE WHEN n.status IN ('ganho', 'perdido') THEN 1 ELSE 0 END), 0) * 100,
        2
    ) AS conversao_percentual,
    ROUND(AVG(CASE WHEN n.status = 'ganho' THEN n.valor END), 2) AS ticket_medio
FROM usuarios u
LEFT JOIN negocios n
       ON n.responsavel_id = u.id
      AND n.conta_id = u.conta_id
      AND n.excluido_em IS NULL
      AND n.data_fechamento >= @inicio
      AND n.data_fechamento <= @fim
WHERE u.conta_id = @conta_id
  AND u.excluido_em IS NULL
GROUP BY u.id, u.nome, u.sobrenome
ORDER BY faturamento DESC, ganhos DESC;

-- ------------------------------------------------------------
-- 6. MOTIVOS DE PERDA
-- ------------------------------------------------------------
SELECT
    COALESCE(NULLIF(TRIM(n.motivo_perda), ''), 'Não informado') AS motivo,
    COUNT(*) AS perdas,
    ROUND(
        COUNT(*) / NULLIF((SELECT COUNT(*) FROM negocios x
                            WHERE x.conta_id = @conta_id
                              AND x.status = 'perdido'
                              AND x.excluido_em IS NULL
                              AND x.data_fechamento >= @inicio
                              AND x.data_fechamento <= @fim), 0) * 100,
        2
    ) AS percentual
FROM negocios n
WHERE n.conta_id = @conta_id
  AND n.status = 'perdido'
  AND n.excluido_em IS NULL
  AND n.data_fechamento >= @inicio
  AND n.data_fechamento <= @fim
GROUP BY motivo
ORDER BY perdas DESC;

-- ------------------------------------------------------------
-- 7. ORIGEM DOS NEGÓCIOS
-- ------------------------------------------------------------
SELECT
    n.origem,
    COUNT(*) AS negocios,
    SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) AS ganhos,
    COALESCE(SUM(CASE WHEN n.status = 'ganho' THEN n.valor ELSE 0 END), 0) AS faturamento
FROM negocios n
WHERE n.conta_id = @conta_id
  AND n.excluido_em IS NULL
  AND n.criado_em >= @inicio
  AND n.criado_em <= @fim
GROUP BY n.origem
ORDER BY negocios DESC;

-- ------------------------------------------------------------
-- 8. CLIENTES COM MAIS NEGÓCIOS E FATURAMENTO
-- ------------------------------------------------------------
SELECT
    cl.id,
    cl.nome,
    cl.cidade,
    cl.uf,
    COUNT(n.id) AS total_negocios,
    SUM(CASE WHEN n.status = 'aberto' THEN 1 ELSE 0 END) AS em_aberto,
    SUM(CASE WHEN n.status = 'ganho' THEN 1 ELSE 0 END) AS ganhos,
    COALESCE(SUM(CASE WHEN n.status = 'ganho' THEN n.valor ELSE 0 END), 0) AS faturamento,
    MAX(n.data_fechamento) AS ultima_compra
FROM clientes cl
LEFT JOIN negocios n
       ON n.cliente_id = cl.id
      AND n.conta_id = cl.conta_id
      AND n.excluido_em IS NULL
WHERE cl.conta_id = @conta_id
  AND cl.excluido_em IS NULL
GROUP BY cl.id, cl.nome, cl.cidade, cl.uf
ORDER BY faturamento DESC, total_negocios DESC
LIMIT 20;

-- ------------------------------------------------------------
-- 9. SERVIÇOS EM EXECUÇÃO
-- ------------------------------------------------------------
SELECT
    e.status,
    COUNT(*) AS execucoes,
    SUM(CASE WHEN e.prazo < CURDATE() AND e.status IN ('planejado', 'em_execucao', 'pausado') THEN 1 ELSE 0 END) AS atrasadas
FROM execucoes_servico e
WHERE e.conta_id = @conta_id
GROUP BY e.status
ORDER BY FIELD(e.status, 'planejado', 'em_execucao', 'pausado', 'concluido', 'cancelado');

-- ------------------------------------------------------------
-- 10. AGENDA DOS PRÓXIMOS 30 DIAS (TAREFAS + PREVISÕES)
-- ------------------------------------------------------------
SELECT
    'tarefa' AS tipo,
    t.id,
    t.titulo AS descricao,
    t.prazo AS data_evento,
    CONCAT(u.nome, ' ', u.sobrenome) AS responsavel,
    t.status
FROM tarefas t
JOIN usuarios u ON u.id = t.responsavel_id AND u.conta_id = t.conta_id
WHERE t.conta_id = @conta_id
  AND t.status = 'pendente'
  AND t.prazo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
UNION ALL
SELECT
    'previsao' AS tipo,
    n.id,
    n.titulo AS descricao,
    n.previsao_fechamento AS data_evento,
    CONCAT(u.nome, ' ', u.sobrenome) AS responsavel,
    n.status
FROM negocios n
JOIN usuarios u ON u.id = n.responsavel_id AND u.conta_id = n.conta_id
WHERE n.conta_id = @conta_id
  AND n.status = 'aberto'
  AND n.excluido_em IS NULL
  AND n.previsao_fechamento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
ORDER BY data_evento, tipo;

-- ------------------------------------------------------------
-- 11. EQUIPE, VAGAS E CONVITES PENDENTES
-- ------------------------------------------------------------
SELECT
    u.id,
    CONCAT(u.nome, ' ', u.sobrenome) AS usuario,
    u.email,
    u.papel,
    u.status,
    u.pode_editar_negocio,
    u.pode_excluir_negocio,
    u.pode_fechar_negocio,
    u.ultimo_acesso_em
FROM usuarios u
WHERE u.conta_id = @conta_id
  AND u.excluido_em IS NULL
ORDER BY FIELD(u.papel, 'administrador', 'colaborador'), u.nome;

SELECT
    i.id,
    i.email,
    i.status,
    i.expira_em,
    i.vaga_reservada,
    TIMESTAMPDIFF(HOUR, NOW(), i.expira_em) AS horas_restantes
FROM convites i
WHERE i.conta_id = @conta_id
  AND i.status = 'pendente'
ORDER BY i.expira_em;

-- ------------------------------------------------------------
-- 12. PROPOSTAS AGUARDANDO APROVAÇÃO
-- ------------------------------------------------------------
SELECT
    p.id,
    p.negocio_id,
    n.titulo AS negocio,
    cl.nome AS cliente,
    p.valor,
    p.desconto_percentual,
    p.custo_estimado,
    p.aprovacao_status,
    p.aprovacao_solicitada_em,
    CONCAT(u.nome, ' ', u.sobrenome) AS solicitado_por
FROM propostas p
JOIN negocios n ON n.id = p.negocio_id AND n.conta_id = p.conta_id
JOIN clientes cl ON cl.id = n.cliente_id AND cl.conta_id = n.conta_id
LEFT JOIN usuarios u ON u.id = p.aprovacao_solicitada_por AND u.conta_id = p.conta_id
WHERE p.conta_id = @conta_id
  AND p.excluido_em IS NULL
  AND p.aprovacao_status = 'pendente'
ORDER BY p.aprovacao_solicitada_em;

-- ------------------------------------------------------------
-- 13. DOCUMENTOS POR NEGÓCIO
-- ------------------------------------------------------------
SELECT
    n.id AS negocio_id,
    n.titulo AS negocio,
    COUNT(d.id) AS documentos,
    COALESCE(SUM(d.tamanho), 0) AS bytes_total,
    ROUND(COALESCE(SUM(d.tamanho), 0) / 1024 / 1024, 2) AS mb_total
FROM negocios n
LEFT JOIN documentos d
       ON d.negocio_id = n.id
      AND d.conta_id = n.conta_id
      AND d.excluido_em IS NULL
WHERE n.conta_id = @conta_id
  AND n.excluido_em IS NULL
GROUP BY n.id, n.titulo
HAVING documentos > 0
ORDER BY documentos DESC;

-- ------------------------------------------------------------
-- 14. NOTIFICAÇÕES NÃO LIDAS
-- ------------------------------------------------------------
SELECT
    no.id,
    CONCAT(u.nome, ' ', u.sobrenome) AS destinatario,
    no.titulo,
    no.mensagem,
    no.url,
    no.criado_em
FROM notificacoes no
JOIN usuarios u ON u.id = no.usuario_id AND u.conta_id = no.conta_id
WHERE no.conta_id = @conta_id
  AND no.lida_em IS NULL
ORDER BY no.criado_em DESC;

-- ------------------------------------------------------------
-- 15. HISTÓRICO RECENTE DO NEGÓCIO
-- ------------------------------------------------------------
SELECT
    h.id,
    h.negocio_id,
    n.titulo AS negocio,
    h.tipo,
    h.descricao,
    CONCAT(u.nome, ' ', u.sobrenome) AS autor,
    h.criado_em
FROM negocio_historico h
JOIN negocios n ON n.id = h.negocio_id AND n.conta_id = h.conta_id
LEFT JOIN usuarios u ON u.id = h.usuario_id AND u.conta_id = h.conta_id
WHERE h.conta_id = @conta_id
ORDER BY h.criado_em DESC
LIMIT 50;

-- ------------------------------------------------------------
-- 16. NEGÓCIOS ATRASADOS OU SEM TAREFA
-- ------------------------------------------------------------
SELECT
    n.id,
    n.titulo,
    cl.nome AS cliente,
    CONCAT(u.nome, ' ', u.sobrenome) AS responsavel,
    n.etapa,
    n.valor,
    n.previsao_fechamento,
    DATEDIFF(CURDATE(), n.previsao_fechamento) AS dias_atraso,
    (SELECT COUNT(*) FROM tarefas t
      WHERE t.negocio_id = n.id AND t.status = 'pendente') AS tarefas_pendentes
FROM negocios n
JOIN clientes cl ON cl.id = n.cliente_id AND cl.conta_id = n.conta_id
JOIN usuarios u ON u.id = n.responsavel_id AND u.conta_id = n.conta_id
WHERE n.conta_id = @conta_id
  AND n.status = 'aberto'
  AND n.excluido_em IS NULL
  AND (n.previsao_fechamento < CURDATE()
       OR NOT EXISTS (SELECT 1 FROM tarefas t
                       WHERE t.negocio_id = n.id AND t.status = 'pendente'))
ORDER BY dias_atraso DESC, n.previsao_fechamento;

-- ============================================================
-- FIM — DQL de relatórios do Blue Box
-- ============================================================
