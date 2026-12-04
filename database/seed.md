# Inicialização do banco — `bin/init-db.php`

Este script executa, em ordem:

1. `database/database.sql` (schema base).
2. As migrations de `database/migrations/`.
3. Opcionalmente os seeds:
   - `database/seeds/seed-demo.sql` + arquivos de demonstração;
   - `database/seeds/task-20-painel-testes.sql`.

Ele **não roda automaticamente** ao iniciar o projeto. É um comando manual de CLI.

## Antes de começar

1. Abra o **XAMPP Control Panel** e inicie o **MySQL**. O Apache não é necessário para este script.
2. Abra um terminal no VS Code (`Terminal → New Terminal`).
3. Confira qual shell está ativo:
   - **PowerShell:** o prompt começa com `PS`.
   - **Git Bash:** o prompt contém `MINGW64` e usa caminhos como `/c/xampp/...`.

> O PHP do XAMPP fica em `C:\xampp\php\php.exe`.
> No Git Bash, o mesmo caminho é `/c/xampp/php/php.exe`.
> Como o `php` pode não estar no `PATH`, os exemplos abaixo usam o caminho completo.
>
> Não execute `bin/init-db.php` sozinho. Ele precisa ser chamado pelo `php.exe`.

## PowerShell

Entre na pasta do projeto:

```powershell
cd C:\xampp\htdocs\blueBox
```

### Comandos

```powershell
# Ajuda
C:\xampp\php\php.exe bin\init-db.php --help

# Conferir sem alterar
C:\xampp\php\php.exe bin\init-db.php --dry-run
C:\xampp\php\php.exe bin\init-db.php --dry-run --with-all

# Banco novo + schema + migrations
C:\xampp\php\php.exe bin\init-db.php --fresh
C:\xampp\php\php.exe bin\init-db.php --fresh --force

# Banco novo + seed de demonstração (contas 1–3 + arquivos)
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-demo

# Banco novo + massa do painel (contas 9001–9006)
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-painel

# Banco novo + os dois seeds
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-all

# Banco já existente: aplica somente migrations pendentes
C:\xampp\php\php.exe bin\init-db.php

# Banco já migrado, mas sem a tabela schema_migrations
C:\xampp\php\php.exe bin\init-db.php --baseline
```

Opcionalmente, adicione o PHP ao `PATH` desta sessão:

```powershell
$env:Path += ";C:\xampp\php"
php bin\init-db.php --help
```

## Git Bash

Entre na pasta do projeto:

```bash
cd /c/xampp/htdocs/blueBox
```

### Comandos

```bash
# Ajuda
/c/xampp/php/php.exe bin/init-db.php --help

# Conferir sem alterar
/c/xampp/php/php.exe bin/init-db.php --dry-run
/c/xampp/php/php.exe bin/init-db.php --dry-run --with-all

# Banco novo + schema + migrations
/c/xampp/php/php.exe bin/init-db.php --fresh
/c/xampp/php/php.exe bin/init-db.php --fresh --force

# Banco novo + seed de demonstração (contas 1–3 + arquivos)
/c/xampp/php/php.exe bin/init-db.php --fresh --force --with-demo

# Banco novo + massa do painel (contas 9001–9006)
/c/xampp/php/php.exe bin/init-db.php --fresh --force --with-painel

# Banco novo + os dois seeds
/c/xampp/php/php.exe bin/init-db.php --fresh --force --with-all

# Banco já existente: aplica somente migrations pendentes
/c/xampp/php/php.exe bin/init-db.php

# Banco já migrado, mas sem a tabela schema_migrations
/c/xampp/php/php.exe bin/init-db.php --baseline
```

Opcionalmente, adicione o PHP ao `PATH` desta sessão:

```bash
export PATH="/c/xampp/php:$PATH"
php bin/init-db.php --help
```

## Pré-requisitos

- PHP CLI disponível (`C:\xampp\php\php.exe` ou `/c/xampp/php/php.exe`).
- MySQL/MariaDB do XAMPP ativo.
- Credenciais configuradas em `backend/Config/config.local.php`.
- Executar somente em desenvolvimento.

## Opções

| Opção | Efeito |
| --- | --- |
| `--fresh` | Apaga e recria o banco configurado. |
| `--baseline` | Marca as migrations atuais como aplicadas sem executá-las. |
| `--with-demo` | Roda o seed de demonstração (contas 1–3 + arquivos). |
| `--with-painel` | Roda a massa do painel (contas 9001–9006). |
| `--with-all` | Roda os dois seeds. |
| `--dry-run` | Mostra o plano sem alterar o banco. |
| `--force` | Confirma `--fresh` sem prompt e sobrescreve arquivos do seed-demo. |
| `--help` | Mostra a ajuda. |

## Como funciona o controle de migrations

O script cria a tabela:

```text
schema_migrations
```

Cada migration executada com sucesso é registrada nela. Nas próximas execuções,
somente arquivos ainda não registrados são aplicados. Isso evita rodar de novo
migrations não idempotentes, como `task-18-ganho-perda-execucao.sql`.

## Segurança e cuidados

- `--fresh` apaga o banco configurado. Use apenas em desenvolvimento.
- Os seeds são destrutivos para suas contas de teste:
  - demo: contas 1–3;
  - painel: contas 9001–9006.
- O script bloqueia execução se `APP_ENV`/`BLUEBOX_ENV`/`app.env` for `production`.
- O `database.sql` contém `CREATE DATABASE bluebox`; o script substitui pelo nome
  do banco configurado em `config.local.php`.
- Não é necessário abrir o phpMyAdmin para executar o script.
