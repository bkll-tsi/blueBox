-- TASK-21 — índices de relatórios (idempotente).
-- A consulta de faturamento/ganhos usa data_fechamento e a de ranking combina
-- responsavel_id com status. Os demais índices necessários já existem nas
-- migrations da TASK-11 (previsão e histórico). Não apaga dados.

DROP PROCEDURE IF EXISTS bb_task21_add_index;

DELIMITER $$
CREATE PROCEDURE bb_task21_add_index(
    IN p_tabela VARCHAR(64),
    IN p_indice VARCHAR(64),
    IN p_colunas VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = p_tabela
          AND index_name = p_indice
    ) THEN
        SET @bb_ddl = CONCAT(
            'ALTER TABLE `', p_tabela, '` ADD INDEX `', p_indice, '` (', p_colunas, ')'
        );
        PREPARE bb_stmt FROM @bb_ddl;
        EXECUTE bb_stmt;
        DEALLOCATE PREPARE bb_stmt;
    END IF;
END$$
DELIMITER ;

CALL bb_task21_add_index(
    'negocios',
    'idx_negocios_relatorio_fechamento',
    'conta_id, status, data_fechamento'
);

CALL bb_task21_add_index(
    'negocios',
    'idx_negocios_relatorio_responsavel',
    'conta_id, responsavel_id, status'
);

DROP PROCEDURE IF EXISTS bb_task21_add_index;
