# Banco de Dados

Estrutura MySQL/MariaDB do Blue Box, versionada nesta pasta. O banco é **multi-tenant por conta**: as entidades de negócio carregam `conta_id` e cada empresa acessa somente os próprios dados.

## Tecnologia e convenções

- **MySQL 8 / MariaDB 10.4+** (XAMPP), engine **InnoDB** e charset **utf8mb4**.
- Fuso horário da aplicação: `-03:00` (America/Sao_Paulo).
- Chaves primárias `BIGINT UNSIGNED AUTO_INCREMENT`.
- Chaves estrangeiras com `ON UPDATE CASCADE` e ação de exclusão adequada ao histórico (`RESTRICT`, `CASCADE` ou `SET NULL`).
- Exclusão lógica por `excluido_em` nas entidades que precisam preservar histórico.
- Valores monetários em `DECIMAL(12,2)`; os models convertem para centavos na aplicação.

## Estrutura da pasta

```text
database/
├── database.sql          → schema base (contas, usuários e autenticação)
├── migrations/           → evolução incremental do schema
├── seeds/                → massas de teste e demonstração
├── queries/              → consultas DQL de relatórios
├── dump/                 → dump lógico completo do banco
└── README.md             → este guia
```

### `database.sql`

Cria o banco `bluebox` e as tabelas base:

| Tabela | Papel |
| --- | --- |
| `contas` | Empresa/titular, porte, ramo, status e trial |
| `usuarios` | Administrador e colaboradores, permissões e hash de senha |
| `confirmacao_email` | Códigos de confirmação de e-mail |
| `recuperacao_senha` | Códigos de recuperação de senha |
| `remember_tokens` | Tokens de "lembrar de mim" |
| `rate_limits` | Controle de tentativas por janela |

> Importar apenas o `database.sql` **não** cria a estrutura completa da aplicação. As demais tabelas estão nas migrations.

### `migrations/`

Evoluções incrementais aplicadas em ordem alfabética pelo nome do arquivo. As migrations atuais cobrem:

| Grupo | Tabelas/objetos |
| --- | --- |
| Equipe | `convites`, `porte_historico` |
| CRM | `clientes`, `servicos` |
| Funil | `negocios`, `negocio_historico`, `negocio_comentarios`, `motivos_perda` |
| Negócio | `tarefas`, `documentos`, `propostas`, `interacoes`, `negocio_pessoas` |
| Execução e painel | `execucoes_servico`, índices de relatórios |
| Conta e segurança | `remember_tokens`, ajuste de `ramo_atividade`, `notificacoes` |

O controle de quais migrations já foram executadas fica na tabela `schema_migrations`, criada automaticamente pelo script de inicialização.

### `seeds/`

Massas opcionais, **somente para desenvolvimento**:

- `seed-demo.sql` + `bin/seed-demo.php`: contas 1–3, com clientes, negócios, tarefas, documentos e demais dados fictícios;
- `task-20-painel-testes.sql`: massa do painel para as contas 9001–9006.

Os seeds são destrutivos para as contas de teste utilizadas. Credenciais e detalhes estão em `seeds/seed-demo.md`.

### `queries/`

Consultas **DQL** somente leitura para relatórios e conferência:

- `dql-relatorios.sql`: funil por etapa, faturamento mensal, conversão, ranking, motivos de perda, origem, clientes, serviços, agenda, equipe/vagas, propostas, documentos, notificações e negócios atrasados.

Execute com:

```powershell
Get-Content database\queries\dql-relatorios.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 bluebox
```

As consultas usam `@conta_id`, `@inicio` e `@fim`; ajuste no início do arquivo.

### `dump/`

- `bluebox_dump.sql`: dump lógico completo (schema + dados) gerado com `mysqldump`, incluindo `CREATE DATABASE`, tabelas, FKs, dados e `schema_migrations`.

Restauração em ambiente de teste:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < database\dump\bluebox_dump.sql
```

> O dump contém `DROP TABLE` e recria o banco `bluebox`; use apenas em ambiente local/homologação. Os dados são fictícios do seed.

## Como criar e atualizar o banco

O caminho oficial é o script de CLI `bin/init-db.php`, que executa o schema base e as migrations pendentes:

```powershell
# Ajuda
C:\xampp\php\php.exe bin\init-db.php --help

# Conferir o plano sem alterar nada
C:\xampp\php\php.exe bin\init-db.php --dry-run

# Recriar o banco do zero e aplicar schema + migrations
C:\xampp\php\php.exe bin\init-db.php --fresh --force

# Aplicar somente migrations pendentes
C:\xampp\php\php.exe bin\init-db.php

# Recriar com seed de demonstração
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-demo
```

No Git Bash, use `/c/xampp/php/php.exe bin/init-db.php ...`. O guia completo está em `database/seed.md`.

### Alternativa pelo phpMyAdmin

Para inspecionar ou importar manualmente:

1. Inicie o MySQL no XAMPP e abra `http://localhost/phpmyadmin`;
2. Importe `database/database.sql` (schema base);
3. Importe os arquivos de `database/migrations/` em ordem alfabética;
4. Registre manualmente as migrations em `schema_migrations` **ou** prefira o `bin/init-db.php`, que faz isso automaticamente.

> O script é bloqueado quando `APP_ENV`/`BLUEBOX_ENV`/`app.env` está como `production`.

## Regras para evolução

- **Nunca altere uma migration já aplicada.** Crie um novo arquivo em `migrations/` com a mudança.
- Use nomes no padrão `task-NN-descricao-curta.sql`, em snake_case.
- Escreva migrations idempotentes sempre que possível (`CREATE TABLE IF NOT EXISTS`, verificação de índice/coluna antes de alterar).
- Não apague dados em migrations; mudanças destrutivas exigem script separado e aviso explícito.
- Toda nova tabela de negócio deve ter `conta_id` e chave estrangeira para `contas`.
- Mantenha índices para as consultas de listagem, filtros e relatórios.
- Atualize este README e `docs/MODELAGEM_BANCO.md` quando a estrutura mudar.
- Teste a criação em uma base vazia antes de abrir o Pull Request.

## Dados e segurança

- **Não** versione dados pessoais reais.
- **Não** adicione senhas em texto puro: a aplicação grava apenas hash (`senha_hash`).
- Seeds usam dados fictícios e domínio `.test`; o hash de senha do seed é público de propósito e não deve ser usado em produção.
- Os arquivos de upload ficam em `storage/uploads/` (fora do docroot e não versionados); o banco guarda apenas os metadados.
- A pasta `database/` é protegida por `.htaccess` (`Require all denied`); não remova essa proteção ao publicar o projeto.
- Faça backup antes de executar `--fresh` ou qualquer seed.
