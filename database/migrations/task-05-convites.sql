-- TASK-05 — tabela de convites (idempotente).
-- O schema base ainda só cobre o cadastro; convites é contrato compartilhado com TASK-06.
-- Não apaga dados. Pode ser executado mais de uma vez.

CREATE TABLE IF NOT EXISTS convites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(180) NOT NULL,
    nome VARCHAR(160) NULL,
    token_hash CHAR(64) NOT NULL,
    status ENUM('pendente','aceito','cancelado','expirado') NOT NULL DEFAULT 'pendente',
    expira_em DATETIME NOT NULL,
    vaga_reservada TINYINT(1) NOT NULL DEFAULT 1,
    criado_por BIGINT UNSIGNED NULL,
    aceito_em DATETIME NULL,
    cancelado_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_convites_token (token_hash),
    KEY idx_convites_pendentes (conta_id, status, expira_em),
    KEY idx_convites_email (conta_id, email, status),
    CONSTRAINT fk_convites_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_convites_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
