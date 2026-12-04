-- ==========================================================
-- BLUE BOX CRM — SCHEMA BASE (MySQL/MariaDB, XAMPP)
-- Contém as tabelas necessárias ao cadastro (TASK-02).
-- ==========================================================
CREATE DATABASE IF NOT EXISTS bluebox
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bluebox;

SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS recuperacao_senha;
DROP TABLE IF EXISTS confirmacao_email;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS contas;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------
-- CONTAS
-- ----------------------------------------------------------
CREATE TABLE contas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome_empresa VARCHAR(160) NOT NULL,
    cnpj CHAR(14) NOT NULL,
    segmento VARCHAR(80) NOT NULL,
    porte ENUM('MEI','ME','EPP') NOT NULL,
    ramo_atividade ENUM('Comércio','Indústria','Prestação de Serviços') NOT NULL DEFAULT 'Prestação de Serviços',
    cidade VARCHAR(120) NOT NULL,
    uf CHAR(2) NOT NULL,
    status_conta ENUM('trial','ativo','bloqueado','excluido') NOT NULL DEFAULT 'trial',
    plano_codigo VARCHAR(40) NULL,
    -- O trial só começa na confirmação do e-mail; por isso os campos são nulos no cadastro.
    trial_inicio DATETIME NULL,
    trial_fim DATETIME NULL,
    ativo_desde DATETIME NULL,
    exclusao_solicitada_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contas_cnpj (cnpj),
    KEY idx_contas_status (status_conta, trial_fim),
    KEY idx_contas_exclusao (status_conta, exclusao_solicitada_em),
    CONSTRAINT chk_contas_uf CHECK (CHAR_LENGTH(uf) = 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- USUARIOS
-- ----------------------------------------------------------
CREATE TABLE usuarios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(80) NOT NULL,
    sobrenome VARCHAR(80) NOT NULL,
    email VARCHAR(180) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    papel ENUM('administrador','colaborador') NOT NULL DEFAULT 'colaborador',
    status ENUM('pendente','ativo','inativo') NOT NULL DEFAULT 'pendente',
    pode_editar_negocio TINYINT(1) NOT NULL DEFAULT 0,
    pode_excluir_negocio TINYINT(1) NOT NULL DEFAULT 0,
    pode_fechar_negocio TINYINT(1) NOT NULL DEFAULT 0,
    email_confirmado_em DATETIME NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    ultimo_acesso_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_conta (conta_id, papel, status),
    CONSTRAINT fk_usuarios_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- LEMBRAR DE MIM
-- ----------------------------------------------------------
CREATE TABLE remember_tokens (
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

-- ----------------------------------------------------------
-- CONFIRMACAO DE E-MAIL
-- ----------------------------------------------------------
CREATE TABLE confirmacao_email (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    codigo_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    usado_em DATETIME NULL,
    ip VARCHAR(45) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_confirmacao_usuario (usuario_id, usado_em, expira_em),
    CONSTRAINT fk_confirmacao_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- RECUPERACAO DE SENHA
-- ----------------------------------------------------------
CREATE TABLE recuperacao_senha (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    codigo_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    usado_em DATETIME NULL,
    ip VARCHAR(45) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_recuperacao_usuario (usuario_id, usado_em, expira_em),
    CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- RATE LIMITS
-- ----------------------------------------------------------
CREATE TABLE rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    chave VARCHAR(160) NOT NULL,
    janela_inicio DATETIME NOT NULL,
    contador INT UNSIGNED NOT NULL DEFAULT 1,
    bloqueado_ate DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rate_chave_janela (chave, janela_inicio),
    KEY idx_rate_limpeza (janela_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
