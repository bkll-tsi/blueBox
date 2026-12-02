-- TASK-14 — documentos do negócio e índice de listagem (idempotente).
-- A tabela `documentos` guarda somente metadados; o arquivo fica em
-- storage/uploads/{conta_id}/{negocio_id}/{nome_armazenado}.
-- Depende de negocios (TASK-11) e usuarios/contas (base). Não apaga dados.
-- Pode ser executado mais de uma vez.

CREATE TABLE IF NOT EXISTS documentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    nome_exibicao VARCHAR(255) NULL,
    nome_armazenado VARCHAR(64) NOT NULL,
    caminho VARCHAR(255) NOT NULL,
    mime VARCHAR(120) NOT NULL,
    extensao VARCHAR(8) NOT NULL,
    tipo_documento VARCHAR(20) NOT NULL DEFAULT 'outro',
    tipo_documento_nome VARCHAR(80) NULL,
    link VARCHAR(2048) NULL,
    tamanho INT UNSIGNED NOT NULL,
    enviado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documentos_arquivo (conta_id, nome_armazenado),
    KEY idx_documentos_negocio (negocio_id, excluido_em),
    KEY idx_documentos_conta_negocio (conta_id, negocio_id, excluido_em),
    CONSTRAINT fk_documentos_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_documentos_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_documentos_usuario FOREIGN KEY (enviado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Instalações antigas podem já ter a tabela sem as colunas de exibição/link.
SET @col_nome_exibicao := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'documentos'
      AND column_name = 'nome_exibicao'
);

SET @sql_nome_exibicao := IF(
    @col_nome_exibicao = 0,
    'ALTER TABLE documentos ADD COLUMN nome_exibicao VARCHAR(255) NULL AFTER nome_original',
    'SELECT 1'
);

PREPARE stmt_nome_exibicao FROM @sql_nome_exibicao;
EXECUTE stmt_nome_exibicao;
DEALLOCATE PREPARE stmt_nome_exibicao;

SET @col_tipo_documento := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'documentos'
      AND column_name = 'tipo_documento'
);

SET @sql_tipo_documento := IF(
    @col_tipo_documento = 0,
    'ALTER TABLE documentos ADD COLUMN tipo_documento VARCHAR(20) NOT NULL DEFAULT ''outro'' AFTER extensao',
    'SELECT 1'
);

PREPARE stmt_tipo_documento FROM @sql_tipo_documento;
EXECUTE stmt_tipo_documento;
DEALLOCATE PREPARE stmt_tipo_documento;

SET @col_tipo_documento_nome := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'documentos'
      AND column_name = 'tipo_documento_nome'
);

SET @sql_tipo_documento_nome := IF(
    @col_tipo_documento_nome = 0,
    'ALTER TABLE documentos ADD COLUMN tipo_documento_nome VARCHAR(80) NULL AFTER tipo_documento',
    'SELECT 1'
);

PREPARE stmt_tipo_documento_nome FROM @sql_tipo_documento_nome;
EXECUTE stmt_tipo_documento_nome;
DEALLOCATE PREPARE stmt_tipo_documento_nome;

SET @col_link := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'documentos'
      AND column_name = 'link'
);

SET @sql_link := IF(
    @col_link = 0,
    'ALTER TABLE documentos ADD COLUMN link VARCHAR(2048) NULL AFTER tipo_documento_nome',
    'SELECT 1'
);

PREPARE stmt_link FROM @sql_link;
EXECUTE stmt_link;
DEALLOCATE PREPARE stmt_link;

-- Instalações antigas podem já ter a tabela sem o índice composto da listagem.
SET @idx_documentos_conta_negocio := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'documentos'
      AND index_name = 'idx_documentos_conta_negocio'
);

SET @sql_idx_documentos := IF(
    @idx_documentos_conta_negocio = 0,
    'ALTER TABLE documentos ADD KEY idx_documentos_conta_negocio (conta_id, negocio_id, excluido_em)',
    'SELECT 1'
);

PREPARE stmt_idx_documentos FROM @sql_idx_documentos;
EXECUTE stmt_idx_documentos;
DEALLOCATE PREPARE stmt_idx_documentos;
