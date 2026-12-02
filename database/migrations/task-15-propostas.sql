-- TASK-15 - propostas comerciais do negocio (idempotente).
-- Cada linha e uma versao enviada ao cliente; nao ha edicao no MVP.
-- Depende de contas, negocios e usuarios (TASK-11). Nao apaga dados.
-- Inclui itens do orcamento, controle interno e fluxo de aprovacao.

CREATE TABLE IF NOT EXISTS propostas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    descricao TEXT NOT NULL,
    condicao_pagamento VARCHAR(160) NULL,
    valor DECIMAL(12,2) NULL,
    itens_json TEXT NULL,
    desconto_percentual DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    custo_estimado DECIMAL(12,2) NULL,
    aprovacao_status ENUM('pendente','aprovada','recusada') NULL,
    aprovacao_solicitada_por BIGINT UNSIGNED NULL,
    aprovacao_solicitada_em DATETIME NULL,
    aprovacao_decidida_por BIGINT UNSIGNED NULL,
    aprovacao_decidida_em DATETIME NULL,
    aprovacao_motivo VARCHAR(500) NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_propostas_negocio (negocio_id, criado_em),
    KEY idx_propostas_conta_negocio (conta_id, negocio_id, excluido_em),
    KEY idx_propostas_aprovacao (conta_id, aprovacao_status, aprovacao_solicitada_em),
    CONSTRAINT fk_propostas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_propostas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_propostas_usuario FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Colunas adicionadas em instalacoes que ja tinham a tabela.

SET @col_itens_json := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'itens_json'
);
SET @sql_itens_json := IF(@col_itens_json = 0,
    'ALTER TABLE propostas ADD COLUMN itens_json TEXT NULL AFTER valor', 'SELECT 1');
PREPARE stmt_itens_json FROM @sql_itens_json;
EXECUTE stmt_itens_json;
DEALLOCATE PREPARE stmt_itens_json;

SET @col_desconto_percentual := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'desconto_percentual'
);
SET @sql_desconto_percentual := IF(@col_desconto_percentual = 0,
    'ALTER TABLE propostas ADD COLUMN desconto_percentual DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER itens_json', 'SELECT 1');
PREPARE stmt_desconto_percentual FROM @sql_desconto_percentual;
EXECUTE stmt_desconto_percentual;
DEALLOCATE PREPARE stmt_desconto_percentual;

SET @col_custo_estimado := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'custo_estimado'
);
SET @sql_custo_estimado := IF(@col_custo_estimado = 0,
    'ALTER TABLE propostas ADD COLUMN custo_estimado DECIMAL(12,2) NULL AFTER desconto_percentual', 'SELECT 1');
PREPARE stmt_custo_estimado FROM @sql_custo_estimado;
EXECUTE stmt_custo_estimado;
DEALLOCATE PREPARE stmt_custo_estimado;

SET @col_aprovacao_status := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_status'
);
SET @sql_aprovacao_status := IF(@col_aprovacao_status = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_status ENUM(''pendente'',''aprovada'',''recusada'') NULL AFTER custo_estimado', 'SELECT 1');
PREPARE stmt_aprovacao_status FROM @sql_aprovacao_status;
EXECUTE stmt_aprovacao_status;
DEALLOCATE PREPARE stmt_aprovacao_status;

SET @col_aprovacao_solicitada_por := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_solicitada_por'
);
SET @sql_aprovacao_solicitada_por := IF(@col_aprovacao_solicitada_por = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_solicitada_por BIGINT UNSIGNED NULL AFTER aprovacao_status', 'SELECT 1');
PREPARE stmt_aprovacao_solicitada_por FROM @sql_aprovacao_solicitada_por;
EXECUTE stmt_aprovacao_solicitada_por;
DEALLOCATE PREPARE stmt_aprovacao_solicitada_por;

SET @col_aprovacao_solicitada_em := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_solicitada_em'
);
SET @sql_aprovacao_solicitada_em := IF(@col_aprovacao_solicitada_em = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_solicitada_em DATETIME NULL AFTER aprovacao_solicitada_por', 'SELECT 1');
PREPARE stmt_aprovacao_solicitada_em FROM @sql_aprovacao_solicitada_em;
EXECUTE stmt_aprovacao_solicitada_em;
DEALLOCATE PREPARE stmt_aprovacao_solicitada_em;

SET @col_aprovacao_decidida_por := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_decidida_por'
);
SET @sql_aprovacao_decidida_por := IF(@col_aprovacao_decidida_por = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_decidida_por BIGINT UNSIGNED NULL AFTER aprovacao_solicitada_em', 'SELECT 1');
PREPARE stmt_aprovacao_decidida_por FROM @sql_aprovacao_decidida_por;
EXECUTE stmt_aprovacao_decidida_por;
DEALLOCATE PREPARE stmt_aprovacao_decidida_por;

SET @col_aprovacao_decidida_em := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_decidida_em'
);
SET @sql_aprovacao_decidida_em := IF(@col_aprovacao_decidida_em = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_decidida_em DATETIME NULL AFTER aprovacao_decidida_por', 'SELECT 1');
PREPARE stmt_aprovacao_decidida_em FROM @sql_aprovacao_decidida_em;
EXECUTE stmt_aprovacao_decidida_em;
DEALLOCATE PREPARE stmt_aprovacao_decidida_em;

SET @col_aprovacao_motivo := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND column_name = 'aprovacao_motivo'
);
SET @sql_aprovacao_motivo := IF(@col_aprovacao_motivo = 0,
    'ALTER TABLE propostas ADD COLUMN aprovacao_motivo VARCHAR(500) NULL AFTER aprovacao_decidida_em', 'SELECT 1');
PREPARE stmt_aprovacao_motivo FROM @sql_aprovacao_motivo;
EXECUTE stmt_aprovacao_motivo;
DEALLOCATE PREPARE stmt_aprovacao_motivo;

SET @idx_propostas_aprovacao := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'propostas' AND index_name = 'idx_propostas_aprovacao'
);
SET @sql_idx_propostas_aprovacao := IF(@idx_propostas_aprovacao = 0,
    'ALTER TABLE propostas ADD KEY idx_propostas_aprovacao (conta_id, aprovacao_status, aprovacao_solicitada_em)', 'SELECT 1');
PREPARE stmt_idx_propostas_aprovacao FROM @sql_idx_propostas_aprovacao;
EXECUTE stmt_idx_propostas_aprovacao;
DEALLOCATE PREPARE stmt_idx_propostas_aprovacao;
