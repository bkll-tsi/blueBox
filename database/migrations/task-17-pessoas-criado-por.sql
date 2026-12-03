-- TASK-17 — pessoas do negócio e autoria do cadastro (idempotente).
-- A tabela `negocio_pessoas` pertence a esta tarefa. Instalações anteriores
-- recebem apenas a coluna `criado_por` e a chave estrangeira, sem perder dados.
-- Depende de contas, negocios e usuarios (TASK-11). Não apaga dados.

CREATE TABLE IF NOT EXISTS negocio_pessoas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(180) NULL,
    telefone VARCHAR(20) NULL,
    cargo VARCHAR(80) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    criado_por BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pessoas_negocio (negocio_id),
    KEY idx_pessoas_conta_negocio (conta_id, negocio_id, principal),
    CONSTRAINT fk_pessoas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pessoas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pessoas_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_pessoas_principal CHECK (principal IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE negocio_pessoas
    ADD COLUMN IF NOT EXISTS criado_por BIGINT UNSIGNED NULL AFTER principal;

-- A cláusula ADD CONSTRAINT não é idempotente no MariaDB/MySQL; só cria a FK
-- quando ela ainda não existir.
SET @fk_pessoas_criador := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'negocio_pessoas'
      AND CONSTRAINT_NAME = 'fk_pessoas_criador'
);

SET @sql_fk_pessoas_criador := IF(
    @fk_pessoas_criador = 0,
    'ALTER TABLE negocio_pessoas ADD CONSTRAINT fk_pessoas_criador FOREIGN KEY (criado_por) REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1'
);

PREPARE stmt_fk_pessoas_criador FROM @sql_fk_pessoas_criador;
EXECUTE stmt_fk_pessoas_criador;
DEALLOCATE PREPARE stmt_fk_pessoas_criador;
