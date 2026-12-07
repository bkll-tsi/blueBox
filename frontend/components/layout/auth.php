<?php

declare(strict_types=1);

use App\Support\Flash;

/** @var string $content */
/** @var string $pageTitle */
$flashMessages = Flash::get();
$title = isset($pageTitle) ? (string) $pageTitle : 'Blue Box';
$authVariant = isset($authVariant) ? (string) $authVariant : '';
$authCardClass = $authVariant === 'signup'
    ? ' auth-card signup-card signup-step-' . (int) ($step ?? 0) . ((int) ($step ?? 0) === 1 ? ' signup-card--wide' : '')
    : ' auth-card';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Blue Box — CRM para prestadores de serviço.">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php if ($authVariant === 'login'): ?>
        <link rel="stylesheet" href="<?= e(asset('css/login.css')) ?>">
    <?php elseif ($authVariant === 'signup'): ?>
        <link rel="stylesheet" href="<?= e(asset('css/signup.css')) ?>">
        <!-- Componentes de senha compartilhados com a recuperação de senha -->
        <link rel="stylesheet" href="<?= e(asset('css/password-recovery.css')) ?>">
    <?php elseif ($authVariant === 'password'): ?>
        <link rel="stylesheet" href="<?= e(asset('css/password-recovery.css')) ?>">
    <?php endif; ?>
</head>
<body class="auth-page<?= $authVariant !== '' ? ' auth-page--' . e($authVariant) : '' ?>">
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

<main id="conteudo" class="auth-shell">
    <a class="auth-brand" href="<?= e(url('/cadastro/responsavel')) ?>" aria-label="Blue Box — início do cadastro">
        <span class="auth-brand__mark" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="6" width="26" height="20" rx="4" stroke="currentColor" stroke-width="2.4"/>
                <path d="M3 12H29" stroke="currentColor" stroke-width="2.4"/>
                <path d="M9 20H17" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
            </svg>
        </span>
        <span class="auth-brand__name">Blue Box</span>
    </a>

    <?php if ($authVariant !== 'signup' && $flashMessages !== []): ?>
        <div class="auth-flashes" aria-live="polite">
            <?php foreach ($flashMessages as $flash): ?>
                <div class="alert alert--<?= e($flash['type'] ?? 'info') ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                    <?= e($flash['message'] ?? '') ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="<?= e(trim($authCardClass)) ?>" aria-labelledby="auth-title">
        <?php if ($authVariant === 'signup' && $flashMessages !== []): ?>
            <div class="signup-flashes" aria-live="polite">
                <?php foreach ($flashMessages as $flash): ?>
                    <p class="signup-flash signup-flash--<?= e($flash['type'] ?? 'info') ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                        <?= e($flash['message'] ?? '') ?>
                    </p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($authVariant === 'signup'): ?>
            <div class="signup-content">
                <?= $content ?>
            </div>
        <?php else: ?>
            <?= $content ?>
        <?php endif; ?>
    </section>

    <p class="auth-foot">Blue Box · CRM para prestadores de serviço</p>
</main>

<script type="module" src="<?= e(asset('js/modules/forms.js')) ?>"></script>
</body>
</html>
