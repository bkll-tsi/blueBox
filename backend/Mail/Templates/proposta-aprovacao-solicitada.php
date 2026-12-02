<?php
/** @var string $destinatario_nome */
/** @var string $solicitante_nome */
/** @var string $negocio_titulo */
/** @var string $cliente_nome */
/** @var string $descricao */
/** @var string|null $condicao_pagamento */
/** @var string|null $valor */
/** @var string $url */
?>
Olá, <?= (string) $destinatario_nome ?>!

<?= (string) $solicitante_nome ?> solicitou sua aprovação para uma proposta comercial.

Negócio: <?= (string) $negocio_titulo ?><?= $cliente_nome !== '' ? ' · ' . (string) $cliente_nome : '' ?>

Descrição:
<?= (string) $descricao ?>

<?php if ($condicao_pagamento !== null && $condicao_pagamento !== ''): ?>
Condição de pagamento: <?= (string) $condicao_pagamento ?>

<?php endif; ?>
<?php if ($valor !== null && $valor !== ''): ?>
Valor: <?= (string) $valor ?>

<?php endif; ?>
Acesse o painel para aprovar ou recusar a solicitação:
<?= (string) $url ?>

Equipe Blue Box
