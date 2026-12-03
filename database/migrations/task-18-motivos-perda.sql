-- TASK-18 — motivos de perda personalizados (aplicar após task-18-ganho-perda-execucao).
-- Os cinco motivos padrão do sistema permanecem no código e não entram nesta
-- tabela; somente os motivos criados pelo usuário podem ser excluídos.

CREATE TABLE IF NOT EXISTS motivos_perda (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(40) NOT NULL,
    criado_por BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_motivos_perda_conta_nome (conta_id, nome),
    KEY idx_motivos_perda_conta (conta_id, criado_em),
    CONSTRAINT fk_motivos_perda_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_motivos_perda_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
