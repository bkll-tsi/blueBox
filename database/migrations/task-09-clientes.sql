-- TASK-09 — clientes (idempotente).
-- O schema base ainda não inclui clientes; esta migração libera o CRUD e o
-- isolamento por conta. A tabela negocios pertence à TASK-11 e é consumida
-- apenas para contagem/bloqueio de exclusão.
-- Não apaga dados. Pode ser executado mais de uma vez.

CREATE TABLE IF NOT EXISTS clientes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(160) NOT NULL,
    email VARCHAR(180) NULL,
    telefone VARCHAR(20) NULL,
    documento VARCHAR(14) NULL,
    cidade VARCHAR(120) NULL,
    uf CHAR(2) NULL,
    observacoes TEXT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_documento (conta_id, documento),
    KEY idx_clientes_conta_nome (conta_id, nome),
    KEY idx_clientes_conta_email (conta_id, email),
    KEY idx_clientes_conta_cidade (conta_id, cidade),
    CONSTRAINT fk_clientes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_clientes_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_clientes_uf CHECK (uf IS NULL OR CHAR_LENGTH(uf) = 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
