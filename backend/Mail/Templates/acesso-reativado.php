<?php /** @var string $nome */ ?>
<?php /** @var string $empresa */ ?>
<?php /** @var string $url */ ?>
<?= $nome !== '' ? 'Olá, ' . $nome . '!' : 'Olá!' ?>

Seu acesso ao Blue Box<?= $empresa !== '' ? ' da empresa ' . $empresa : '' ?> foi reativado.

Você continua com a mesma senha de antes. Para entrar, acesse:
<?= (string) $url ?>

Se você não reconhece esta reativação, fale com o administrador da equipe.

Equipe Blue Box
