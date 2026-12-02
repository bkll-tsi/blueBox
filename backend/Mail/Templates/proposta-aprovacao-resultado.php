<?php
/** @var string $nome */
/** @var string $status */
/** @var string $negocio_titulo */
/** @var string $cliente_nome */
/** @var string|null $motivo */
/** @var string $url */
?>
Olá, <?= (string) $nome ?>!

Sua solicitação de aprovação da proposta foi atualizada.

Status: <?= (string) $status ?>

Negócio: <?= (string) $negocio_titulo ?><?= $cliente_nome !== '' ? ' · ' . (string) $cliente_nome : '' ?>

<?php if ($motivo !== null && $motivo !== ''): ?>
Motivo da recusa: <?= (string) $motivo ?>

<?php endif; ?>
Abra a proposta no funil para consultar os detalhes:
<?= (string) $url ?>

Equipe Blue Box
