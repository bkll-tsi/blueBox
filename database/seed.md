# Inicialização do banco — `bin/init-db.php`

Este script executa, em ordem:

1. `database/database.sql` (schema base).
2. As migrations de `database/migrations/`.
3. Opcionalmente os seeds:
   - `database/seeds/seed-demo.sql` + arquivos de demonstração;
   - `database/seeds/task-20-painel-testes.sql`.

Ele **não roda automaticamente** ao iniciar o projeto. É um comando manual de CLI.

## Onde e como executar

1. Abra o **XAMPP Control Panel** e inicie o **MySQL**. O Apache não é necessário para este script.
2. Abra um terminal no VS Code (`Terminal → New Terminal`) ou o **PowerShell**.
3. Entre na pasta do projeto:

```powershell
cd C:\xampp\htdocs\blueBox
```

4. Execute o script com o caminho completo do PHP do XAMPP:

```powershell
C:\xampp\php\php.exe bin\init-db.php --help
```

Para apenas conferir o que seria feito, sem alterar o banco:

```powershell
C:\xampp\php\php.exe bin\init-db.php --dry-run
```

Para executar de verdade:

```powershell
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-all
```

> O `C:\xampp\php\php.exe` é necessário porque o `php` não está no PATH deste Windows.
> Se um dia você adicionar o PHP ao PATH, pode usar apenas `php bin/init-db.php`.
> Não é necessário abrir o phpMyAdmin para executar o script.

## Pré-requisitos

- PHP CLI disponível (`C:\xampp\php\php.exe`).
- MySQL/MariaDB do XAMPP ativo.
- Credenciais configuradas em `backend/Config/config.local.php`.
- Executar somente em desenvolvimento.

## Comandos principais

> Nos exemplos abaixo, `php` significa `C:\xampp\php\php.exe` neste ambiente.

### Banco novo com schema + migrations

```bash
php bin/init-db.php --fresh
```

O script pergunta confirmação antes de apagar o banco. Para pular a pergunta:

```bash
php bin/init-db.php --fresh --force
```

### Banco novo + seed de demonstração

Cria as contas 1, 2 e 3 e gera o PDF/DOCX:

```bash
php bin/init-db.php --fresh --force --with-demo
```

### Banco novo + massa do painel (task-20)

Cria as contas 9001 a 9006:

```bash
php bin/init-db.php --fresh --force --with-painel
```

### Banco novo + os dois seeds

```bash
php bin/init-db.php --fresh --force --with-all
```

### Banco já existente

Aplica somente migrations pendentes:

```bash
php bin/init-db.php
```

Se o banco já tem as tabelas das migrations mas ainda não tem a tabela de
controle `schema_migrations`, rode uma vez:

```bash
php bin/init-db.php --baseline
```

O `--baseline` apenas registra as migrations atuais como aplicadas; não executa
o SQL delas. Use quando o banco já está migrado.

### Conferir sem alterar

```bash
php bin/init-db.php --dry-run
php bin/init-db.php --dry-run --with-all
```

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

## Exemplo no XAMPP sem PHP no PATH

```powershell
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-all
```
