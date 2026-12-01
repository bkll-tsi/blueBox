<?php /** @var string $nome */ ?>
<?php /** @var string $empresa */ ?>
<?php /** @var string $url */ ?>
<?php /** @var int $expira_horas */ ?>
<?= $nome !== '' ? 'Olá, ' . $nome . '!' : 'Olá!' ?>

<?= (string) $empresa ?> convidou você para fazer parte da equipe no Blue Box.

Para aceitar o convite e criar seu acesso, abra o link abaixo:
<?= (string) $url ?>

Este link é válido por <?= (int) $expira_horas ?> horas e pode ser usado uma única vez.

Se você não esperava este convite, ignore esta mensagem.

Equipe Blue Box
