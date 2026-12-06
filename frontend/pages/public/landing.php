<?php

declare(strict_types=1);

/** @var array<int, array{icon:string,title:string,text:string}> $highlights */
/** @var array{label:string,brands:array<int,string>} $proof */
/** @var array<int, array{icon:string,title:string,text:string,image:string,alt:string}> $features */
/** @var array<int, array{number:string,title:string,text:string}> $steps */
/** @var array<int, array{value:string,label:string,count:float,prefix:string,suffix:string,decimals:int}> $stats */
/** @var array{quote:string,name:string,role:string,initials:string} $testimonial */
/** @var array<int, array{question:string,answer:string,open:bool}> $faq */

$highlights = is_array($highlights ?? null) ? $highlights : [];
$proof = is_array($proof ?? null) ? $proof : ['label' => '', 'brands' => []];
$proofBrands = is_array($proof['brands'] ?? null) ? $proof['brands'] : [];
$features = is_array($features ?? null) ? $features : [];
$steps = is_array($steps ?? null) ? $steps : [];
$stats = is_array($stats ?? null) ? $stats : [];
$testimonial = is_array($testimonial ?? null) ? $testimonial : [];
$faq = is_array($faq ?? null) ? $faq : [];

$loginUrl = url('/login');
?>
<section class="lp-hero" aria-labelledby="hero-title">
    <div class="lp-container lp-hero__grid">
        <div class="lp-hero__copy" data-reveal>
            <span class="lp-badge">
                <span class="lp-badge__dot" aria-hidden="true"></span>
                CRM para gestão de serviços
            </span>

            <h1 class="lp-hero__title" id="hero-title">
                Bem-vindo ao <span class="lp-hero__accent">BlueBox</span>
            </h1>

            <p class="lp-hero__subtitle">
                Organize clientes, serviços e faturamento em um só lugar do primeiro
                contato ao pagamento, com clareza total.
            </p>

            <ul class="lp-highlights" aria-label="Destaques do produto">
                <?php foreach ($highlights as $highlight): ?>
                    <li class="lp-highlight">
                        <span class="lp-highlight__icon" aria-hidden="true">
                            <?php $icon = (string) $highlight['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                        </span>
                        <span class="lp-highlight__copy">
                            <strong class="lp-highlight__title"><?= e((string) $highlight['title']) ?></strong>
                            <span class="lp-highlight__text"><?= e((string) $highlight['text']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="lp-hero__actions">
                <a class="lp-btn lp-btn--primary" href="<?= e($loginUrl) ?>">
                    Começar agora
                    <span class="lp-btn__icon" aria-hidden="true">
                        <?php $icon = 'arrow-right'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    </span>
                </a>
                <a class="lp-btn lp-btn--secondary" href="<?= e($loginUrl) ?>">
                    <span class="lp-btn__icon" aria-hidden="true">
                        <?php $icon = 'play'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    </span>
                    Entrar
                </a>
            </div>
        </div>

        <div class="lp-hero__visual">
            <?php require BASE_PATH . '/frontend/components/landing/hero-visual.php'; ?>
        </div>
    </div>
</section>

<section class="lp-proof" aria-label="Empresas que usam o BlueBox">
    <div class="lp-container lp-proof__inner" data-reveal>
        <p class="lp-proof__label"><?= e((string) $proof['label']) ?></p>
        <ul class="lp-proof__brands">
            <?php foreach ($proofBrands as $brand): ?>
                <li class="lp-proof__brand"><?= e((string) $brand) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="lp-resources" id="recursos" aria-labelledby="recursos-title">
    <div class="lp-container">
        <header class="lp-section-head" data-reveal>
            <p class="lp-eyebrow">Recursos</p>
            <h2 class="lp-section-head__title lp-section-head__title--lg" id="recursos-title">
                Tudo o que seu CRM precisa
            </h2>
            <p class="lp-section-head__text">
                Do primeiro contato ao pagamento cada etapa em um só lugar.
            </p>
        </header>

        <div class="lp-cards">
            <?php foreach ($features as $feature): ?>
                <?php require BASE_PATH . '/frontend/components/landing/feature-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="lp-steps" id="como-funciona" aria-labelledby="passos-title">
    <div class="lp-container">
        <header class="lp-section-head lp-section-head--left" data-reveal>
            <h2 class="lp-section-head__title" id="passos-title">
                Do primeiro contato ao fechamento
            </h2>
            <p class="lp-section-head__text">
                Três passos para organizar sua operação comercial.
            </p>
        </header>

        <ol class="lp-steps__list">
            <?php foreach ($steps as $index => $step): ?>
                <li class="lp-step" data-reveal style="--lp-delay: <?= (int) $index * 90 ?>ms">
                    <span class="lp-step__line" aria-hidden="true"></span>
                    <span class="lp-step__number"><?= e((string) $step['number']) ?></span>
                    <h3 class="lp-step__title"><?= e((string) $step['title']) ?></h3>
                    <p class="lp-step__text"><?= e((string) $step['text']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="lp-numbers" id="numeros" aria-labelledby="numeros-title">
    <div class="lp-container">
        <div class="lp-numbers__panel" data-reveal>
            <span class="lp-numbers__orb lp-numbers__orb--one" aria-hidden="true"></span>
            <span class="lp-numbers__orb lp-numbers__orb--two" aria-hidden="true"></span>

            <div class="lp-numbers__intro">
                <h2 class="lp-numbers__title" id="numeros-title">
                    Números de quem vende com o BlueBox
                </h2>
                <p class="lp-numbers__text">Média dos últimos 12 meses em contas ativas.</p>
            </div>

            <ul class="lp-numbers__list">
                <?php foreach ($stats as $stat): ?>
                    <li class="lp-stat">
                        <strong
                            class="lp-stat__value"
                            data-counter
                            data-target="<?= e((string) $stat['count']) ?>"
                            data-prefix="<?= e((string) $stat['prefix']) ?>"
                            data-suffix="<?= e((string) $stat['suffix']) ?>"
                            data-decimals="<?= (int) $stat['decimals'] ?>"
                        ><?= e((string) $stat['value']) ?></strong>
                        <span class="lp-stat__label"><?= e((string) $stat['label']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<section class="lp-testimonial" id="depoimento" aria-label="Depoimento de cliente">
    <div class="lp-container">
        <figure class="lp-quote" data-reveal>
            <span class="lp-quote__bar" aria-hidden="true"></span>
            <blockquote class="lp-quote__text">
                <p>“<?= e((string) ($testimonial['quote'] ?? '')) ?>”</p>
            </blockquote>
            <figcaption class="lp-quote__author">
                <span class="lp-quote__avatar" aria-hidden="true">
                    <?= e((string) ($testimonial['initials'] ?? '')) ?>
                </span>
                <span class="lp-quote__meta">
                    <strong class="lp-quote__name"><?= e((string) ($testimonial['name'] ?? '')) ?></strong>
                    <span class="lp-quote__role"><?= e((string) ($testimonial['role'] ?? '')) ?></span>
                </span>
            </figcaption>
        </figure>
    </div>
</section>

<section class="lp-faq" id="faq" aria-labelledby="faq-title">
    <div class="lp-container">
        <header class="lp-section-head lp-section-head--left" data-reveal>
            <h2 class="lp-section-head__title" id="faq-title">Perguntas frequentes</h2>
        </header>

        <div class="lp-faq__list">
            <?php foreach ($faq as $index => $item): ?>
                <?php require BASE_PATH . '/frontend/components/landing/faq-item.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="lp-cta" id="comecar" aria-labelledby="cta-title">
    <div class="lp-container">
        <div class="lp-cta__panel" data-reveal>
            <span class="lp-cta__orb lp-cta__orb--one" aria-hidden="true"></span>
            <span class="lp-cta__orb lp-cta__orb--two" aria-hidden="true"></span>

            <h2 class="lp-cta__title" id="cta-title">Comece a organizar seu comercial hoje</h2>
            <p class="lp-cta__text">14 dias grátis, sem cartão de crédito. Cancele quando quiser.</p>

            <div class="lp-cta__actions">
                <a class="lp-btn lp-btn--white" href="<?= e($loginUrl) ?>">Criar conta grátis</a>
                <a class="lp-btn lp-btn--ghost" href="#" data-soon="true">Falar com vendas</a>
            </div>
        </div>
    </div>
</section>
