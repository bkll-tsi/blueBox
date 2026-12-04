-- ==========================================================
-- TASK-27 — simplifica ramo_atividade para três opções
-- Comércio, Indústria, Prestação de Serviços.
-- ==========================================================

ALTER TABLE contas
    MODIFY ramo_atividade ENUM(
        'servicos', 'industria',
        'Alimentação', 'Automotivo', 'Beleza', 'Construção Civil',
        'Educação', 'Pet', 'Serviços', 'Tecnologia', 'Varejo', 'Outro',
        'Comércio', 'Indústria', 'Prestação de Serviços'
    ) NOT NULL DEFAULT 'Prestação de Serviços';

UPDATE contas
SET ramo_atividade = CASE
    WHEN segmento LIKE '%Metalurgia%' OR segmento LIKE '%Indústria%' THEN 'Indústria'
    WHEN segmento LIKE '%Comércio%' OR segmento LIKE '%Varejo%' OR segmento LIKE '%Loja%' THEN 'Comércio'
    WHEN ramo_atividade IN ('Varejo', 'Alimentação', 'Pet') THEN 'Comércio'
    WHEN ramo_atividade IN ('Construção Civil') THEN 'Indústria'
    WHEN ramo_atividade IN ('Comércio', 'Indústria', 'Prestação de Serviços') THEN ramo_atividade
    ELSE 'Prestação de Serviços'
END;

ALTER TABLE contas
    MODIFY ramo_atividade ENUM(
        'Comércio',
        'Indústria',
        'Prestação de Serviços'
    ) NOT NULL DEFAULT 'Prestação de Serviços';

ALTER TABLE porte_historico
    MODIFY ramo_anterior ENUM(
        'servicos', 'industria',
        'Alimentação', 'Automotivo', 'Beleza', 'Construção Civil',
        'Educação', 'Pet', 'Serviços', 'Tecnologia', 'Varejo', 'Outro',
        'Comércio', 'Indústria', 'Prestação de Serviços'
    ) NOT NULL,
    MODIFY ramo_novo ENUM(
        'servicos', 'industria',
        'Alimentação', 'Automotivo', 'Beleza', 'Construção Civil',
        'Educação', 'Pet', 'Serviços', 'Tecnologia', 'Varejo', 'Outro',
        'Comércio', 'Indústria', 'Prestação de Serviços'
    ) NOT NULL;

UPDATE porte_historico
SET ramo_anterior = CASE
    WHEN ramo_anterior IN ('industria', 'Indústria', 'Construção Civil') THEN 'Indústria'
    WHEN ramo_anterior IN ('Varejo', 'Alimentação', 'Pet', 'Comércio') THEN 'Comércio'
    WHEN ramo_anterior IN ('Serviços', 'Tecnologia', 'Educação', 'Beleza', 'Automotivo', 'Outro', '') THEN 'Prestação de Serviços'
    ELSE 'Prestação de Serviços'
END;

UPDATE porte_historico
SET ramo_novo = CASE
    WHEN ramo_novo IN ('industria', 'Indústria', 'Construção Civil') THEN 'Indústria'
    WHEN ramo_novo IN ('Varejo', 'Alimentação', 'Pet', 'Comércio') THEN 'Comércio'
    WHEN ramo_novo IN ('Serviços', 'Tecnologia', 'Educação', 'Beleza', 'Automotivo', 'Outro', '') THEN 'Prestação de Serviços'
    ELSE 'Prestação de Serviços'
END;

ALTER TABLE porte_historico
    MODIFY ramo_anterior ENUM(
        'Comércio',
        'Indústria',
        'Prestação de Serviços'
    ) NOT NULL,
    MODIFY ramo_novo ENUM(
        'Comércio',
        'Indústria',
        'Prestação de Serviços'
    ) NOT NULL;
