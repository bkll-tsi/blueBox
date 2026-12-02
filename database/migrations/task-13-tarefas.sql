-- TASK-13 — tarefas e prazos do negócio (idempotente).
-- A tabela `tarefas` é a fonte principal da Agenda (TASK-22) e do bloco de
-- atividades do painel (TASK-20). Depende de negocios (TASK-11).

CREATE TABLE IF NOT EXISTS tarefas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(160) NOT NULL,
    descricao TEXT NULL,
    prazo DATETIME NULL,
    status ENUM('pendente','concluida','cancelada') NOT NULL DEFAULT 'pendente',
    responsavel_id BIGINT UNSIGNED NOT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    concluido_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tarefas_agenda (conta_id, responsavel_id, status, prazo),
    KEY idx_tarefas_negocio (negocio_id, status, prazo),
    CONSTRAINT fk_tarefas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
