<?php

declare(strict_types=1);

/** @var string $content */
/** @var string $pageTitle */
/** @var string $metaDescription */
/** @var array<int, array{label:string,href:string}> $nav */
/** @var array<string, mixed> $footer */

$title = isset($pageTitle) ? (string) $pageTitle : 'BlueBox — CRM para gestão de serviços';
$description = isset($metaDescription) ? (string) $metaDescription : 'Organize clientes, serviços e faturamento em um só lugar.';
$nav = is_array($nav ?? null) ? $nav : [];
$footer = is_array($footer ?? null) ? $footer : [];
$footerColumns = is_array($footer['columns'] ?? null) ? $footer['columns'] : [];
$footerTagline = (string) ($footer['tagline'] ?? 'CRM para quem vende serviços.');
$ogImage = absolute_url('frontend/assets/images/mascote/logo.png');
$loginUrl = url('/login');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#4E55B9">
    <title><?= e($title) ?></title>

    <link rel="canonical" href="<?= e(absolute_url('/')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('images/mascote/logo.png')) ?>">
    <link rel="preload" href="<?= e(asset('fonts/inter-var.woff2')) ?>" as="font" type="font/woff2" crossorigin>

    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="BlueBox">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e(absolute_url('/')) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($title) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">

    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/landing.css')) ?>">
    <script src="<?= e(asset('js/landing-boot.js')) ?>"></script>
</head>
<body class="lp-body" id="topo">
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

<header class="lp-header" data-landing-header>
    <div class="lp-container lp-header__inner">
        <a class="lp-brand" href="<?= e(url('/')) ?>" aria-label="BLUE BOX — página inicial">
            <img
                class="lp-brand__mark"
                src="<?= e(asset('images/mascote/logo.png')) ?>"
                alt=""
                width="44"
                height="44"
            >
            <span class="lp-brand__wordmark" aria-hidden="true">
                <span>BLUE</span>
                <span>BOX</span>
            </span>
        </a>

        <button
            class="lp-nav-toggle"
            type="button"
            aria-controls="lp-nav"
            aria-expanded="false"
            data-nav-toggle
        >
            <span class="lp-nav-toggle__bars" aria-hidden="true"></span>
            <span class="sr-only">Abrir menu</span>
        </button>

        <nav class="lp-nav" id="lp-nav" aria-label="Navegação da landing page" data-nav>
            <?php foreach ($nav as $item): ?>
                <a class="lp-nav__link" href="<?= e(url((string) $item['href'])) ?>">
                    <?= e((string) $item['label']) ?>
                </a>
            <?php endforeach; ?>

            <div class="lp-nav__actions">
                <a class="lp-nav__login" href="<?= e($loginUrl) ?>">Entrar</a>
                <a class="lp-btn lp-btn--primary lp-btn--sm" href="<?= e($loginUrl) ?>">
                    Começar agora
                    <?php $icon = 'arrow-right'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                </a>
            </div>
        </nav>
    </div>
</header>

<main id="conteudo">
    <?= $content ?>
</main>

<footer class="lp-footer" id="rodape">
    <div class="lp-container">
        <div class="lp-footer__top">
            <div class="lp-footer__brand">
                <a class="lp-brand lp-brand--footer" href="<?= e(url('/')) ?>" aria-label="BLUE BOX — página inicial">
                    <img
                        class="lp-brand__mark"
                        src="<?= e(asset('images/mascote/logo.png')) ?>"
                        alt=""
                        width="40"
                        height="40"
                    >
                    <span class="lp-brand__wordmark" aria-hidden="true">
                        <span>BLUE</span>
                        <span>BOX</span>
                    </span>
                </a>
                <p class="lp-footer__tagline"><?= e($footerTagline) ?></p>
            </div>

            <nav class="lp-footer__cols" aria-label="Links do rodapé">
                <?php foreach ($footerColumns as $column): ?>
                    <div class="lp-footer__col">
                        <h2 class="lp-footer__title"><?= e((string) $column['title']) ?></h2>
                        <ul class="lp-footer__list">
                            <?php foreach ((array) $column['links'] as $link): ?>
                                <?php $soon = !empty($link['soon']); ?>
                                <li>
                                    <a
                                        class="lp-footer__link"
                                        href="<?= e(url((string) $link['href'])) ?>"
                                        <?= $soon ? 'data-soon="true"' : '' ?>
                                    ><?= e((string) $link['label']) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="lp-footer__bottom">
            <p>© 2026 BlueBox. Todos os direitos reservados.</p>
            <p>Feito para quem vende serviços</p>
        </div>
    </div>
</footer>

<div class="lp-toast" data-toast role="status" aria-live="polite"></div>

<script type="module" src="<?= e(asset('js/modules/landing.js')) ?>"></script>
</body>
</html>
