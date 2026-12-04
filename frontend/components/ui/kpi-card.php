<?php

declare(strict_types=1);

/**
 * Card de KPI (server-side). O valor já deve chegar formatado ou "—".
 *
 * @var string $label
 * @var string $value
 * @var string $icon
 * @var string|null $hint
 * @var string|null $href
 * @var string|null $trend
 */
$label = is_string($label ?? null) ? $label : 'Indicador';
$value = is_string($value ?? null) ? $value : '—';
$icon = is_string($icon ?? null) ? $icon : 'chart';
$hint = is_string($hint ?? null) ? $hint : null;
$href = is_string($href ?? null) ? $href : null;
$trend = is_string($trend ?? null) ? $trend : null;

$tag = $href !== null ? 'a' : 'article';
$attributes = $href !== null ? ' href="' . e(url($href)) . '"' : '';
?>
<<?= $tag ?> class="kpi-card"<?= $attributes ?>>
    <span class="kpi-card__icon">
        <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
    </span>
    <span class="kpi-card__label"><?= e($label) ?></span>
    <span class="kpi-card__value"><?= e($value) ?></span>
    <?php if ($trend !== null): ?>
        <span class="kpi-card__trend"><?= e($trend) ?></span>
    <?php elseif ($hint !== null): ?>
        <span class="kpi-card__hint"><?= e($hint) ?></span>
    <?php endif; ?>
</<?= $tag ?>>
