<?php

declare(strict_types=1);

/** @var array{question:string,answer:string,open:bool} $item */
/** @var int $index */

$itemId = 'faq-item-' . (int) $index;
$isOpen = !empty($item['open']);
?>
<div class="lp-faq__item<?= $isOpen ? ' is-open' : '' ?>" data-faq-item>
    <h3 class="lp-faq__heading">
        <button
            class="lp-faq__trigger"
            type="button"
            id="<?= e($itemId) ?>-button"
            aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
            aria-controls="<?= e($itemId) ?>-panel"
            data-faq-trigger
        >
            <span class="lp-faq__question"><?= e((string) $item['question']) ?></span>
            <span class="lp-faq__icon" aria-hidden="true">
                <span class="lp-faq__bar"></span>
                <span class="lp-faq__bar lp-faq__bar--vertical"></span>
            </span>
        </button>
    </h3>
    <div
        class="lp-faq__panel"
        id="<?= e($itemId) ?>-panel"
        role="region"
        aria-labelledby="<?= e($itemId) ?>-button"
        aria-hidden="<?= $isOpen ? 'false' : 'true' ?>"
        data-faq-panel
    >
        <div class="lp-faq__panel-inner">
            <p class="lp-faq__answer"><?= e((string) $item['answer']) ?></p>
        </div>
    </div>
</div>
