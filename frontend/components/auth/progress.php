<?php

declare(strict_types=1);

/** @var int $step */
$step = max(1, min(3, (int) ($step ?? 1)));
?>
<div class="signup-progress">
    <div class="signup-progress__meta">
        <span class="signup-progress__eyebrow">CADASTRO</span>
        <span class="signup-progress__step">Etapa <?= $step ?> de 3</span>
    </div>
    <div
        class="signup-progress__bars"
        role="progressbar"
        aria-valuemin="1"
        aria-valuemax="3"
        aria-valuenow="<?= $step ?>"
        aria-label="Etapa <?= $step ?> de 3"
    >
        <?php for ($i = 1; $i <= 3; $i++): ?>
            <span class="signup-progress__bar<?= $i <= $step ? ' is-active' : '' ?>"></span>
        <?php endfor; ?>
    </div>
</div>
