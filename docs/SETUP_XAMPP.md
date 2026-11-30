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

## 5. Configuração local

Copie:

```text
backend/Config/config.local.example.php
```

para:

```text
backend/Config/config.local.php
```

Depois ajuste a URL, o banco e o driver de e-mail de acordo com o ambiente local.

`config.local.php` não deverá ser enviado ao GitHub: ele está no `.gitignore` e é o único arquivo que guarda credenciais. Os valores padrão de `backend/Config/app.php`, `backend/Config/database.php` e `backend/Config/mail.php` são versionados e não contêm segredos.
