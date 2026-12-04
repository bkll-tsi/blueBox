-- ==========================================================
-- SEED DE DEMONTRACAO — Blue Box
-- Pre-requisito: database/database.sql importado (schema).
-- Senha de todos os usuarios: BlueBox@2026!
-- Destrutivo apenas para os dados das contas 1, 2 e 3.
-- Nao cria nem apaga tabelas. Executar somente em desenvolvimento.
-- ==========================================================
SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET @senha_demo = '$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..';

-- ---------- limpeza idempotente (contas 1-3) ----------
SET FOREIGN_KEY_CHECKS = 0;

-- A tabela funil_etapas existe em instalacoes com a FK (conta_id, etapa).
-- O bloco condicional mantem o seed compativel com bases que ainda nao a possuem.
SET @tem_funil_etapas := (
    SELECT COUNT(*)
    FROM information_schema.tables
    WHERE table_schema = DATABASE()
      AND table_name = 'funil_etapas'
);
SET @sql_limpa_funil := IF(
    @tem_funil_etapas > 0,
    'DELETE FROM funil_etapas WHERE conta_id IN (1, 2, 3)',
    'SELECT 1'
);
PREPARE stmt_limpa_funil FROM @sql_limpa_funil;
EXECUTE stmt_limpa_funil;
DEALLOCATE PREPARE stmt_limpa_funil;

DELETE FROM negocio_comentarios WHERE conta_id IN (1, 2, 3);
DELETE FROM notificacoes WHERE conta_id IN (1, 2, 3);
DELETE FROM motivos_perda WHERE conta_id IN (1, 2, 3);
DELETE FROM porte_historico WHERE conta_id IN (1, 2, 3);
DELETE FROM execucoes_servico WHERE conta_id IN (1, 2, 3);
DELETE FROM negocio_pessoas WHERE conta_id IN (1, 2, 3);
DELETE FROM interacoes WHERE conta_id IN (1, 2, 3);
DELETE FROM propostas WHERE conta_id IN (1, 2, 3);
DELETE FROM documentos WHERE conta_id IN (1, 2, 3);
DELETE FROM tarefas WHERE conta_id IN (1, 2, 3);
DELETE FROM negocio_historico WHERE conta_id IN (1, 2, 3);
DELETE FROM negocios WHERE conta_id IN (1, 2, 3);
DELETE FROM servicos WHERE conta_id IN (1, 2, 3);
DELETE FROM clientes WHERE conta_id IN (1, 2, 3);
DELETE FROM confirmacao_email WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id IN (1, 2, 3));
DELETE FROM recuperacao_senha WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id IN (1, 2, 3));
DELETE FROM remember_tokens WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id IN (1, 2, 3));
DELETE FROM convites WHERE conta_id IN (1, 2, 3);
DELETE FROM usuarios WHERE conta_id IN (1, 2, 3);
DELETE FROM contas WHERE id IN (1, 2, 3);
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- contas ----------
INSERT INTO contas
    (id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
     status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde, criado_em)
VALUES
    (1, 'Ateliê Aurora Design', '11222333000181', 'Design e comunicação', 'ME', 'Prestação de Serviços',
     'São Paulo', 'SP', 'trial', NULL,
     DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), NULL,
     DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (2, 'Oficina Norte', '11444777000161', 'Manutenção automotiva', 'MEI', 'Prestação de Serviços',
     'Belo Horizonte', 'MG', 'ativo', 'mei',
     DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY),
     DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (3, 'Metalúrgica Horizonte', '98765432000198', 'Metalurgia', 'EPP', 'Indústria',
     'Joinville', 'SC', 'bloqueado', NULL,
     DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), NULL,
     DATE_SUB(NOW(), INTERVAL 20 DAY));

-- ---------- etapas do funil (quando a tabela existe) ----------
SET @sql_insere_funil := IF(
    @tem_funil_etapas > 0,
    'INSERT INTO funil_etapas
        (conta_id, slug, nome, ordem, probabilidade, cor, is_fechamento)
     VALUES
        (1, ''prospeccao'', ''Prospecção'', 1, 10, ''primary'', 0),
        (1, ''qualificacao'', ''Qualificação'', 2, 25, ''info'', 0),
        (1, ''envio_proposta'', ''Envio de proposta'', 3, 40, ''warning'', 0),
        (1, ''reuniao_agendada'', ''Reunião agendada'', 4, 60, ''purple'', 0),
        (1, ''negociacao'', ''Negociação'', 5, 80, ''success'', 0),
        (1, ''fechamento'', ''Fechamento'', 6, 90, ''navy'', 1),
        (2, ''prospeccao'', ''Prospecção'', 1, 10, ''primary'', 0),
        (2, ''qualificacao'', ''Qualificação'', 2, 25, ''info'', 0),
        (2, ''envio_proposta'', ''Envio de proposta'', 3, 40, ''warning'', 0),
        (2, ''reuniao_agendada'', ''Reunião agendada'', 4, 60, ''purple'', 0),
        (2, ''negociacao'', ''Negociação'', 5, 80, ''success'', 0),
        (2, ''fechamento'', ''Fechamento'', 6, 90, ''navy'', 1)',
    'SELECT 1'
);
PREPARE stmt_insere_funil FROM @sql_insere_funil;
EXECUTE stmt_insere_funil;
DEALLOCATE PREPARE stmt_insere_funil;

-- ---------- usuarios ----------
INSERT INTO usuarios
    (id, conta_id, nome, sobrenome, email, whatsapp, senha_hash, papel, status,
     pode_editar_negocio, pode_excluir_negocio, pode_fechar_negocio,
     email_confirmado_em, criado_em)
VALUES
    (1, 1, 'Rafael', 'Almeida', 'rafael@aurora.test', '11987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (2, 1, 'Ana', 'Souza', 'ana@aurora.test', '11987654322', @senha_demo,
     'colaborador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (3, 1, 'Bruno', 'Lima', 'bruno@aurora.test', '11987654323', @senha_demo,
     'colaborador', 'ativo', 1, 1, 1, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (4, 2, 'Carla', 'Mendes', 'carla@oficina.test', '31987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (5, 3, 'Diego', 'Rocha', 'diego@metalhorizonte.test', '47987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY));

-- ---------- convites ----------
INSERT INTO convites
    (id, conta_id, email, nome, token_hash, status, expira_em, vaga_reservada, criado_por, criado_em)
VALUES
    (1, 2, 'maria@oficina.test', 'Maria Prado',
     '927882fcc28cd5d918e018e6eb0e858cf26fc82b352f370dae00d03b96a3c23c',
     'pendente', DATE_ADD(NOW(), INTERVAL 36 HOUR), 1, 4, DATE_SUB(NOW(), INTERVAL 12 HOUR));

-- ---------- clientes ----------
INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, criado_por, criado_em)
VALUES
    (1, 1, 'Construtora Vega', 'contato@vega.test', '1133334444', NULL, 'São Paulo', 'SP', 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 1, 'Studio Lume', 'oi@lume.test', '1933334444', NULL, 'Campinas', 'SP', 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
    (3, 1, 'Padaria Bom Dia', 'bomdia@padaria.test', '1333334444', NULL, 'Santos', 'SP', 2, DATE_SUB(NOW(), INTERVAL 25 DAY)),
    (4, 1, 'Clínica Sereno', 'contato@sereno.test', '1133335555', NULL, 'São Paulo', 'SP', 1, DATE_SUB(NOW(), INTERVAL 22 DAY)),
    (5, 1, 'Escola Criativa', 'secretaria@criativa.test', '1133336666', NULL, 'Osasco', 'SP', 2, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (6, 1, 'Restaurante Maré', 'reservas@mare.test', '1333337777', NULL, 'Guarujá', 'SP', 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),
    (7, 2, 'Oficina Bairro', 'contato@oficinabairro.test', '3133334444', NULL, 'Belo Horizonte', 'MG', 4, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (8, 2, 'Moto Peças Silva', 'silva@motopecas.test', '3133335555', NULL, 'Contagem', 'MG', 4, DATE_SUB(NOW(), INTERVAL 15 DAY)),
    (9, 2, 'Transportes Rota', 'rota@transportes.test', '3133336666', NULL, 'Belo Horizonte', 'MG', 4, DATE_SUB(NOW(), INTERVAL 10 DAY));

-- ---------- servicos ----------
INSERT INTO servicos (id, conta_id, nome, descricao, valor_referencia, ativo, criado_em)
VALUES
    (1, 1, 'Identidade visual', 'Logo, paleta, tipografia e manual básico.', 4500.00, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 1, 'Site institucional', 'Site responsivo de até 6 páginas.', 8000.00, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (3, 1, 'Gestão de redes sociais', 'Planejamento e 12 posts por mês.', 2500.00, 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
    (4, 1, 'Consultoria de marca', 'Diagnóstico e plano de posicionamento.', 6000.00, 1, DATE_SUB(NOW(), INTERVAL 26 DAY)),
    (5, 2, 'Manutenção preventiva', 'Revisão completa com troca de óleo.', 350.00, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (6, 2, 'Diagnóstico elétrico', 'Verificação de bateria, alternador e partida.', 180.00, 1, DATE_SUB(NOW(), INTERVAL 18 DAY));

-- ---------- negocios ----------
INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, motivo_perda, concorrente, condicao_pagamento,
     data_fechamento, fechado_por, criado_por, criado_em)
VALUES
    (1, 1, 'Identidade visual — Construtora Vega', 1, 1, 1, 4500.00, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (2, 1, 'Site institucional — Studio Lume', 2, 2, 2, 8000.00, 'prospeccao', 'instagram',
     DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (3, 1, 'Social media — Padaria Bom Dia', 3, 2, 3, 2500.00, 'qualificacao', 'whatsapp',
     DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 2,
     DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (4, 1, 'Consultoria — Clínica Sereno', 4, 1, 4, 6000.00, 'envio_proposta', 'site',
     DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 7 DAY)),
    (5, 1, 'Rebranding — Escola Criativa', 5, 3, 1, 12000.00, 'reuniao_agendada', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 3,
     DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (6, 1, 'Site + social — Restaurante Maré', 6, 2, 2, 10500.00, 'negociacao', 'instagram',
     DATE_ADD(CURDATE(), INTERVAL 8 DAY), 'aberto', NULL, NULL, '3x sem juros', NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (7, 1, 'Identidade visual — Construtora Vega (fase 2)', 1, 1, 1, 3000.00, 'fechamento', 'outro',
     DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (8, 1, 'Site institucional — Studio Lume (2025)', 2, 2, 2, 7800.00, 'fechamento', 'site',
     DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'ganho', NULL, NULL, '50% + 50%',
     DATE_SUB(NOW(), INTERVAL 55 DAY), 1, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (9, 1, 'Social media — Padaria Bom Dia (mensal)', 3, 2, 3, 2500.00, 'fechamento', 'whatsapp',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'ganho', NULL, NULL, 'mensal',
     DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 2, DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (10, 1, 'Consultoria — Clínica Sereno', 4, 1, 4, 6000.00, 'negociacao', 'site',
     DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'perdido', 'Preço acima do orçamento', 'Agência Norte',
     NULL, DATE_SUB(NOW(), INTERVAL 8 DAY), 1, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (11, 2, 'Revisão — Oficina Bairro', 7, 4, 5, 350.00, 'fechamento', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'ganho', NULL, NULL, 'à vista',
     DATE_SUB(NOW(), INTERVAL 1 DAY), 4, 4, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (12, 2, 'Diagnóstico — Moto Peças Silva', 8, 4, 6, 180.00, 'negociacao', 'whatsapp',
     DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 4,
     DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (13, 2, 'Manutenção — Transportes Rota', 9, 4, 5, 700.00, 'prospeccao', 'site',
     DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'perdido', 'Cliente optou por oficina parceira', NULL,
     NULL, DATE_SUB(NOW(), INTERVAL 12 DAY), 4, 4, DATE_SUB(NOW(), INTERVAL 25 DAY));

-- ---------- historico ----------
INSERT INTO negocio_historico (conta_id, negocio_id, usuario_id, tipo, descricao, criado_em)
VALUES
    (1, 1, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (1, 1, 2, 'interacao', 'Cliente pediu portfólio e confirmou reunião.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 6 HOUR),
    (1, 2, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 3, 2, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (1, 3, 2, 'interacao', 'Primeiro contato por WhatsApp.', DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 3 HOUR),
    (1, 4, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
    (1, 4, 1, 'etapa', 'Etapa alterada de Prospecção para Envio de proposta.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 5, 3, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (1, 5, 3, 'etapa', 'Etapa alterada para Reunião agendada.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (1, 6, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (1, 6, 2, 'interacao', 'Reunião inicial; cliente quer site e social.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR),
    (1, 6, 2, 'etapa', 'Etapa alterada de Qualificação para Negociação.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (1, 6, 1, 'interacao', 'Enviado orçamento revisado.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 7, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (1, 8, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (1, 8, 1, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 55 DAY)),
    (1, 9, 2, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (1, 9, 1, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 10, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (1, 10, 1, 'perda', 'Negócio marcado como perdido: Preço acima do orçamento.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (2, 11, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (2, 11, 4, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 12, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (2, 13, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
    (2, 13, 4, 'perda', 'Negócio marcado como perdido.', DATE_SUB(NOW(), INTERVAL 12 DAY));

-- ---------- tarefas ----------
INSERT INTO tarefas
    (id, conta_id, negocio_id, titulo, descricao, prazo, status, responsavel_id, criado_por, concluido_em, criado_em)
VALUES
    (1, 1, 1, 'Ligar para a Construtora Vega', 'Confirmar interesse e agendar visita.', TIMESTAMP(CURDATE(), '10:00:00'), 'pendente', 2, 1, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (2, 1, 3, 'Enviar proposta comercial', 'Incluir pacote de 12 posts.', DATE_ADD(NOW(), INTERVAL 2 DAY), 'pendente', 2, 1, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (3, 1, 6, 'Reunião de negociação', 'Apresentar orçamento revisado.', TIMESTAMP(CURDATE(), '15:00:00'), 'pendente', 1, 2, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (4, 1, 9, 'Follow-up pós-fechamento', 'Enviar pesquisa de satisfação.', DATE_SUB(NOW(), INTERVAL 1 DAY), 'concluida', 2, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY));

-- ---------- documentos ----------
-- O caminho e relativo a storage/ (padrao resolvido pelo DocumentService):
-- storage/uploads/{conta_id}/{negocio_id}/{nome_armazenado}
INSERT INTO documentos
    (id, conta_id, negocio_id, nome_original, nome_armazenado, caminho, mime, extensao, tamanho, enviado_por, criado_em)
VALUES
    (1, 1, 6, 'briefing-mare.pdf', 'demo_doc_0001.pdf', 'uploads/1/6/demo_doc_0001.pdf',
     'application/pdf', 'pdf', 24576, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (2, 1, 9, 'contrato-padaria.docx', 'demo_doc_0002.docx', 'uploads/1/9/demo_doc_0002.docx',
     'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx', 18432, 1,
     DATE_SUB(NOW(), INTERVAL 10 DAY));

-- ---------- propostas ----------
INSERT INTO propostas (id, conta_id, negocio_id, descricao, condicao_pagamento, valor, criado_por, criado_em)
VALUES
    (1, 1, 4, 'Diagnóstico de marca, oficinas e plano de posicionamento.', '50% na aprovação; 50% na entrega', 6000.00, 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (2, 1, 6, 'Site institucional e gestão de social media por 6 meses.', '3x sem juros', 10500.00, 1, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ---------- interacoes ----------
INSERT INTO interacoes (id, conta_id, negocio_id, canal, resumo, data_interacao, criado_por, criado_em)
VALUES
    (1, 1, 1, 'whatsapp', 'Cliente pediu portfólio e confirmou reunião.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 6 HOUR, 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (2, 1, 6, 'whatsapp', 'Reunião inicial; cliente quer site e social.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR, 2, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (3, 1, 6, 'whatsapp', 'Enviado orçamento revisado.', DATE_SUB(NOW(), INTERVAL 2 DAY), 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (4, 1, 9, 'whatsapp', 'Aprovação do contrato pelo WhatsApp.', DATE_SUB(NOW(), INTERVAL 3 DAY), 2, DATE_SUB(NOW(), INTERVAL 3 DAY));

-- ---------- pessoas ----------
INSERT INTO negocio_pessoas (id, conta_id, negocio_id, nome, email, telefone, cargo, principal, criado_em)
VALUES
    (1, 1, 6, 'Marina Costa', 'marina@mare.test', '13987654321', 'Gerente', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (2, 1, 6, 'Paulo Costa', 'paulo@mare.test', '13987654322', 'Proprietário', 0, DATE_SUB(NOW(), INTERVAL 6 DAY));

-- ---------- execucoes ----------
INSERT INTO execucoes_servico
    (id, conta_id, negocio_id, servico_id, cliente_id, responsavel_id, status, prazo,
     iniciado_em, concluido_em, observacoes, criado_em)
VALUES
    (1, 2, 11, 5, 7, 4, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY),
     'Revisão concluída e veículo entregue.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 1, 9, 3, 3, 2, 'em_execucao', DATE_ADD(CURDATE(), INTERVAL 25 DAY),
     DATE_SUB(NOW(), INTERVAL 2 DAY), NULL,
     'Calendário editorial aprovado; produção em andamento.', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ---------- historico de porte ----------
INSERT INTO porte_historico
    (id, conta_id, porte_anterior, porte_novo, ramo_anterior, ramo_novo,
     usuarios_ativos, convites_pendentes, dados_revalidados_em, alterado_por, criado_em)
VALUES
    (1, 1, 'MEI', 'ME', 'Prestação de Serviços', 'Prestação de Serviços', 2, 0,
     DATE_SUB(NOW(), INTERVAL 20 DAY), 1, DATE_SUB(NOW(), INTERVAL 20 DAY));
