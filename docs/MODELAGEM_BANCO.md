# Blue Box — Modelagem do Banco de Dados

**Produto:** Blue Box · **Equipe:** Bkll · **Versão:** 1.0 · **Data:** 29/11/2026  
**Banco:** MySQL 8 / MariaDB 10.4+ (XAMPP), InnoDB, utf8mb4  
**Fontes:** `README.md` e `database/database.sql`

> O DDL executável está em `database/database.sql`, validado no XAMPP/MariaDB. Este documento descreve o modelo e as regras de integridade.

## 1. Visão geral

O Blue Box é um CRM web para prestadores de serviço formalizados como MEI, ME ou EPP. O banco é **multi-tenant por conta**: cada empresa enxerga apenas seus próprios dados, e todas as entidades de negócio carregam `conta_id`. O modelo tem **21 tabelas**, **50 chaves estrangeiras**, **76 índices** e **21 regras de integridade**.

O modelo cobre: cadastro em três etapas e trial de 14 dias; autenticação com confirmação de e-mail e recuperação de senha; gestão de equipe com limite por porte e convites; clientes e catálogo de serviços; funil de vendas com seis etapas; tarefas, documentos, propostas, interações e pessoas do negócio; execução dos serviços ganhos; e relatórios.

## 2. MER — Modelo Entidade-Relacionamento

O MER mostra as entidades conceituais, seus atributos principais e as cardinalidades. Chaves estrangeiras e atributos técnicos ficam para o DER.

```mermaid
erDiagram
    CONTA {
        bigint id PK
        varchar nome_empresa
        char cnpj UK
        varchar segmento
        enum porte "MEI | ME | EPP"
        enum ramo_atividade "servicos | industria"
        varchar cidade
        char uf
        enum status_conta "trial | ativo | bloqueado | excluido"
        datetime trial_fim
    }

    USUARIO {
        bigint id PK
        varchar nome
        varchar sobrenome
        varchar email UK
        varchar whatsapp
        enum papel "administrador | colaborador"
        enum status "pendente | ativo | inativo"
        boolean pode_editar_negocio
        boolean pode_excluir_negocio
        boolean pode_fechar_negocio
        datetime email_confirmado_em
    }

    CONVITE {
        bigint id PK
        varchar email
        char token_hash UK
        enum status "pendente | aceito | cancelado | expirado"
        datetime expira_em
        boolean vaga_reservada
    }

    CODIGO_EMAIL {
        bigint id PK
        char codigo_hash
        datetime expira_em
        tinyint tentativas
        datetime usado_em
    }

    TOKEN_SENHA {
        bigint id PK
        char codigo_hash
        datetime expira_em
        tinyint tentativas
        datetime usado_em
    }

    CLIENTE {
        bigint id PK
        varchar nome
        varchar email
        varchar telefone
        varchar documento
        varchar cidade
        char uf
        text observacoes
    }

    SERVICO {
        bigint id PK
        varchar nome
        text descricao
        decimal valor_referencia
        boolean ativo
    }

    NEGOCIO {
        bigint id PK
        varchar titulo
        decimal valor "restrito ao administrador"
        enum etapa "prospeccao | qualificacao | envio_proposta | reuniao_agendada | negociacao | fechamento"
        enum origem "indicacao | instagram | whatsapp | site | outro"
        date previsao_fechamento
        enum status "aberto | ganho | perdido"
        varchar motivo_perda
        datetime data_fechamento
    }

    TAREFA {
        bigint id PK
        varchar titulo
        text descricao
        datetime prazo
        enum status "pendente | concluida | cancelada"
        datetime concluido_em
    }

    DOCUMENTO {
        bigint id PK
        varchar nome_original
        varchar nome_armazenado
        varchar mime
        varchar extensao
        int tamanho
    }

    PROPOSTA {
        bigint id PK
        text descricao
        varchar condicao_pagamento
        decimal valor
    }

    INTERACAO {
        bigint id PK
        enum canal "whatsapp"
        text resumo
        datetime data_interacao
    }

    PESSOA {
        bigint id PK
        varchar nome
        varchar email
        varchar telefone
        varchar cargo
        boolean principal
    }

    HISTORICO {
        bigint id PK
        enum tipo "criacao | etapa | edicao | ganho | perda | tarefa | documento | interacao | proposta | pessoa | execucao | sistema"
        varchar descricao
        json dados_json
        datetime criado_em
    }

    EXECUCAO_SERVICO {
        bigint id PK
        enum status "planejado | em_execucao | pausado | concluido | cancelado"
        date prazo
        datetime iniciado_em
        datetime concluido_em
        text observacoes
    }

    PORTE_HISTORICO {
        bigint id PK
        enum porte_anterior "MEI | ME | EPP"
        enum porte_novo "MEI | ME | EPP"
        enum ramo_anterior "servicos | industria"
        enum ramo_novo "servicos | industria"
        smallint usuarios_ativos
        smallint convites_pendentes
        datetime dados_revalidados_em
    }

    CONTA ||--|{ USUARIO : "possui"
    CONTA ||--o{ CONVITE : "emite"
    CONTA ||--o{ CLIENTE : "cadastra"
    CONTA ||--o{ SERVICO : "cataloga"
    CONTA ||--o{ NEGOCIO : "gerencia"
    CONTA ||--o{ PORTE_HISTORICO : "registra"

    USUARIO ||--o{ CODIGO_EMAIL : "confirma"
    USUARIO ||--o{ TOKEN_SENHA : "recupera"
    USUARIO ||--o{ NEGOCIO : "responsavel por"

    CLIENTE ||--o{ NEGOCIO : "origina"
    SERVICO |o--o{ NEGOCIO : "referencia"

    NEGOCIO ||--o{ TAREFA : "possui"
    NEGOCIO ||--o{ DOCUMENTO : "anexa"
    NEGOCIO ||--o{ PROPOSTA : "recebe"
    NEGOCIO ||--o{ INTERACAO : "registra"
    NEGOCIO ||--o{ PESSOA : "envolve"
    NEGOCIO ||--o{ HISTORICO : "audita"
    NEGOCIO ||--o| EXECUCAO_SERVICO : "gera"
```

**Cardinalidades:** `||` exatamente um · `|o` zero ou um · `}o` zero ou muitos · `}|` um ou muitos.  
O administrador é um `USUARIO` com papel `administrador` e não ocupa vaga de colaborador. `CONVITE`, `CODIGO_EMAIL` e `TOKEN_SENHA` são entidades de apoio ao acesso; `NEGOCIO` é o centro do funil.

### 2.1 Entidades conceituais

| Entidade | Tabela | Papel |
|---|---|---|
| CONTA | contas | Empresa/titular da assinatura; raiz do isolamento. |
| USUARIO | usuarios | Administrador (titular) e colaboradores. |
| CONVITE | convites | Convite pendente de colaborador; reserva vaga por 48h. |
| CODIGO_EMAIL | confirmacao_email | Código de 6 dígitos para confirmar o e-mail. |
| TOKEN_SENHA | recuperacao_senha | Código de 6 dígitos para redefinir a senha. |
| CLIENTE | clientes | Cliente do prestador de serviço. |
| SERVICO | servicos | Serviço do catálogo. |
| NEGOCIO | negocios | Oportunidade do funil de vendas. |
| TAREFA | tarefas | Tarefa/prazo vinculado ao negócio. |
| DOCUMENTO | documentos | Arquivo anexado ao negócio. |
| PROPOSTA | propostas | Proposta comercial do negócio. |
| INTERACAO | interacoes | Registro manual de contato por WhatsApp. |
| PESSOA | negocio_pessoas | Contato envolvido no negócio. |
| HISTORICO | negocio_historico | Linha do tempo imutável do negócio. |
| EXECUCAO_SERVICO | execucoes_servico | Execução do serviço de um negócio ganho (1:1). |
| PORTE_HISTORICO | porte_historico | Auditoria de mudança de porte/ramo da conta. |

> O MER acima destaca o núcleo de negócio. As tabelas `negocio_comentarios`, `motivos_perda`, `notificacoes` e `remember_tokens` completam o modelo e estão detalhadas no DER e no dicionário de dados.

## 3. DER — Modelo Relacional

O DER detalha as 21 tabelas com tipos, PK, FK, UK e os principais domínios. As linhas representam as chaves estrangeiras.

```mermaid
erDiagram
    CONTAS {
        bigint id PK "AUTO_INCREMENT"
        varchar(160) nome_empresa "NOT NULL"
        char(14) cnpj UK "NOT NULL, apenas digitos"
        varchar(80) segmento "NOT NULL"
        enum porte "NOT NULL: MEI | ME | EPP"
        enum ramo_atividade "NOT NULL: servicos | industria"
        varchar(120) cidade "NOT NULL"
        char(2) uf "NOT NULL"
        enum status_conta "trial | ativo | bloqueado | excluido"
        varchar(40) plano_codigo "NULL durante o trial"
        datetime trial_inicio "NOT NULL"
        datetime trial_fim "NOT NULL"
        datetime ativo_desde "NULL"
        datetime exclusao_solicitada_em "NULL"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    USUARIOS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(80) nome "NOT NULL"
        varchar(80) sobrenome "NOT NULL"
        varchar(180) email UK "NOT NULL, unico global"
        varchar(20) whatsapp "NOT NULL"
        varchar(255) senha_hash "NOT NULL, Argon2id/bcrypt"
        enum papel "administrador | colaborador"
        enum status "pendente | ativo | inativo"
        tinyint pode_editar_negocio "default 0"
        tinyint pode_excluir_negocio "default 0"
        tinyint pode_fechar_negocio "default 0"
        datetime email_confirmado_em "NULL"
        int session_version "invalida sessoes"
        datetime ultimo_acesso_em "NULL"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    CONVITES {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(180) email "NOT NULL"
        varchar(160) nome "NULL"
        char(64) token_hash UK "NOT NULL, SHA-256"
        enum status "pendente | aceito | cancelado | expirado"
        datetime expira_em "NOT NULL, 48h"
        tinyint vaga_reservada "default 1"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime aceito_em "NULL"
        datetime cancelado_em "NULL"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
    }

    CONFIRMACAO_EMAIL {
        bigint id PK "AUTO_INCREMENT"
        bigint usuario_id FK "FK -> USUARIOS.id"
        char(64) codigo_hash "NOT NULL, SHA-256"
        datetime expira_em "NOT NULL, 30 min"
        tinyint tentativas "default 0"
        datetime usado_em "NULL"
        varchar(45) ip "NULL"
        datetime criado_em "NOT NULL"
    }

    RECUPERACAO_SENHA {
        bigint id PK "AUTO_INCREMENT"
        bigint usuario_id FK "FK -> USUARIOS.id"
        char(64) codigo_hash "NOT NULL, SHA-256"
        datetime expira_em "NOT NULL, 10 min"
        tinyint tentativas "default 0"
        datetime usado_em "NULL"
        varchar(45) ip "NULL"
        datetime criado_em "NOT NULL"
    }

    CLIENTES {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(160) nome "NOT NULL"
        varchar(180) email "NULL"
        varchar(20) telefone "NULL"
        varchar(14) documento "NULL, CPF/CNPJ, UK (conta_id, documento)"
        varchar(120) cidade "NULL"
        char(2) uf "NULL"
        text observacoes "NULL"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    SERVICOS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(120) nome "NOT NULL"
        text descricao "NULL"
        decimal(12,2) valor_referencia "NULL, >= 0"
        tinyint ativo "default 1"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    NEGOCIOS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(160) titulo "NOT NULL"
        bigint cliente_id FK "FK -> CLIENTES.id"
        bigint responsavel_id FK "FK -> USUARIOS.id"
        bigint servico_id FK "FK -> SERVICOS.id, NULL"
        decimal(12,2) valor "NULL, restrito ao administrador"
        enum etapa "prospeccao | qualificacao | envio_proposta | reuniao_agendada | negociacao | fechamento"
        enum origem "indicacao | instagram | whatsapp | site | outro"
        date previsao_fechamento "NOT NULL"
        enum status "aberto | ganho | perdido"
        varchar(255) motivo_perda "NULL, obrigatorio se perdido"
        varchar(160) concorrente "NULL"
        varchar(160) condicao_pagamento "NULL"
        datetime data_fechamento "NULL, obrigatorio se fechado"
        bigint fechado_por FK "FK -> USUARIOS.id, NULL"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    NEGOCIO_HISTORICO {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        bigint usuario_id FK "FK -> USUARIOS.id, NULL"
        enum tipo "criacao | etapa | edicao | ganho | perda | tarefa | documento | interacao | proposta | pessoa | execucao | sistema"
        varchar(500) descricao "NOT NULL"
        json dados_json "NULL"
        datetime criado_em "NOT NULL, imutavel"
    }

    TAREFAS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        varchar(160) titulo "NOT NULL"
        text descricao "NULL"
        datetime prazo "NULL"
        enum status "pendente | concluida | cancelada"
        bigint responsavel_id FK "FK -> USUARIOS.id"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime concluido_em "NULL"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
    }

    DOCUMENTOS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        varchar(255) nome_original "NOT NULL"
        varchar(64) nome_armazenado "NOT NULL, UK (conta_id, nome_armazenado)"
        varchar(255) caminho "NOT NULL"
        varchar(120) mime "NOT NULL"
        varchar(8) extensao "NOT NULL"
        int tamanho "NOT NULL, bytes, max 5 MB"
        bigint enviado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    PROPOSTAS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        text descricao "NOT NULL"
        varchar(160) condicao_pagamento "NULL"
        decimal(12,2) valor "NULL, >= 0"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
        datetime excluido_em "NULL = registro ativo"
    }

    INTERACOES {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        enum canal "whatsapp"
        text resumo "NOT NULL"
        datetime data_interacao "NOT NULL"
        bigint criado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
    }

    NEGOCIO_PESSOAS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        varchar(120) nome "NOT NULL"
        varchar(180) email "NULL"
        varchar(20) telefone "NULL"
        varchar(80) cargo "NULL"
        tinyint principal "default 0"
        datetime criado_em "NOT NULL"
    }

    EXECUCOES_SERVICO {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id, UK (1:1)"
        bigint servico_id FK "FK -> SERVICOS.id"
        bigint cliente_id FK "FK -> CLIENTES.id"
        bigint responsavel_id FK "FK -> USUARIOS.id"
        enum status "planejado | em_execucao | pausado | concluido | cancelado"
        date prazo "NULL"
        datetime iniciado_em "NULL"
        datetime concluido_em "NULL"
        text observacoes "NULL"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NOT NULL"
    }

    PORTE_HISTORICO {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        enum porte_anterior "MEI | ME | EPP"
        enum porte_novo "MEI | ME | EPP"
        enum ramo_anterior "servicos | industria"
        enum ramo_novo "servicos | industria"
        smallint usuarios_ativos "NOT NULL"
        smallint convites_pendentes "NOT NULL"
        datetime dados_revalidados_em "NOT NULL"
        bigint alterado_por FK "FK -> USUARIOS.id"
        datetime criado_em "NOT NULL"
    }

    RATE_LIMITS {
        bigint id PK "AUTO_INCREMENT"
        varchar(160) chave "NOT NULL, UK (chave, janela_inicio)"
        datetime janela_inicio "NOT NULL"
        int contador "default 1"
        datetime bloqueado_ate "NULL"
    }

    NEGOCIO_COMENTARIOS {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        bigint usuario_id FK "FK -> USUARIOS.id"
        text conteudo "NOT NULL, pode conter mencoes"
        datetime criado_em "NOT NULL"
        datetime atualizado_em "NULL"
    }

    MOTIVOS_PERDA {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        varchar(40) nome "NOT NULL, UK (conta_id, nome)"
        bigint criado_por FK "FK -> USUARIOS.id, NULL"
        datetime criado_em "NOT NULL"
    }

    NOTIFICACOES {
        bigint id PK "AUTO_INCREMENT"
        bigint conta_id FK "FK -> CONTAS.id"
        bigint usuario_id FK "FK -> USUARIOS.id"
        bigint negocio_id FK "FK -> NEGOCIOS.id"
        bigint comentario_id FK "FK -> NEGOCIO_COMENTARIOS.id, NULL"
        varchar(40) tipo "default mencao"
        varchar(160) titulo "NOT NULL"
        varchar(500) mensagem "NOT NULL"
        varchar(500) url "NOT NULL"
        datetime lida_em "NULL"
        datetime criado_em "NOT NULL"
    }

    REMEMBER_TOKENS {
        bigint id PK "AUTO_INCREMENT"
        bigint usuario_id FK "FK -> USUARIOS.id"
        char(24) selector UK "NOT NULL, unico"
        char(64) token_hash "NOT NULL, SHA-256"
        int session_version "NOT NULL"
        datetime expira_em "NOT NULL"
        datetime ultimo_uso_em "NULL"
        varchar(45) ip "NULL"
        varchar(255) user_agent "NULL"
        datetime criado_em "NOT NULL"
    }

    CONTAS ||--o{ USUARIOS : "possui"
    CONTAS ||--o{ CONVITES : "emite"
    CONTAS ||--o{ CLIENTES : "possui"
    CONTAS ||--o{ SERVICOS : "cataloga"
    CONTAS ||--o{ NEGOCIOS : "possui"
    CONTAS ||--o{ NEGOCIO_HISTORICO : "isola"
    CONTAS ||--o{ TAREFAS : "isola"
    CONTAS ||--o{ DOCUMENTOS : "isola"
    CONTAS ||--o{ PROPOSTAS : "isola"
    CONTAS ||--o{ INTERACOES : "isola"
    CONTAS ||--o{ NEGOCIO_PESSOAS : "isola"
    CONTAS ||--o{ EXECUCOES_SERVICO : "isola"
    CONTAS ||--o{ PORTE_HISTORICO : "registra"

    USUARIOS ||--o{ CONVITES : "criado_por"
    USUARIOS ||--o{ CONFIRMACAO_EMAIL : "recebe"
    USUARIOS ||--o{ RECUPERACAO_SENHA : "recebe"
    USUARIOS ||--o{ NEGOCIOS : "responsavel_id | criado_por | fechado_por"
    USUARIOS ||--o{ NEGOCIO_HISTORICO : "usuario_id"
    USUARIOS ||--o{ TAREFAS : "responsavel_id | criado_por"
    USUARIOS ||--o{ DOCUMENTOS : "enviado_por"
    USUARIOS ||--o{ PROPOSTAS : "criado_por"
    USUARIOS ||--o{ INTERACOES : "criado_por"
    USUARIOS ||--o{ EXECUCOES_SERVICO : "responsavel_id"
    USUARIOS ||--o{ PORTE_HISTORICO : "alterado_por"

    CLIENTES ||--o{ NEGOCIOS : "origina"
    CLIENTES ||--o{ EXECUCOES_SERVICO : "contrata"
    SERVICOS |o--o{ NEGOCIOS : "referencia"
    SERVICOS ||--o{ EXECUCOES_SERVICO : "executa"

    NEGOCIOS ||--o{ NEGOCIO_HISTORICO : "audita"
    NEGOCIOS ||--o{ TAREFAS : "possui"
    NEGOCIOS ||--o{ DOCUMENTOS : "anexa"
    NEGOCIOS ||--o{ PROPOSTAS : "recebe"
    NEGOCIOS ||--o{ INTERACOES : "registra"
    NEGOCIOS ||--o{ NEGOCIO_PESSOAS : "envolve"
    NEGOCIOS ||--o| EXECUCOES_SERVICO : "gera"
    NEGOCIOS ||--o{ NEGOCIO_COMENTARIOS : "comenta"
    NEGOCIOS ||--o{ NOTIFICACOES : "referencia"
    NEGOCIO_COMENTARIOS ||--o{ NOTIFICACOES : "origina"

    CONTAS ||--o{ NEGOCIO_COMENTARIOS : "isola"
    CONTAS ||--o{ MOTIVOS_PERDA : "isola"
    CONTAS ||--o{ NOTIFICACOES : "isola"

    USUARIOS ||--o{ NEGOCIO_COMENTARIOS : "autor"
    USUARIOS ||--o{ MOTIVOS_PERDA : "criado_por"
    USUARIOS ||--o{ NOTIFICACOES : "recebe"
    USUARIOS ||--o{ REMEMBER_TOKENS : "tokens"
```

**Legenda:** `PK` chave primária · `FK` chave estrangeira · `UK` chave única · `NULL` campo opcional. Os comentários entre aspas resumem a regra do campo.

## 4. Dicionário de dados

As tabelas abaixo formam o dicionário de dados completo do modelo.

### 4.1 `contas`

Empresa/titular da assinatura. Raiz do isolamento multi-tenant: todas as entidades de negócio carregam conta_id.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da conta. |
| nome_empresa | VARCHAR(160) | Sim | — | — | Nome da empresa (razão social ou nome fantasia). |
| cnpj | CHAR(14) | Sim | UK | — | CNPJ sem máscara; único; validado por formato e dígitos verificadores. |
| segmento | VARCHAR(80) | Sim | — | — | Segmento de atuação informado no cadastro. |
| porte | ENUM | Sim | — | — | Porte da empresa: MEI, ME ou EPP. Define o limite de colaboradores. |
| ramo_atividade | ENUM | Sim | — | servicos | Ramo de atividade: servicos ou industria. Indústria usa limites 19/99. |
| cidade | VARCHAR(120) | Sim | — | — | Cidade da empresa. |
| uf | CHAR(2) | Sim | — | — | Unidade federativa (2 letras). |
| status_conta | ENUM | Sim | — | trial | Situação da conta: trial, ativo, bloqueado ou excluido. |
| plano_codigo | VARCHAR(40) | Não | — | NULL | Código do plano contratado (mei, me, epp); NULL durante o trial. |
| trial_inicio | DATETIME | Sim | — | — | Início do trial de 14 dias. |
| trial_fim | DATETIME | Sim | — | — | Fim do trial; após essa data a conta é bloqueada. |
| ativo_desde | DATETIME | Não | — | NULL | Data de ativação do plano após o trial. |
| exclusao_solicitada_em | DATETIME | Não | — | NULL | Data do pedido de exclusão (LGPD); purga após 30 dias. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação do registro. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = conta ativa. |

### 4.2 `usuarios`

Administrador (titular) e colaboradores. Guarda credenciais, papel, status e permissões individuais.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do usuário. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta à qual o usuário pertence (FK -> contas.id). |
| nome | VARCHAR(80) | Sim | — | — | Primeiro nome. |
| sobrenome | VARCHAR(80) | Sim | — | — | Sobrenome. |
| email | VARCHAR(180) | Sim | UK | — | E-mail de login; único globalmente. |
| whatsapp | VARCHAR(20) | Sim | — | — | WhatsApp com DDD, apenas dígitos. |
| senha_hash | VARCHAR(255) | Sim | — | — | Hash Argon2id (ou bcrypt) gerado por password_hash(); nunca texto puro. |
| papel | ENUM | Sim | — | colaborador | Papel: administrador ou colaborador. |
| status | ENUM | Sim | — | pendente | Status: pendente, ativo ou inativo. |
| pode_editar_negocio | TINYINT(1) | Sim | — | 0 | Permissão individual de editar negócio; 0 = bloqueado. |
| pode_excluir_negocio | TINYINT(1) | Sim | — | 0 | Permissão individual de excluir negócio; 0 = bloqueado. |
| pode_fechar_negocio | TINYINT(1) | Sim | — | 0 | Permissão de marcar ganho/perdido; 0 = bloqueado. |
| email_confirmado_em | DATETIME | Não | — | NULL | Data da confirmação do e-mail por código de 6 dígitos. |
| session_version | INT UNSIGNED | Sim | — | 1 | Incrementada para invalidar todas as sessões do usuário. |
| ultimo_acesso_em | DATETIME | Não | — | NULL | Data/hora do último login. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = usuário ativo. |

### 4.3 `convites`

Convites pendentes de colaboradores. O convite válido reserva uma vaga por 48 horas.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do convite. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta que emitiu o convite (FK -> contas.id). |
| email | VARCHAR(180) | Sim | — | — | E-mail do convidado. |
| nome | VARCHAR(160) | Não | — | NULL | Nome informado no convite (opcional). |
| token_hash | CHAR(64) | Sim | UK | — | SHA-256 do token do convite; o token puro não é armazenado. |
| status | ENUM | Sim | — | pendente | Status: pendente, aceito, cancelado ou expirado. |
| expira_em | DATETIME | Sim | — | — | Expiração do convite (48 horas). |
| vaga_reservada | TINYINT(1) | Sim | — | 1 | 1 = o convite reserva uma vaga enquanto pendente. |
| criado_por | BIGINT UNSIGNED | Não | FK | NULL | Administrador que criou o convite (FK -> usuarios.id). |
| aceito_em | DATETIME | Não | — | NULL | Data do aceite. |
| cancelado_em | DATETIME | Não | — | NULL | Data do cancelamento. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |

### 4.4 `confirmacao_email`

Códigos de 6 dígitos para confirmar o e-mail do administrador (30 minutos, 5 tentativas).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do código. |
| usuario_id | BIGINT UNSIGNED | Sim | FK | — | Usuário que recebeu o código (FK -> usuarios.id). |
| codigo_hash | CHAR(64) | Sim | — | — | SHA-256 do código de 6 dígitos. |
| expira_em | DATETIME | Sim | — | — | Validade do código (30 minutos). |
| tentativas | TINYINT UNSIGNED | Sim | — | 0 | Tentativas de validação; máximo 5. |
| usado_em | DATETIME | Não | — | NULL | Uso único; NULL = ainda não utilizado. |
| ip | VARCHAR(45) | Não | — | NULL | IP da solicitação (IPv4 ou IPv6). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

### 4.5 `recuperacao_senha`

Códigos de redefinição de senha (10 minutos, uso único, 5 tentativas).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do código. |
| usuario_id | BIGINT UNSIGNED | Sim | FK | — | Usuário que solicitou a recuperação (FK -> usuarios.id). |
| codigo_hash | CHAR(64) | Sim | — | — | SHA-256 do código de 6 dígitos. |
| expira_em | DATETIME | Sim | — | — | Validade do código (10 minutos). |
| tentativas | TINYINT UNSIGNED | Sim | — | 0 | Tentativas de validação; máximo 5. |
| usado_em | DATETIME | Não | — | NULL | Uso único; NULL = ainda não utilizado. |
| ip | VARCHAR(45) | Não | — | NULL | IP da solicitação. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

### 4.6 `clientes`

Clientes do prestador de serviço. Podem ser excluídos logicamente apenas se não tiverem negócios vinculados.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do cliente. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| nome | VARCHAR(160) | Sim | — | — | Nome ou razão social do cliente. |
| email | VARCHAR(180) | Não | — | NULL | E-mail de contato. |
| telefone | VARCHAR(20) | Não | — | NULL | Telefone com DDD, apenas dígitos. |
| documento | VARCHAR(14) | Não | — | NULL | CPF (11) ou CNPJ (14) sem máscara; único por conta. |
| cidade | VARCHAR(120) | Não | — | NULL | Cidade do cliente. |
| uf | CHAR(2) | Não | — | NULL | UF do cliente. |
| observacoes | TEXT | Não | — | NULL | Anotações livres sobre o cliente. |
| criado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que cadastrou (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = cliente ativo. |

### 4.7 `servicos`

Catálogo de serviços do prestador. CRUD restrito ao administrador; colaborador tem leitura.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do serviço. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| nome | VARCHAR(120) | Sim | — | — | Nome do serviço. |
| descricao | TEXT | Não | — | NULL | Descrição comercial do serviço. |
| valor_referencia | DECIMAL(12,2) | Não | — | NULL | Valor de referência (>= 0); não obrigatório. Restrito ao administrador. |
| ativo | TINYINT(1) | Sim | — | 1 | 1 = disponível para novos negócios; 0 = inativo. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = serviço ativo. |

### 4.8 `negocios`

Oportunidades do funil de vendas. Coração do CRM: cliente, responsável, etapa, origem, previsão e valor.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do negócio. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| titulo | VARCHAR(160) | Sim | — | — | Nome do negócio exibido no card do funil. |
| cliente_id | BIGINT UNSIGNED | Sim | FK | — | Cliente da oportunidade (FK -> clientes.id). |
| responsavel_id | BIGINT UNSIGNED | Sim | FK | — | Usuário responsável (FK -> usuarios.id). |
| servico_id | BIGINT UNSIGNED | Não | FK | NULL | Serviço do catálogo (FK -> servicos.id); opcional. |
| valor | DECIMAL(12,2) | Não | — | NULL | Valor da oportunidade; visível apenas ao administrador. Obrigatório para ganhar. |
| etapa | ENUM | Sim | — | prospeccao | Etapa do funil: prospeccao, qualificacao, envio_proposta, reuniao_agendada, negociacao, fechamento. |
| origem | ENUM | Sim | — | — | Origem: indicacao, instagram, whatsapp, site ou outro. |
| previsao_fechamento | DATE | Sim | — | — | Previsão de fechamento do negócio. |
| status | ENUM | Sim | — | aberto | Status: aberto, ganho ou perdido. |
| motivo_perda | VARCHAR(255) | Não | — | NULL | Motivo da perda; obrigatório quando status = perdido. |
| concorrente | VARCHAR(160) | Não | — | NULL | Concorrente envolvido na negociação. |
| condicao_pagamento | VARCHAR(160) | Não | — | NULL | Condição de pagamento acordada. |
| data_fechamento | DATETIME | Não | — | NULL | Data do fechamento; obrigatória quando ganho/perdido. |
| fechado_por | BIGINT UNSIGNED | Não | FK | NULL | Usuário que marcou ganho/perdido (FK -> usuarios.id). |
| criado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que criou o negócio (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = negócio ativo. |

### 4.9 `negocio_historico`

Linha do tempo imutável do negócio: criação, mudanças de etapa, edições, ganho/perda, tarefas, documentos, interações e propostas.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do evento. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio auditado (FK -> negocios.id). |
| usuario_id | BIGINT UNSIGNED | Não | FK | NULL | Autor do evento (FK -> usuarios.id); NULL = ação do sistema. |
| tipo | ENUM | Sim | — | — | criacao, etapa, edicao, ganho, perda, tarefa, documento, interacao, proposta, pessoa, execucao ou sistema. |
| descricao | VARCHAR(500) | Sim | — | — | Descrição legível do evento. |
| dados_json | JSON | Não | — | NULL | Dados estruturados do evento (ex.: etapa anterior e nova). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora do evento (imutável). |

### 4.10 `tarefas`

Tarefas e prazos vinculados ao negócio; alimentam a agenda e as atividades do dia.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da tarefa. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio da tarefa (FK -> negocios.id). |
| titulo | VARCHAR(160) | Sim | — | — | Título da tarefa. |
| descricao | TEXT | Não | — | NULL | Detalhamento da tarefa. |
| prazo | DATETIME | Não | — | NULL | Data/hora limite. |
| status | ENUM | Sim | — | pendente | Status: pendente, concluida ou cancelada. |
| responsavel_id | BIGINT UNSIGNED | Sim | FK | — | Responsável pela execução (FK -> usuarios.id). |
| criado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que criou (FK -> usuarios.id). |
| concluido_em | DATETIME | Não | — | NULL | Data/hora da conclusão. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |

### 4.11 `documentos`

Metadados dos arquivos anexados ao negócio (PDF, PNG, JPG, DOCX; máximo 5 MB).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do documento. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio do documento (FK -> negocios.id). |
| nome_original | VARCHAR(255) | Sim | — | — | Nome original enviado pelo usuário. |
| nome_armazenado | VARCHAR(64) | Sim | — | — | Nome aleatório (32 hex) + extensão; único por conta. |
| caminho | VARCHAR(255) | Sim | — | — | Caminho relativo em storage/uploads/{conta_id}/{negocio_id}/. |
| mime | VARCHAR(120) | Sim | — | — | MIME real validado por finfo_file(). |
| extensao | VARCHAR(8) | Sim | — | — | Extensão: pdf, png, jpg, jpeg ou docx. |
| tamanho | INT UNSIGNED | Sim | — | — | Tamanho em bytes; máximo 5.242.880 (5 MB). |
| enviado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que enviou (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora do upload. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = documento ativo. |

### 4.12 `propostas`

Proposta comercial registrada no negócio (descrição, condição de pagamento e valor).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da proposta. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio da proposta (FK -> negocios.id). |
| descricao | TEXT | Sim | — | — | Descrição da proposta. |
| condicao_pagamento | VARCHAR(160) | Não | — | NULL | Condição de pagamento (ex.: 50% + 50%). |
| valor | DECIMAL(12,2) | Não | — | NULL | Valor da proposta (>= 0). |
| criado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que registrou (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |
| excluido_em | DATETIME | Não | — | NULL | Exclusão lógica; NULL = proposta ativa. |

### 4.13 `interacoes`

Histórico manual de interações por WhatsApp (sem integração automática).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da interação. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio da interação (FK -> negocios.id). |
| canal | ENUM | Sim | — | whatsapp | Canal da interação; nesta versão apenas whatsapp. |
| resumo | TEXT | Sim | — | — | Resumo do contato. |
| data_interacao | DATETIME | Sim | — | — | Data/hora da interação; não pode ser futura. |
| criado_por | BIGINT UNSIGNED | Sim | FK | — | Usuário que registrou (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora do registro. |

### 4.14 `negocio_pessoas`

Contatos/pessoas envolvidos no negócio (aba Pessoas).

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do contato. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio do contato (FK -> negocios.id). |
| nome | VARCHAR(120) | Sim | — | — | Nome do contato. |
| email | VARCHAR(180) | Não | — | NULL | E-mail do contato. |
| telefone | VARCHAR(20) | Não | — | NULL | Telefone do contato. |
| cargo | VARCHAR(80) | Não | — | NULL | Cargo/função do contato. |
| principal | TINYINT(1) | Sim | — | 0 | 1 = contato principal do negócio. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

### 4.15 `execucoes_servico`

Serviços em execução. Criada automaticamente quando um negócio é marcado como ganho e possui serviço do catálogo.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da execução. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio de origem (FK -> negocios.id); único (1:1). |
| servico_id | BIGINT UNSIGNED | Sim | FK | — | Serviço executado (FK -> servicos.id). |
| cliente_id | BIGINT UNSIGNED | Sim | FK | — | Cliente contratante (FK -> clientes.id). |
| responsavel_id | BIGINT UNSIGNED | Sim | FK | — | Responsável pela execução (FK -> usuarios.id). |
| status | ENUM | Sim | — | planejado | Status: planejado, em_execucao, pausado, concluido ou cancelado. |
| prazo | DATE | Não | — | NULL | Prazo de entrega. |
| iniciado_em | DATETIME | Não | — | NULL | Data/hora de início. |
| concluido_em | DATETIME | Não | — | NULL | Data/hora de conclusão. |
| observacoes | TEXT | Não | — | NULL | Observações da execução. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |
| atualizado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP ON UPDATE | Data/hora da última atualização. |

### 4.16 `porte_historico`

Auditoria das alterações de porte/ramo da conta, com o uso de vagas no momento da mudança.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do registro. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta alterada (FK -> contas.id). |
| porte_anterior | ENUM | Sim | — | — | Porte anterior: MEI, ME ou EPP. |
| porte_novo | ENUM | Sim | — | — | Novo porte: MEI, ME ou EPP. |
| ramo_anterior | ENUM | Sim | — | — | Ramo anterior: servicos ou industria. |
| ramo_novo | ENUM | Sim | — | — | Novo ramo: servicos ou industria. |
| usuarios_ativos | SMALLINT UNSIGNED | Sim | — | — | Colaboradores ativos no momento da alteração. |
| convites_pendentes | SMALLINT UNSIGNED | Sim | — | — | Convites pendentes no momento da alteração. |
| dados_revalidados_em | DATETIME | Sim | — | — | Data/hora da revalidação dos dados cadastrais/fiscais. |
| alterado_por | BIGINT UNSIGNED | Sim | FK | — | Administrador que alterou (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora do registro. |

### 4.17 `rate_limits`

Contadores de throttling para login, códigos, convites, uploads e requisições em geral.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do contador. |
| chave | VARCHAR(160) | Sim | — | — | Chave do contador (ex.: login:ip:...); e-mails pseudonimizados com SHA-256. |
| janela_inicio | DATETIME | Sim | — | — | Início da janela de contagem. |
| contador | INT UNSIGNED | Sim | — | 1 | Quantidade de ocorrências na janela. |
| bloqueado_ate | DATETIME | Não | — | NULL | Fim do bloqueio, quando aplicável. |

### 4.18 `negocio_comentarios`

Comentários publicados na aba Histórico do negócio. O texto pode conter menções (`@usuario`) que geram notificações internas.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do comentário. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio comentado (FK -> negocios.id). |
| usuario_id | BIGINT UNSIGNED | Sim | FK | — | Autor do comentário (FK -> usuarios.id). |
| conteudo | TEXT | Sim | — | — | Texto do comentário; pode conter menções. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora da publicação. |
| atualizado_em | DATETIME | Não | — | NULL | Data/hora da última edição. |

### 4.19 `motivos_perda`

Motivos de perda personalizados por conta. Os motivos padrão do sistema permanecem no código; esta tabela guarda apenas os criados pelo usuário.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do motivo. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| nome | VARCHAR(40) | Sim | — | — | Nome do motivo; único por conta. |
| criado_por | BIGINT UNSIGNED | Não | FK | NULL | Usuário que criou o motivo (FK -> usuarios.id). |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

### 4.20 `notificacoes`

Notificações internas geradas por menções em comentários de negócio. Cada registro pertence a um usuário e a uma conta.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único da notificação. |
| conta_id | BIGINT UNSIGNED | Sim | FK | — | Conta proprietária (FK -> contas.id). |
| usuario_id | BIGINT UNSIGNED | Sim | FK | — | Usuário que recebe a notificação (FK -> usuarios.id). |
| negocio_id | BIGINT UNSIGNED | Sim | FK | — | Negócio relacionado (FK -> negocios.id). |
| comentario_id | BIGINT UNSIGNED | Não | FK | NULL | Comentário que originou a menção (FK -> negocio_comentarios.id). |
| tipo | VARCHAR(40) | Sim | — | mencao | Tipo da notificação. |
| titulo | VARCHAR(160) | Sim | — | — | Título exibido no sino. |
| mensagem | VARCHAR(500) | Sim | — | — | Texto da notificação. |
| url | VARCHAR(500) | Sim | — | — | Link direto para o negócio/comentário. |
| lida_em | DATETIME | Não | — | NULL | Data/hora da leitura; NULL = não lida. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

### 4.21 `remember_tokens`

Tokens persistentes de “lembrar de mim”. O cookie guarda seletor + validador; o banco armazena apenas o hash do validador.

| Campo | Tipo | Obrigatório | Chave | Default | Descrição / regra |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | Sim | PK | AUTO_INCREMENT | Identificador único do token. |
| usuario_id | BIGINT UNSIGNED | Sim | FK | — | Usuário autenticado (FK -> usuarios.id). |
| selector | CHAR(24) | Sim | UK | — | Seletor público do cookie; único. |
| token_hash | CHAR(64) | Sim | — | — | SHA-256 do validador; o valor puro não é armazenado. |
| session_version | INT UNSIGNED | Sim | — | — | Versão da sessão no momento da emissão. |
| expira_em | DATETIME | Sim | — | — | Expiração do token. |
| ultimo_uso_em | DATETIME | Não | — | NULL | Último uso do token. |
| ip | VARCHAR(45) | Não | — | NULL | IP de origem. |
| user_agent | VARCHAR(255) | Não | — | NULL | User agent de origem. |
| criado_em | DATETIME | Sim | — | CURRENT_TIMESTAMP | Data/hora de criação. |

## 5. Relacionamentos (chaves estrangeiras)

| Origem | Campo | Destino | Cardinalidade | ON DELETE | ON UPDATE | Descrição |
|---|---|---|---|---|---|---|
| usuarios | conta_id | contas | N:1 | RESTRICT | CASCADE | Cada usuário pertence a uma conta. |
| convites | conta_id | contas | N:1 | RESTRICT | CASCADE | Convite emitido por uma conta. |
| convites | criado_por | usuarios | N:1 | SET NULL | CASCADE | Administrador que criou o convite. |
| confirmacao_email | usuario_id | usuarios | N:1 | CASCADE | CASCADE | Códigos de confirmação do usuário. |
| recuperacao_senha | usuario_id | usuarios | N:1 | CASCADE | CASCADE | Códigos de recuperação do usuário. |
| clientes | conta_id | contas | N:1 | RESTRICT | CASCADE | Cliente isolado por conta. |
| clientes | criado_por | usuarios | N:1 | RESTRICT | CASCADE | Usuário que cadastrou o cliente. |
| servicos | conta_id | contas | N:1 | RESTRICT | CASCADE | Serviço do catálogo da conta. |
| negocios | conta_id | contas | N:1 | RESTRICT | CASCADE | Negócio isolado por conta. |
| negocios | cliente_id | clientes | N:1 | RESTRICT | CASCADE | Cliente do negócio. |
| negocios | responsavel_id | usuarios | N:1 | RESTRICT | CASCADE | Responsável pelo negócio. |
| negocios | servico_id | servicos | N:1 (opcional) | SET NULL | CASCADE | Serviço de referência do negócio. |
| negocios | criado_por | usuarios | N:1 | RESTRICT | CASCADE | Usuário que criou o negócio. |
| negocios | fechado_por | usuarios | N:1 (opcional) | RESTRICT | RESTRICT | Usuário que marcou ganho/perdido. |
| negocio_historico | conta_id | contas | N:1 | RESTRICT | CASCADE | Histórico isolado por conta. |
| negocio_historico | negocio_id | negocios | N:1 | CASCADE | CASCADE | Eventos do negócio. |
| negocio_historico | usuario_id | usuarios | N:1 (opcional) | SET NULL | CASCADE | Autor do evento (NULL = sistema). |
| tarefas | conta_id | contas | N:1 | RESTRICT | CASCADE | Tarefa isolada por conta. |
| tarefas | negocio_id | negocios | N:1 | CASCADE | CASCADE | Tarefas do negócio. |
| tarefas | responsavel_id | usuarios | N:1 | RESTRICT | CASCADE | Responsável pela tarefa. |
| tarefas | criado_por | usuarios | N:1 | RESTRICT | CASCADE | Criador da tarefa. |
| documentos | conta_id | contas | N:1 | RESTRICT | CASCADE | Documento isolado por conta. |
| documentos | negocio_id | negocios | N:1 | CASCADE | CASCADE | Documentos do negócio. |
| documentos | enviado_por | usuarios | N:1 | RESTRICT | CASCADE | Usuário que enviou o arquivo. |
| propostas | conta_id | contas | N:1 | RESTRICT | CASCADE | Proposta isolada por conta. |
| propostas | negocio_id | negocios | N:1 | CASCADE | CASCADE | Propostas do negócio. |
| propostas | criado_por | usuarios | N:1 | RESTRICT | CASCADE | Usuário que registrou a proposta. |
| interacoes | conta_id | contas | N:1 | RESTRICT | CASCADE | Interação isolada por conta. |
| interacoes | negocio_id | negocios | N:1 | CASCADE | CASCADE | Interações do negócio. |
| interacoes | criado_por | usuarios | N:1 | RESTRICT | CASCADE | Usuário que registrou a interação. |
| negocio_pessoas | conta_id | contas | N:1 | RESTRICT | CASCADE | Contato isolado por conta. |
| negocio_pessoas | negocio_id | negocios | N:1 | CASCADE | CASCADE | Contatos do negócio. |
| execucoes_servico | conta_id | contas | N:1 | RESTRICT | CASCADE | Execução isolada por conta. |
| execucoes_servico | negocio_id | negocios | 1:1 | CASCADE | CASCADE | Execução gerada pelo negócio ganho. |
| execucoes_servico | servico_id | servicos | N:1 | RESTRICT | CASCADE | Serviço executado. |
| execucoes_servico | cliente_id | clientes | N:1 | RESTRICT | CASCADE | Cliente da execução. |
| execucoes_servico | responsavel_id | usuarios | N:1 | RESTRICT | CASCADE | Responsável pela execução. |
| porte_historico | conta_id | contas | N:1 | RESTRICT | CASCADE | Histórico de porte da conta. |
| porte_historico | alterado_por | usuarios | N:1 | RESTRICT | CASCADE | Administrador que alterou o porte. |
| negocio_comentarios | conta_id | contas | N:1 | RESTRICT | CASCADE | Comentário isolado por conta. |
| negocio_comentarios | negocio_id | negocios | N:1 | CASCADE | CASCADE | Comentários do negócio. |
| negocio_comentarios | usuario_id | usuarios | N:1 | RESTRICT | CASCADE | Autor do comentário. |
| motivos_perda | conta_id | contas | N:1 | CASCADE | CASCADE | Motivo personalizado da conta. |
| motivos_perda | criado_por | usuarios | N:1 (opcional) | SET NULL | CASCADE | Usuário que criou o motivo. |
| notificacoes | conta_id | contas | N:1 | CASCADE | CASCADE | Notificação isolada por conta. |
| notificacoes | usuario_id | usuarios | N:1 | CASCADE | CASCADE | Destinatário da notificação. |
| notificacoes | negocio_id | negocios | N:1 | CASCADE | CASCADE | Negócio relacionado. |
| notificacoes | comentario_id | negocio_comentarios | N:1 (opcional) | CASCADE | CASCADE | Comentário que gerou a menção. |
| remember_tokens | usuario_id | usuarios | N:1 | CASCADE | CASCADE | Tokens persistentes do usuário. |

> **Nota — `negocios.fechado_por`:** a FK usa `RESTRICT/RESTRICT` (e não `SET NULL/CASCADE`) porque o MariaDB não permite `CHECK` em coluna que recebe ação referencial (erro 1901). Como usuários são excluídos apenas logicamente (`usuarios.excluido_em`), o histórico de quem fechou o negócio é preservado.

## 6. Índices

| Tabela | Índice | Colunas | Tipo |
|---|---|---|---|
| contas | uq_contas_cnpj | cnpj | UNIQUE |
| contas | idx_contas_status | status_conta, trial_fim | INDEX |
| contas | idx_contas_exclusao | status_conta, exclusao_solicitada_em | INDEX |
| usuarios | uq_usuarios_email | email | UNIQUE |
| usuarios | idx_usuarios_conta | conta_id, papel, status | INDEX |
| convites | uq_convites_token | token_hash | UNIQUE |
| convites | idx_convites_pendentes | conta_id, status, expira_em | INDEX |
| convites | idx_convites_email | conta_id, email, status | INDEX |
| confirmacao_email | idx_confirmacao_usuario | usuario_id, usado_em, expira_em | INDEX |
| recuperacao_senha | idx_recuperacao_usuario | usuario_id, usado_em, expira_em | INDEX |
| clientes | uq_clientes_documento | conta_id, documento | UNIQUE |
| clientes | idx_clientes_conta_nome | conta_id, nome | INDEX |
| clientes | idx_clientes_conta_email | conta_id, email | INDEX |
| servicos | idx_servicos_conta | conta_id, ativo, nome | INDEX |
| negocios | idx_negocios_funil | conta_id, status, etapa | INDEX |
| negocios | idx_negocios_relatorio | conta_id, status, data_fechamento | INDEX |
| negocios | idx_negocios_responsavel | conta_id, responsavel_id, status | INDEX |
| negocios | idx_negocios_cliente | conta_id, cliente_id | INDEX |
| negocios | idx_negocios_previsao | conta_id, status, previsao_fechamento | INDEX |
| negocio_historico | idx_historico_negocio | negocio_id, criado_em | INDEX |
| negocio_historico | idx_historico_conta | conta_id, tipo, criado_em | INDEX |
| tarefas | idx_tarefas_agenda | conta_id, responsavel_id, status, prazo | INDEX |
| tarefas | idx_tarefas_negocio | negocio_id, status, prazo | INDEX |
| documentos | uq_documentos_arquivo | conta_id, nome_armazenado | UNIQUE |
| documentos | idx_documentos_negocio | negocio_id, excluido_em | INDEX |
| propostas | idx_propostas_negocio | negocio_id, criado_em | INDEX |
| interacoes | idx_interacoes_negocio | negocio_id, data_interacao | INDEX |
| negocio_pessoas | idx_pessoas_negocio | negocio_id | INDEX |
| execucoes_servico | uq_execucao_negocio | negocio_id | UNIQUE |
| execucoes_servico | idx_execucao_conta | conta_id, status, prazo | INDEX |
| execucoes_servico | idx_execucao_responsavel | conta_id, responsavel_id, status | INDEX |
| porte_historico | idx_porte_conta | conta_id, criado_em | INDEX |
| rate_limits | uq_rate_chave_janela | chave, janela_inicio | UNIQUE |
| rate_limits | idx_rate_limpeza | janela_inicio | INDEX |
| negocio_comentarios | idx_comentarios_negocio | negocio_id, criado_em | INDEX |
| negocio_comentarios | idx_comentarios_conta_negocio | conta_id, negocio_id, criado_em | INDEX |
| negocio_comentarios | idx_comentarios_usuario | usuario_id | INDEX |
| motivos_perda | uq_motivos_perda_conta_nome | conta_id, nome | UNIQUE |
| motivos_perda | idx_motivos_perda_conta | conta_id, criado_em | INDEX |
| notificacoes | uq_notificacoes_usuario_comentario | usuario_id, comentario_id | UNIQUE |
| notificacoes | idx_notificacoes_usuario | conta_id, usuario_id, lida_em, criado_em | INDEX |
| notificacoes | idx_notificacoes_negocio | negocio_id | INDEX |
| remember_tokens | uq_remember_selector | selector | UNIQUE |
| remember_tokens | idx_remember_usuario | usuario_id, expira_em | INDEX |
| remember_tokens | idx_remember_expira | expira_em | INDEX |

> A tabela acima prioriza os índices de consulta. O banco possui **76 índices** no total, incluindo os índices automáticos criados pelas chaves estrangeiras.

## 7. Domínios (ENUM)

| Tabela | Campo | Valores permitidos | Regra |
|---|---|---|---|
| contas | porte | MEI, ME, EPP | Define o limite de colaboradores (serviços: 1, 9, 49; indústria: 1, 19, 99). |
| contas | ramo_atividade | servicos, industria | Indústria usa as faixas próprias de ME e EPP. |
| contas | status_conta | trial, ativo, bloqueado, excluido | Trial expirado bloqueia as rotas administrativas. |
| usuarios | papel | administrador, colaborador | Administrador é o titular e não ocupa vaga. |
| usuarios | status | pendente, ativo, inativo | Somente usuários ativos autenticam. |
| convites | status | pendente, aceito, cancelado, expirado | Convite pendente válido reserva vaga por 48h. |
| negocios | etapa | prospeccao, qualificacao, envio_proposta, reuniao_agendada, negociacao, fechamento | Ordem fixa do funil; movimentação manual. |
| negocios | origem | indicacao, instagram, whatsapp, site, outro | Lista fixa definida na RN28. |
| negocios | status | aberto, ganho, perdido | Ganho/perdido é terminal no MVP. |
| negocio_historico | tipo | criacao, etapa, edicao, ganho, perda, tarefa, documento, interacao, proposta, pessoa, execucao, sistema | Classifica o evento da timeline. |
| tarefas | status | pendente, concluida, cancelada | Alimenta as atividades do dia e a agenda. |
| interacoes | canal | whatsapp | Aba de histórico manual, sem integração. |
| execucoes_servico | status | planejado, em_execucao, pausado, concluido, cancelado | Acompanhamento dos serviços em execução. |
| porte_historico | porte_anterior / porte_novo | MEI, ME, EPP | Registra a mudança de porte. |
| porte_historico | ramo_anterior / ramo_novo | servicos, industria | Registra a mudança de ramo. |

## 8. Regras de integridade

| ID | Regra | Onde é garantida |
|---|---|---|
| I01 | Toda entidade de negócio pertence a uma conta e só é acessada com o conta_id da sessão. | FK + repository + testes |
| I02 | contas.cnpj é único e armazenado sem máscara (14 dígitos). | UNIQUE + Cnpj::validate() |
| I03 | usuarios.email é único globalmente (login sem seletor de conta). | UNIQUE + validação |
| I04 | Cada conta possui exatamente um administrador (titular); os demais são colaboradores. | Serviço + teste |
| I05 | Só existe um convite pendente por e-mail/conta. | Consulta + transação |
| I06 | Limite de colaboradores = ativos + convites pendentes válidos. | SeatService com FOR UPDATE |
| I07 | Negócio exige cliente, responsável, etapa, origem e previsão de fechamento. | Validação + NOT NULL |
| I08 | status='ganho' exige valor, data de fechamento e autor; status='perdido' exige motivo, data e autor. | CHECK + serviço |
| I09 | Cliente com negócio vinculado (inclusive aberto) não pode ser excluído. | Serviço + RN24 |
| I10 | Serviço do catálogo é excluído logicamente e permanece referenciado no histórico. | excluido_em |
| I11 | Documento só é acessível dentro da conta e do negócio de origem. | Controller + path + teste |
| I12 | Códigos e tokens são de uso único, com hash e expiração. | Serviço + usado_em |
| I13 | Histórico de etapa é imutável e gravado na mesma transação da mudança. | Serviço + transação |
| I14 | Datas de relatório usam intervalo semiaberto [inicio, fim) no fuso local. | ReportService |
| I15 | Valores financeiros nunca passam por float. | Money + DECIMAL |
| I16 | Consultas de leitura ignoram registros com excluido_em IS NOT NULL. | Repositories |
| I17 | O último administrador não pode ser removido, inativado ou rebaixado. | TeamService |
| I18 | Conta excluída é bloqueada imediatamente e purgada após 30 dias. | AccountService + rotina |
| I19 | Um colaborador inativo pode ser reconvidado, reativando o mesmo registro. | InviteService |
| I20 | O administrador não ocupa vaga de colaborador. | SeatService |
| I21 | Negócio ganho/perdido é terminal no MVP; não volta a aberto por rota comum. | DealService |

## 9. Como visualizar e manter

Os diagramas deste documento são Mermaid puro. Para visualizá-los, use a extensão Mermaid do VS Code, o preview do GitHub ou cole o bloco em [mermaid.live](https://mermaid.live).

O diagrama exportado do MySQL está em:

- `docs/modelagem/bluebox_diagrama_mysql.pdf` (A3, paisagem);
- `docs/modelagem/bluebox_diagrama_mysql.svg` (vetorial, com todos os campos).

### 9.1 Diagrama EER do MySQL Workbench

O modelo EER oficial — 22 tabelas e 50 chaves estrangeiras — foi construído no **MySQL Workbench 8.0** por engenharia reversa do schema `bluebox` (`Database → Reverse Engineer`), organizado por domínios em oito colunas, sem tabelas sobrepostas:

- `docs/modelagem/bluebox_modelo.mwb` — modelo EER editável (fonte dos diagramas);
- `docs/modelagem/bluebox_diagrama_workbench.pdf` — exportação em página única (1118 × 783 pt);
- `docs/modelagem/bluebox_diagrama_workbench.svg` — exportação vetorial, com todas as colunas, tipos e FKs.

Para regerar os arquivos, abra o `.mwb` no Workbench e use `File → Export → Export as SVG...` ou `Export as Single Page PDF...`. Para refazer o modelo do zero, use `Database → Reverse Engineer`, conecte em `127.0.0.1:3306`, selecione o schema `bluebox` e mantenha “Place imported objects on a diagram” marcado; em seguida `Arrange → Autolayout`.

> **Observação:** o reverse engineering do Workbench 8 exige um servidor MySQL 8. Contra o MariaDB 10.4 do XAMPP o parser do Workbench aborta (`db.mysql.parser.grt.dll`) ao ler o schema. Nesse caso, importe `database/dump/bluebox_dump.sql` em um MySQL 8 local e aponte o Workbench para essa instância antes de gerar o diagrama.

O DDL executável é mantido em `database/database.sql` + `database/migrations/` e validado no XAMPP/MariaDB.
