-- TASK-18 — ganho, perda e geração de execução (aplicar após TASK-11).
-- Acrescenta os campos de fechamento, reforça as invariantes no banco e cria
-- a tabela de execuções com unicidade por negócio. Não apaga dados.

ALTER TABLE negocios
    ADD COLUMN data_fechamento DATETIME NULL AFTER concorrente,
    ADD COLUMN fechado_por BIGINT UNSIGNED NULL AFTER data_fechamento,
    ADD COLUMN motivo_perda VARCHAR(255) NULL AFTER fechado_por,
    ADD KEY idx_negocios_fechado_por (conta_id, fechado_por),
    -- RESTRICT (e não SET NULL/CASCADE): o MariaDB não permite CHECK em coluna
    -- que recebe ação referencial (erro 1901). Usuários são excluídos por soft
    -- delete (usuarios.excluido_em), então RESTRICT preserva o histórico.
    ADD CONSTRAINT fk_negocios_fechado_por FOREIGN KEY (fechado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT chk_negocios_ganho CHECK (
        status <> 'ganho'
        OR (
            etapa = 'fechamento'
            AND valor IS NOT NULL
            AND data_fechamento IS NOT NULL
            AND fechado_por IS NOT NULL
        )
    ),
    ADD CONSTRAINT chk_negocios_perda CHECK (
        status <> 'perdido'
        OR (
            motivo_perda IS NOT NULL
            AND CHAR_LENGTH(motivo_perda) BETWEEN 3 AND 255
            AND data_fechamento IS NOT NULL
            AND fechado_por IS NOT NULL
        )
    );

CREATE TABLE IF NOT EXISTS execucoes_servico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    servico_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    responsavel_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'planejado',
    prazo DATE NULL,
    iniciado_em DATETIME NULL,
    concluido_em DATETIME NULL,
    observacoes TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_execucoes_negocio (negocio_id),
    KEY idx_execucoes_conta_status (conta_id, status, prazo),
    KEY idx_execucoes_responsavel (conta_id, responsavel_id),
    KEY idx_execucoes_cliente (conta_id, cliente_id),
    CONSTRAINT fk_execucoes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucoes_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_execucoes_servico FOREIGN KEY (servico_id)
        REFERENCES servicos (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucoes_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucoes_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_execucoes_status CHECK (status IN (
        'planejado', 'em_execucao', 'pausado', 'concluido', 'cancelado'
    ))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
