-- TASK-07 — histórico de alteração de porte (idempotente).
-- A conta e o histórico são gravados na mesma transação pelo AccountService.
-- Não apaga dados. Pode ser executado mais de uma vez.

CREATE TABLE IF NOT EXISTS porte_historico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    porte_anterior ENUM('MEI','ME','EPP') NOT NULL,
    porte_novo ENUM('MEI','ME','EPP') NOT NULL,
    ramo_anterior ENUM('servicos','industria') NOT NULL,
    ramo_novo ENUM('servicos','industria') NOT NULL,
    usuarios_ativos INT UNSIGNED NOT NULL DEFAULT 0,
    convites_pendentes INT UNSIGNED NOT NULL DEFAULT 0,
    dados_revalidados_em DATETIME NOT NULL,
    alterado_por BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_porte_historico_conta (conta_id, dados_revalidados_em),
    CONSTRAINT fk_porte_historico_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_porte_historico_autor FOREIGN KEY (alterado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
