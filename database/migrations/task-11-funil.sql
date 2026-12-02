-- TASK-11 — funil de vendas e negócio (idempotente).
-- O schema base ainda não inclui negocios/negocio_historico; esta migração
-- libera o quadro, o CRUD e a movimentação transacional com histórico.
-- Depende de clientes (TASK-09) e servicos (TASK-10). Não apaga dados.

CREATE TABLE IF NOT EXISTS negocios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(160) NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    responsavel_id BIGINT UNSIGNED NOT NULL,
    servico_id BIGINT UNSIGNED NULL,
    valor DECIMAL(12,2) NULL,
    etapa VARCHAR(24) NOT NULL DEFAULT 'prospeccao',
    origem VARCHAR(20) NOT NULL,
    previsao_fechamento DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'aberto',
    condicao_pagamento VARCHAR(160) NULL,
    concorrente VARCHAR(160) NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_negocios_funil (conta_id, status, etapa, previsao_fechamento),
    KEY idx_negocios_previsao (conta_id, status, previsao_fechamento),
    KEY idx_negocios_responsavel (conta_id, responsavel_id),
    KEY idx_negocios_cliente (conta_id, cliente_id),
    KEY idx_negocios_excluido (conta_id, excluido_em),
    CONSTRAINT fk_negocios_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_servico FOREIGN KEY (servico_id)
        REFERENCES servicos (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_negocios_etapa CHECK (etapa IN (
        'prospeccao', 'qualificacao', 'envio_proposta',
        'reuniao_agendada', 'negociacao', 'fechamento'
    )),
    CONSTRAINT chk_negocios_origem CHECK (origem IN (
        'indicacao', 'instagram', 'whatsapp', 'site', 'outro'
    )),
    CONSTRAINT chk_negocios_status CHECK (status IN ('aberto', 'ganho', 'perdido')),
    CONSTRAINT chk_negocios_valor CHECK (valor IS NULL OR valor >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS negocio_historico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    negocio_id BIGINT UNSIGNED NOT NULL,
    conta_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    tipo VARCHAR(20) NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    dados_json JSON NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historico_negocio (negocio_id, tipo, criado_em),
    KEY idx_historico_conta (conta_id, criado_em),
    CONSTRAINT fk_historico_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_historico_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_historico_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
