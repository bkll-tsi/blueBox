-- ==========================================================
-- TASK-20 — MASSA DE DADOS PARA VALIDAÇÃO DO PAINEL
-- ==========================================================
-- Pré-requisitos:
--   - schema base importado;
--   - migrations das TASK-09, 10, 11, 12, 13, 14, 15, 16, 18 aplicadas.
--
-- Contas de teste: 9001 a 9006.
-- Senha de todos os usuários: BlueBox@2026!
--
-- O script é idempotente APENAS para as contas 9001–9006.
-- Ele não altera dados de outras contas.
--
-- Uso:
--   mysql -u root -p bluebox < database/seeds/task-20-painel-testes.sql
--   ou importar pelo phpMyAdmin.
-- ==========================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET @senha_demo = '$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..';

-- ----------------------------------------------------------
-- Limpeza idempotente apenas das contas de teste
-- ----------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM propostas WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM documentos WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM negocio_pessoas WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM negocio_comentarios WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM interacoes WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM negocio_historico WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM tarefas WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM execucoes_servico WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM motivos_perda WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM porte_historico WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM convites WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM confirmacao_email WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id BETWEEN 9001 AND 9006);
DELETE FROM recuperacao_senha WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id BETWEEN 9001 AND 9006);
DELETE FROM remember_tokens WHERE usuario_id IN (SELECT id FROM usuarios WHERE conta_id BETWEEN 9001 AND 9006);
DELETE FROM negocios WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM servicos WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM clientes WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM usuarios WHERE conta_id BETWEEN 9001 AND 9006;
DELETE FROM contas WHERE id BETWEEN 9001 AND 9006;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------
-- CONTAS
-- 9001 — KPIs (CT-20-01 e CT-20-02)
-- 9002 — Atividades do dia (CT-20-03)
-- 9003 — Inteligência comercial (CT-20-04)
-- 9004 — Painel vazio (CT-20-05A)
-- 9005 — Limite do mês (CT-20-05B)
-- 9006 — Conta bloqueada (validação do middleware trial)
-- ----------------------------------------------------------
INSERT INTO contas
    (id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
     status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde,
     exclusao_solicitada_em, criado_em, atualizado_em, excluido_em)
VALUES
    (9001, 'Painel KPIs Teste', '90000000000191', 'Tecnologia', 'ME', 'Prestação de Serviços',
     'São Paulo', 'SP', 'ativo', 'me', NULL, NULL, NOW(), NULL, NOW(), NOW(), NULL),
    (9002, 'Painel Atividades Teste', '90000000000272', 'Consultoria', 'ME', 'Prestação de Serviços',
     'Campinas', 'SP', 'ativo', 'me', NULL, NULL, NOW(), NULL, NOW(), NOW(), NULL),
    (9003, 'Painel Inteligência Teste', '90000000000353', 'Design', 'ME', 'Prestação de Serviços',
     'Santos', 'SP', 'ativo', 'me', NULL, NULL, NOW(), NULL, NOW(), NOW(), NULL),
    (9004, 'Painel Vazio Teste', '90000000000434', 'Serviços', 'MEI', 'Prestação de Serviços',
     'Osasco', 'SP', 'ativo', 'mei', NULL, NULL, NOW(), NULL, NOW(), NOW(), NULL),
    (9005, 'Painel Limite Mês Teste', '90000000000515', 'Serviços', 'ME', 'Prestação de Serviços',
     'Guarulhos', 'SP', 'ativo', 'me', NULL, NULL, NOW(), NULL, NOW(), NOW(), NULL),
    (9006, 'Painel Bloqueado Teste', '90000000000606', 'Serviços', 'ME', 'Prestação de Serviços',
     'São Paulo', 'SP', 'bloqueado', NULL, DATE_SUB(NOW(), INTERVAL 20 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), NULL, NULL, NOW(), NOW(), NULL);

-- ----------------------------------------------------------
-- USUÁRIOS
-- Senha: BlueBox@2026!
-- ----------------------------------------------------------
INSERT INTO usuarios
    (id, conta_id, nome, sobrenome, email, whatsapp, senha_hash, papel, status,
     email_confirmado_em)
VALUES
    (9001, 9001, 'Admin', 'KPIs', 'painel.kpi.admin@bluebox.test', '11990000001',
     @senha_demo, 'administrador', 'ativo', NOW()),
    (9002, 9001, 'Colaborador', 'KPIs', 'painel.kpi.colab@bluebox.test', '11990000002',
     @senha_demo, 'colaborador', 'ativo', NOW()),
    (9003, 9002, 'Admin', 'Atividades', 'painel.atividades.admin@bluebox.test', '11990000003',
     @senha_demo, 'administrador', 'ativo', NOW()),
    (9004, 9003, 'Admin', 'Inteligência', 'painel.inteligencia.admin@bluebox.test', '11990000004',
     @senha_demo, 'administrador', 'ativo', NOW()),
    (9005, 9004, 'Admin', 'Vazio', 'painel.vazio.admin@bluebox.test', '11990000005',
     @senha_demo, 'administrador', 'ativo', NOW()),
    (9006, 9005, 'Admin', 'Limite', 'painel.limite.admin@bluebox.test', '11990000006',
     @senha_demo, 'administrador', 'ativo', NOW()),
    (9007, 9006, 'Admin', 'Bloqueado', 'painel.bloqueado.admin@bluebox.test', '11990000007',
     @senha_demo, 'administrador', 'ativo', NOW());

-- ==========================================================
-- CONTA 9001 — CT-20-01 / CT-20-02
-- 18 negócios criados no mês:
--   10 ganhos = R$ 50.000,00
--    5 perdidos (3 Preço + 2 Prazo)
--    3 abertos com previsão no mês (10k, 5k e 2k)
-- Previsão ponderada = 10.000*0,80 + 5.000*0,40 + 2.000*0,10 = R$ 10.200,00
-- ==========================================================
INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, observacoes, criado_por, criado_em)
VALUES
    (9001, 9001, 'Cliente KPI 01', 'kpi01@cliente.test', '11981110001', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9002, 9001, 'Cliente KPI 02', 'kpi02@cliente.test', '11981110002', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9003, 9001, 'Cliente KPI 03', 'kpi03@cliente.test', '11981110003', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9004, 9001, 'Cliente KPI 04', 'kpi04@cliente.test', '11981110004', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9005, 9001, 'Cliente KPI 05', 'kpi05@cliente.test', '11981110005', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9006, 9001, 'Cliente KPI 06', 'kpi06@cliente.test', '11981110006', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9007, 9001, 'Cliente KPI 07', 'kpi07@cliente.test', '11981110007', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9008, 9001, 'Cliente KPI 08', 'kpi08@cliente.test', '11981110008', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9009, 9001, 'Cliente KPI 09', 'kpi09@cliente.test', '11981110009', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9010, 9001, 'Cliente KPI 10', 'kpi10@cliente.test', '11981110010', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9011, 9001, 'Cliente KPI 11', 'kpi11@cliente.test', '11981110011', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9012, 9001, 'Cliente KPI 12', 'kpi12@cliente.test', '11981110012', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9013, 9001, 'Cliente KPI 13', 'kpi13@cliente.test', '11981110013', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9014, 9001, 'Cliente KPI 14', 'kpi14@cliente.test', '11981110014', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9015, 9001, 'Cliente KPI 15', 'kpi15@cliente.test', '11981110015', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9016, 9001, 'Cliente KPI 16', 'kpi16@cliente.test', '11981110016', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9017, 9001, 'Cliente KPI 17', 'kpi17@cliente.test', '11981110017', NULL, 'São Paulo', 'SP', NULL, 9001, NOW()),
    (9018, 9001, 'Cliente KPI 18', 'kpi18@cliente.test', '11981110018', NULL, 'São Paulo', 'SP', NULL, 9001, NOW());

INSERT INTO servicos
    (id, conta_id, nome, descricao, valor_referencia, ativo, criado_em)
VALUES
    (9001, 9001, 'Identidade visual', 'Logo, paleta e manual básico.', 5000.00, 1, NOW()),
    (9002, 9001, 'Site institucional', 'Site responsivo.', 8000.00, 1, NOW()),
    (9003, 9001, 'Gestão de redes sociais', 'Planejamento e posts.', 2500.00, 1, NOW()),
    (9004, 9001, 'Consultoria de marca', 'Diagnóstico de posicionamento.', 6000.00, 1, NOW());

-- 10 negócios ganhos no mês — R$ 5.000,00 cada = R$ 50.000,00
INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, condicao_pagamento, concorrente, data_fechamento,
     fechado_por, motivo_perda, criado_por, criado_em)
VALUES
    (9001, 9001, 'Projeto ganho KPI 01', 9001, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9002, 9001, 'Projeto ganho KPI 02', 9002, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9003, 9001, 'Projeto ganho KPI 03', 9003, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9004, 9001, 'Projeto ganho KPI 04', 9004, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9005, 9001, 'Projeto ganho KPI 05', 9005, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9006, 9001, 'Projeto ganho KPI 06', 9006, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9007, 9001, 'Projeto ganho KPI 07', 9007, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9008, 9001, 'Projeto ganho KPI 08', 9008, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9009, 9001, 'Projeto ganho KPI 09', 9009, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),
    (9010, 9001, 'Projeto ganho KPI 10', 9010, 9001, 9001, 5000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9001, NULL, 9001, TIMESTAMP(CURDATE(), '08:00:00')),

-- 5 negócios perdidos no mês: 3 Preço + 2 Prazo
    (9011, 9001, 'Projeto perdido KPI 11', 9011, 9001, 9001, 2000.00, 'negociacao', 'site',
     CURDATE(), 'perdido', NULL, NULL, TIMESTAMP(CURDATE(), '11:00:00'), 9001, 'Preço', 9001, TIMESTAMP(CURDATE(), '08:10:00')),
    (9012, 9001, 'Projeto perdido KPI 12', 9012, 9001, 9001, 2000.00, 'negociacao', 'site',
     CURDATE(), 'perdido', NULL, NULL, TIMESTAMP(CURDATE(), '11:00:00'), 9001, 'Preço', 9001, TIMESTAMP(CURDATE(), '08:10:00')),
    (9013, 9001, 'Projeto perdido KPI 13', 9013, 9001, 9001, 2000.00, 'negociacao', 'site',
     CURDATE(), 'perdido', NULL, NULL, TIMESTAMP(CURDATE(), '11:00:00'), 9001, 'Preço', 9001, TIMESTAMP(CURDATE(), '08:10:00')),
    (9014, 9001, 'Projeto perdido KPI 14', 9014, 9001, 9001, 2000.00, 'negociacao', 'site',
     CURDATE(), 'perdido', NULL, NULL, TIMESTAMP(CURDATE(), '11:00:00'), 9001, 'Prazo', 9001, TIMESTAMP(CURDATE(), '08:10:00')),
    (9015, 9001, 'Projeto perdido KPI 15', 9015, 9001, 9001, 2000.00, 'negociacao', 'site',
     CURDATE(), 'perdido', NULL, NULL, TIMESTAMP(CURDATE(), '11:00:00'), 9001, 'Prazo', 9001, TIMESTAMP(CURDATE(), '08:10:00')),

-- 3 negócios abertos com previsão no mês
    (9016, 9001, 'Previsão KPI — Negociação', 9016, 9001, 9001, 10000.00, 'negociacao', 'indicacao',
     LAST_DAY(CURDATE()), 'aberto', NULL, NULL, NULL, NULL, NULL, 9001, TIMESTAMP(CURDATE(), '08:20:00')),
    (9017, 9001, 'Previsão KPI — Envio de proposta', 9017, 9001, 9001, 5000.00, 'envio_proposta', 'indicacao',
     LAST_DAY(CURDATE()), 'aberto', NULL, NULL, NULL, NULL, NULL, 9001, TIMESTAMP(CURDATE(), '08:20:00')),
    (9018, 9001, 'Previsão KPI — Prospecção', 9018, 9001, 9001, 2000.00, 'prospeccao', 'indicacao',
     LAST_DAY(CURDATE()), 'aberto', NULL, NULL, NULL, NULL, NULL, 9001, TIMESTAMP(CURDATE(), '08:20:00')),

-- 2 negócios ganhos no mês anterior apenas para sustentar execuções ativas.
-- Eles NÃO entram nos KPIs do mês corrente e NÃO aparecem no funil (status ganho).
    (9019, 9001, 'Execução ativa — projeto anterior 01', 9001, 9001, 9001, 1000.00, 'fechamento', 'indicacao',
     LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 'ganho', 'À vista', NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9001, NULL, 9001,
     DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9020, 9001, 'Execução ativa — projeto anterior 02', 9002, 9001, 9001, 1000.00, 'fechamento', 'indicacao',
     LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 'ganho', 'À vista', NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9001, NULL, 9001,
     DATE_SUB(NOW(), INTERVAL 40 DAY));

-- 8 execuções concluídas no mês + 4 ativas (3 em execução + 1 pausada)
INSERT INTO execucoes_servico
    (id, conta_id, negocio_id, servico_id, cliente_id, responsavel_id, status,
     prazo, iniciado_em, concluido_em, observacoes, criado_em)
VALUES
    (9001, 9001, 9001, 9001, 9001, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9002, 9001, 9002, 9001, 9002, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9003, 9001, 9003, 9001, 9003, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9004, 9001, 9004, 9001, 9004, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9005, 9001, 9005, 9001, 9005, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9006, 9001, 9006, 9001, 9006, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9007, 9001, 9007, 9001, 9007, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9008, 9001, 9008, 9001, 9008, 9001, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 5 DAY), TIMESTAMP(CURDATE(), '12:00:00'), 'Execução concluída.', NOW()),
    (9009, 9001, 9009, 9001, 9009, 9001, 'em_execucao', DATE_ADD(CURDATE(), INTERVAL 10 DAY),
     DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, 'Em execução.', NOW()),
    (9010, 9001, 9010, 9001, 9010, 9001, 'em_execucao', DATE_ADD(CURDATE(), INTERVAL 10 DAY),
     DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, 'Em execução.', NOW()),
    (9011, 9001, 9019, 9001, 9001, 9001, 'em_execucao', DATE_ADD(CURDATE(), INTERVAL 10 DAY),
     DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, 'Em execução.', NOW()),
    (9012, 9001, 9020, 9001, 9002, 9001, 'pausado', DATE_ADD(CURDATE(), INTERVAL 10 DAY),
     DATE_SUB(NOW(), INTERVAL 3 DAY), NULL, 'Aguardando cliente.', NOW());

-- ==========================================================
-- CONTA 9002 — CT-20-03 (Atividades do dia)
-- Deve aparecer:
--   Tarefa A (hoje 00:00, atrasada)
--   Tarefa B (hoje 23:59, no prazo)
--   Negócio F (previsão hoje)
-- Não deve aparecer:
--   Tarefa C (ontem), Tarefa D (amanhã), Tarefa E (concluída),
--   Negócio G (previsão amanhã), Negócio H (ganho)
-- ==========================================================
INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, observacoes, criado_por, criado_em)
VALUES
    (9101, 9002, 'Cliente Atividade 01', 'ativ01@cliente.test', '11982220001', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9102, 9002, 'Cliente Atividade 02', 'ativ02@cliente.test', '11982220002', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9103, 9002, 'Cliente Atividade 03', 'ativ03@cliente.test', '11982220003', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9104, 9002, 'Cliente Atividade 04', 'ativ04@cliente.test', '11982220004', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9105, 9002, 'Cliente Atividade 05', 'ativ05@cliente.test', '11982220005', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9106, 9002, 'Cliente Atividade 06', 'ativ06@cliente.test', '11982220006', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9107, 9002, 'Cliente Atividade 07', 'ativ07@cliente.test', '11982220007', NULL, 'Campinas', 'SP', NULL, 9003, NOW()),
    (9108, 9002, 'Cliente Atividade 08', 'ativ08@cliente.test', '11982220008', NULL, 'Campinas', 'SP', NULL, 9003, NOW());

INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, condicao_pagamento, concorrente, data_fechamento,
     fechado_por, motivo_perda, criado_por, criado_em)
VALUES
    (9101, 9002, 'Negócio para tarefa A', 9101, 9003, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9102, 9002, 'Negócio para tarefa B', 9102, 9003, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9103, 9002, 'Negócio para tarefa C', 9103, 9003, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9104, 9002, 'Negócio para tarefa D', 9104, 9003, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9105, 9002, 'Negócio para tarefa E', 9105, 9003, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9106, 9002, 'Negócio com previsão hoje', 9106, 9003, NULL, NULL, 'negociacao', 'indicacao',
     CURDATE(), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9107, 9002, 'Negócio com previsão amanhã', 9107, 9003, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9003, NOW()),
    (9108, 9002, 'Negócio ganho com previsão hoje', 9108, 9003, NULL, 1000.00, 'fechamento', 'indicacao',
     CURDATE(), 'ganho', 'À vista', NULL, TIMESTAMP(CURDATE(), '10:00:00'), 9003, NULL, 9003, NOW());

INSERT INTO tarefas
    (id, conta_id, negocio_id, titulo, descricao, prazo, status, responsavel_id, criado_por,
     concluido_em, criado_em)
VALUES
    (9101, 9002, 9101, 'Tarefa A — hoje 00:00', 'Deve aparecer como atrasada.', TIMESTAMP(CURDATE(), '00:00:00'),
     'pendente', 9003, 9003, NULL, NOW()),
    (9102, 9002, 9102, 'Tarefa B — hoje 23:59', 'Deve aparecer sem badge de atraso.', TIMESTAMP(CURDATE(), '23:59:59'),
     'pendente', 9003, 9003, NULL, NOW()),
    (9103, 9002, 9103, 'Tarefa C — ontem', 'Não deve aparecer.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00'),
     'pendente', 9003, 9003, NULL, NOW()),
    (9104, 9002, 9104, 'Tarefa D — amanhã', 'Não deve aparecer.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00'),
     'pendente', 9003, 9003, NULL, NOW()),
    (9105, 9002, 9105, 'Tarefa E — concluída hoje', 'Não deve aparecer.', TIMESTAMP(CURDATE(), '12:00:00'),
     'concluida', 9003, 9003, TIMESTAMP(CURDATE(), '12:30:00'), NOW());

-- ==========================================================
-- CONTA 9003 — CT-20-04 (Inteligência comercial)
-- Parados: A (9201) e C (9203) = 2
-- Fechamentos próximos: E (9205, +1) e G (9207, +7) = 2
-- Top 3 motivos: Preço 5, Prazo 3, Concorrente 2
-- ==========================================================
INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, observacoes, criado_por, criado_em)
VALUES
    (9201, 9003, 'Cliente Inteligência 01', 'int01@cliente.test', '11983330001', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9202, 9003, 'Cliente Inteligência 02', 'int02@cliente.test', '11983330002', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9203, 9003, 'Cliente Inteligência 03', 'int03@cliente.test', '11983330003', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9204, 9003, 'Cliente Inteligência 04', 'int04@cliente.test', '11983330004', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9205, 9003, 'Cliente Inteligência 05', 'int05@cliente.test', '11983330005', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9206, 9003, 'Cliente Inteligência 06', 'int06@cliente.test', '11983330006', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9207, 9003, 'Cliente Inteligência 07', 'int07@cliente.test', '11983330007', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9208, 9003, 'Cliente Inteligência 08', 'int08@cliente.test', '11983330008', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9209, 9003, 'Cliente Inteligência 09', 'int09@cliente.test', '11983330009', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9210, 9003, 'Cliente Inteligência 10', 'int10@cliente.test', '11983330010', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9211, 9003, 'Cliente Inteligência 11', 'int11@cliente.test', '11983330011', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9212, 9003, 'Cliente Inteligência 12', 'int12@cliente.test', '11983330012', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9213, 9003, 'Cliente Inteligência 13', 'int13@cliente.test', '11983330013', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9214, 9003, 'Cliente Inteligência 14', 'int14@cliente.test', '11983330014', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9215, 9003, 'Cliente Inteligência 15', 'int15@cliente.test', '11983330015', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9216, 9003, 'Cliente Inteligência 16', 'int16@cliente.test', '11983330016', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9217, 9003, 'Cliente Inteligência 17', 'int17@cliente.test', '11983330017', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9218, 9003, 'Cliente Inteligência 18', 'int18@cliente.test', '11983330018', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9219, 9003, 'Cliente Inteligência 19', 'int19@cliente.test', '11983330019', NULL, 'Santos', 'SP', NULL, 9004, NOW()),
    (9220, 9003, 'Cliente Inteligência 20', 'int20@cliente.test', '11983330020', NULL, 'Santos', 'SP', NULL, 9004, NOW());

INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, condicao_pagamento, concorrente, data_fechamento,
     fechado_por, motivo_perda, criado_por, criado_em)
VALUES
    -- Parados: A e C
    (9201, 9003, 'Parado A — último evento há 20 dias', 9201, 9004, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004,
     DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (9202, 9003, 'Ativo B — último evento há 5 dias', 9202, 9004, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004,
     DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (9203, 9003, 'Parado C — criado há 16 dias sem evento', 9203, 9004, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004,
     DATE_SUB(NOW(), INTERVAL 16 DAY)),
    (9204, 9003, 'Ativo D — criado há 10 dias sem evento', 9204, 9004, NULL, NULL, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004,
     DATE_SUB(NOW(), INTERVAL 10 DAY)),

    -- Fechamentos próximos: E (+1) e G (+7); F (+8) não conta
    (9205, 9003, 'Fechamento E — amanhã', 9205, 9004, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004, NOW()),
    (9206, 9003, 'Fechamento F — daqui a 8 dias', 9206, 9004, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 8 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004, NOW()),
    (9207, 9003, 'Fechamento G — daqui a 7 dias', 9207, 9004, NULL, NULL, 'negociacao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 9004, NOW()),

    -- Ganho: não entra em fechamentos próximos
    (9208, 9003, 'Ganho H — previsão em 2 dias', 9208, 9004, NULL, 1000.00, 'fechamento', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'ganho', 'À vista', NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, NULL, 9004, NOW()),

    -- Motivos de perda: Preço = 5
    (9209, 9003, 'Perdido Preço 01', 9209, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9210, 9003, 'Perdido Preço 02', 9210, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9211, 9003, 'Perdido Preço 03', 9211, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9212, 9003, 'Perdido Preço 04', 9212, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),
    (9213, 9003, 'Perdido Preço 05', 9213, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),

    -- Motivos de perda: Prazo = 3
    (9214, 9003, 'Perdido Prazo 01', 9214, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, 'Prazo', 9004, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9215, 9003, 'Perdido Prazo 02', 9215, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(CURDATE(), '10:00:00'), 9004, 'Prazo', 9004, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9216, 9003, 'Perdido Prazo 03', 9216, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Prazo', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),

    -- Motivos de perda: Concorrente = 2
    (9217, 9003, 'Perdido Concorrente 01', 9217, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Concorrente', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),
    (9218, 9003, 'Perdido Concorrente 02', 9218, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Concorrente', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),

    -- Motivo fora do top 3
    (9219, 9003, 'Perdido Cliente sumiu 01', 9219, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 40 DAY), 'perdido', NULL, NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '10:00:00'), 9004, 'Cliente sumiu', 9004, DATE_SUB(NOW(), INTERVAL 50 DAY)),

    -- Perda antiga: 91 dias, não entra nos últimos 90 dias
    (9220, 9003, 'Perdido Preço antigo — 91 dias', 9220, 9004, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 91 DAY), 'perdido', NULL, NULL,
     DATE_SUB(NOW(), INTERVAL 91 DAY), 9004, 'Preço', 9004, DATE_SUB(NOW(), INTERVAL 110 DAY));

-- Histórico dos negócios A e B para validar a regra dos 15 dias
INSERT INTO negocio_historico
    (conta_id, negocio_id, usuario_id, tipo, descricao, dados_json, criado_em)
VALUES
    (9003, 9201, 9004, 'criacao', 'Negócio criado.', NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (9003, 9201, 9004, 'etapa', 'Etapa alterada.', NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (9003, 9202, 9004, 'criacao', 'Negócio criado.', NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (9003, 9202, 9004, 'interacao', 'Contato realizado.', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ==========================================================
-- CONTA 9004 — CT-20-05A (Painel vazio)
-- Sem negócios, tarefas ou execuções.
-- Esperado: contagens 0, valores "—", estados vazios.
-- ==========================================================

-- ==========================================================
-- CONTA 9005 — CT-20-05B (Limite do mês)
-- Ganho no primeiro dia do mês corrente: conta.
-- Aberto com previsão no último dia do mês corrente: entra na previsão.
-- Ganho no último dia do mês anterior: não conta.
-- Ganho no primeiro dia do mês seguinte: não conta.
-- Aberto com previsão no mês anterior: não conta.
-- Perdido há 100 dias: não conta nos 90 dias.
-- ==========================================================
INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, observacoes, criado_por, criado_em)
VALUES
    (9301, 9005, 'Cliente Limite 01', 'lim01@cliente.test', '11984440001', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW()),
    (9302, 9005, 'Cliente Limite 02', 'lim02@cliente.test', '11984440002', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW()),
    (9303, 9005, 'Cliente Limite 03', 'lim03@cliente.test', '11984440003', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW()),
    (9304, 9005, 'Cliente Limite 04', 'lim04@cliente.test', '11984440004', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW()),
    (9305, 9005, 'Cliente Limite 05', 'lim05@cliente.test', '11984440005', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW()),
    (9306, 9005, 'Cliente Limite 06', 'lim06@cliente.test', '11984440006', NULL, 'Guarulhos', 'SP', NULL, 9006, NOW());

INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, condicao_pagamento, concorrente, data_fechamento,
     fechado_por, motivo_perda, criado_por, criado_em)
VALUES
    (9301, 9005, 'Ganho último dia do mês anterior 23:59:59', 9301, 9006, NULL, 9000.00, 'fechamento', 'indicacao',
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '23:59:59'), 'ganho', 'À vista', NULL,
     TIMESTAMP(LAST_DAY(CURDATE() - INTERVAL 1 MONTH), '23:59:59'), 9006, NULL, 9006,
     DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9302, 9005, 'Ganho primeiro dia do mês seguinte 00:00:00', 9302, 9006, NULL, 8000.00, 'fechamento', 'indicacao',
     DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01'), 'ganho', 'À vista', NULL,
     TIMESTAMP(DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01'), '00:00:00'), 9006, NULL, 9006,
     TIMESTAMP(DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01'), '00:00:00')),
    (9303, 9005, 'Ganho primeiro dia do mês corrente 00:00:00', 9303, 9006, NULL, 1000.00, 'fechamento', 'indicacao',
     DATE_FORMAT(CURDATE(), '%Y-%m-01'), 'ganho', 'À vista', NULL,
     TIMESTAMP(DATE_FORMAT(CURDATE(), '%Y-%m-01'), '00:00:00'), 9006, NULL, 9006,
     TIMESTAMP(DATE_FORMAT(CURDATE(), '%Y-%m-01'), '00:00:00')),
    (9304, 9005, 'Aberto com previsão no último dia do mês', 9304, 9006, NULL, 1000.00, 'negociacao', 'indicacao',
     LAST_DAY(CURDATE()), 'aberto', NULL, NULL, NULL, NULL, NULL, 9006,
     TIMESTAMP(DATE_FORMAT(CURDATE(), '%Y-%m-01'), '00:00:00')),
    (9305, 9005, 'Aberto com previsão no mês anterior', 9305, 9006, NULL, 5000.00, 'negociacao', 'indicacao',
     LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 'aberto', NULL, NULL, NULL, NULL, NULL, 9006,
     DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (9306, 9005, 'Perdido há 100 dias', 9306, 9006, NULL, 1000.00, 'negociacao', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 100 DAY), 'perdido', NULL, NULL,
     DATE_SUB(NOW(), INTERVAL 100 DAY), 9006, 'Preço', 9006, DATE_SUB(NOW(), INTERVAL 120 DAY));

-- Evento recente para o negócio 9305 não aparecer como "parado"
INSERT INTO negocio_historico
    (conta_id, negocio_id, usuario_id, tipo, descricao, dados_json, criado_em)
VALUES
    (9005, 9305, 9006, 'interacao', 'Contato recente para manter o negócio ativo.', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ==========================================================
-- CONTA 9006 — Conta bloqueada
-- Usuário: painel.bloqueado.admin@bluebox.test
-- Senha: BlueBox@2026!
-- Esperado: login e redirecionamento para /trial-expirado.
-- ==========================================================
