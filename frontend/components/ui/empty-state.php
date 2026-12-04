<?php

declare(strict_types=1);

/**
 * Estado vazio padrão: ícone, título, descrição e CTA opcional.
 *
 * @var string $title
 * @var string $description
 * @var string $icon
 * @var string|null $ctaLabel
 * @var string|null $ctaUrl
 * @var string|null $ctaHint
 */
$title = is_string($title ?? null) ? $title : 'Nada por aqui ainda';
$description = is_string($description ?? null) ? $description : '';
$icon = is_string($icon ?? null) ? $icon : 'spark';
$ctaLabel = is_string($ctaLabel ?? null) ? $ctaLabel : null;
$ctaUrl = is_string($ctaUrl ?? null) ? $ctaUrl : null;
$ctaHint = is_string($ctaHint ?? null) ? $ctaHint : null;
?>
<div class="empty-state">
    <span class="empty-state__icon">
        <?php require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
    </span>
    <h3 class="empty-state__title"><?= e($title) ?></h3>
    <?php if ($description !== ''): ?>
        <p class="empty-state__text"><?= e($description) ?></p>
    <?php endif; ?>
    <?php if ($ctaLabel !== null && $ctaUrl !== null): ?>
        <a class="btn btn--ghost empty-state__cta" href="<?= e(url($ctaUrl)) ?>"><?= e($ctaLabel) ?></a>
    <?php elseif ($ctaLabel !== null && $ctaHint !== null): ?>
        <span class="btn btn--ghost empty-state__cta is-disabled" aria-disabled="true" title="<?= e($ctaHint) ?>"><?= e($ctaLabel) ?></span>
    <?php endif; ?>
</div>
