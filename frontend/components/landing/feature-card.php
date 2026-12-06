<?php

declare(strict_types=1);

/** @var array<string, string> $feature */
?>
<article class="lp-card" data-reveal>
    <div class="lp-card__top">
        <span class="lp-card__icon">
            <?php $icon = (string) $feature['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
        </span>
        <h3 class="lp-card__title"><?= e((string) $feature['title']) ?></h3>
        <p class="lp-card__text"><?= e((string) $feature['text']) ?></p>
    </div>
    <div class="lp-card__print">
        <img
            src="<?= e(asset((string) $feature['image'])) ?>"
            alt="<?= e((string) $feature['alt']) ?>"
            width="368"
            height="180"
            loading="lazy"
            decoding="async"
        >
    </div>
</article>
