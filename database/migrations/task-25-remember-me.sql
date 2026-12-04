-- ----------------------------------------------------------
-- LEMBRAR DE MIM
-- Tokens persistentes de login. O cookie guarda seletor + validador;
-- somente o hash SHA-256 do validador é armazenado no banco.
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS remember_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    selector CHAR(24) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    session_version INT UNSIGNED NOT NULL,
    expira_em DATETIME NOT NULL,
    ultimo_uso_em DATETIME NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_remember_selector (selector),
    KEY idx_remember_usuario (usuario_id, expira_em),
    KEY idx_remember_expira (expira_em),
    CONSTRAINT fk_remember_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
