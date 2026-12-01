<?php /** @var string $nome */ ?>
<?php /** @var string $codigo */ ?>
<?php /** @var int $expira_minutos */ ?>
Olá, <?= (string) $nome ?>!

Recebemos uma solicitação para redefinir a senha da sua conta no Blue Box.

Seu código de recuperação é: <?= (string) $codigo ?>

Ele é válido por <?= (int) $expira_minutos ?> minutos e pode ser usado uma única vez.

Se você não solicitou a recuperação, ignore esta mensagem. Sua senha permanece a mesma.

Equipe Blue Box
