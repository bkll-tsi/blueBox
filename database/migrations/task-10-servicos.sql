-- TASK-10 — catálogo de serviços (idempotente).
-- O schema base ainda não inclui servicos; esta migração libera o CRUD e o
-- isolamento por conta. Negócios e execuções pertencem às tasks 11/18/19 e
-- apenas referenciam o serviço (a exclusão do catálogo é lógica).
-- Não apaga dados. Pode ser executado mais de uma vez.

CREATE TABLE IF NOT EXISTS servicos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    descricao TEXT NULL,
    valor_referencia DECIMAL(12,2) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_servicos_conta (conta_id, ativo, nome),
    KEY idx_servicos_conta_excluido (conta_id, excluido_em),
    CONSTRAINT fk_servicos_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_servicos_valor CHECK (valor_referencia IS NULL OR valor_referencia >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
