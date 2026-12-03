-- TASK-12 — comentários do negócio na aba Histórico (idempotente).
-- Comentários publicados podem ser editados/excluídos pelo próprio autor.
-- O histórico do sistema continua em `negocio_historico` e é imutável.
-- Depende de contas, negocios e usuarios (TASK-11). Não apaga dados.

CREATE TABLE IF NOT EXISTS negocio_comentarios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    conteudo TEXT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_comentarios_negocio (negocio_id, criado_em),
    KEY idx_comentarios_conta_negocio (conta_id, negocio_id, criado_em),
    KEY idx_comentarios_usuario (usuario_id),
    CONSTRAINT fk_comentarios_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_comentarios_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
