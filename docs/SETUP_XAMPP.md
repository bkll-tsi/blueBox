# Setup com XAMPP

> Este documento orienta a execução local do projeto com Apache, PHP, MySQL e phpMyAdmin.

## Para que serve

Use este guia quando for configurar o ambiente local pela primeira vez ou quando outra pessoa da equipe precisar reproduzir a aplicação.

## 1. Instalação

Instale o XAMPP e confirme que o **Apache** e o **MySQL** conseguem iniciar normalmente.

## 2. Local do projeto

No Windows, mantenha o repositório dentro de:

```text
C:\xampp\htdocs\
```

Exemplo:

```text
C:\xampp\htdocs\blueBox\
```

## 3. Abrindo o projeto

Com Apache ativo:

```text
http://localhost/blueBox/
```

## 4. phpMyAdmin

Com MySQL ativo:

```text
http://localhost/phpmyadmin
```

Importe `database/database.sql` no phpMyAdmin. O script cria o banco `bluebox` (utf8mb4) e as tabelas do projeto.

## 5. Configuração local e credenciais

Copie:

```text
backend/Config/config.local.example.php
```

para:

```text
backend/Config/config.local.php
```

Depois ajuste a URL, o banco e o driver de e-mail de acordo com o ambiente local.

### O que é versionado

- `backend/Config/config.local.example.php` — modelo sem valores reais, versionado.
- `backend/Config/app.php`, `database.php` e `mail.php` — padrões versionados, sem segredos.
- `backend/Config/config.local.php` — **não versionado**. É o único arquivo com credenciais e deve existir apenas na máquina de cada pessoa.

### Regras de segurança

- Nunca remova `backend/Config/config.local.php` do `.gitignore` e nunca use `git add -f` nele.
- Antes de commitar, confirme que o arquivo está protegido:

```bash
git check-ignore -v backend/Config/config.local.php
```

- Se uma credencial vazar (commit, print, mensagem), troque a senha imediatamente. No Gmail, revogue a senha de app e gere outra.
- Em produção, prefira variáveis de ambiente a criar o `config.local.php`. O bootstrap lê `BLUEBOX_APP_URL`, `BLUEBOX_DB_*`, `BLUEBOX_MAIL_*` e `BLUEBOX_SMTP_*` via `getenv()`, então os valores podem ser definidos no Apache (`SetEnv`) ou no painel da hospedagem.
- Logs de aplicação e de e-mail (`storage/logs/*.log`) também não são versionados; eles podem conter códigos de confirmação.
