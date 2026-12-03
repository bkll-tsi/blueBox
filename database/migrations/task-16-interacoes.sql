-- TASK-16 — histórico manual de interações de WhatsApp (idempotente).
-- Somente leitura/criação no MVP: não há chat, envio de mensagem nem integração.
-- Depende de contas, negocios e usuarios (TASK-11). Não apaga dados.

CREATE TABLE IF NOT EXISTS interacoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    canal ENUM('whatsapp') NOT NULL DEFAULT 'whatsapp',
    resumo TEXT NOT NULL,
    data_interacao DATETIME NOT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_interacoes_negocio (negocio_id, data_interacao),
    KEY idx_interacoes_conta_negocio (conta_id, negocio_id, data_interacao),
    CONSTRAINT fk_interacoes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_interacoes_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_interacoes_autor FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
