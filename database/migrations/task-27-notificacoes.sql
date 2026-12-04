-- TASK-27 — notificações internas (idempotente).
-- Notifica menções feitas em comentários do negócio sem duplicar o mesmo
-- comentário para o mesmo usuário. Depende de contas, usuarios, negocios e
-- negocio_comentarios. Não apaga dados.

CREATE TABLE IF NOT EXISTS notificacoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    comentario_id BIGINT UNSIGNED NULL,
    tipo VARCHAR(40) NOT NULL DEFAULT 'mencao',
    titulo VARCHAR(160) NOT NULL,
    mensagem VARCHAR(500) NOT NULL,
    url VARCHAR(500) NOT NULL,
    lida_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notificacoes_usuario_comentario (usuario_id, comentario_id),
    KEY idx_notificacoes_usuario (conta_id, usuario_id, lida_em, criado_em),
    KEY idx_notificacoes_negocio (negocio_id),
    CONSTRAINT fk_notificacoes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notificacoes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notificacoes_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notificacoes_comentario FOREIGN KEY (comentario_id)
        REFERENCES negocio_comentarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
