<?php

declare(strict_types=1);

use App\Support\Auth;
use App\Support\Flash;
use App\Support\Navigation;

/** @var string $content */
/** @var string $pageTitle */
/** @var string|null $breadcrumb */
$flashMessages = Flash::get();
$title = isset($pageTitle) ? (string) $pageTitle : 'Blue Box';

$usuario = $usuario ?? Auth::user();
$currentPath = \App\Core\Request::pathFromGlobals();
$navItems = is_array($navItems ?? null) ? $navItems : Navigation::items();
$settingsItems = is_array($settingsItems ?? null) ? $settingsItems : Navigation::settings();

$primeiroNome = $usuario?->nome !== null && $usuario->nome !== '' ? $usuario->nome : 'por aqui';
$iniciais = '';
if ($usuario !== null) {
    $iniciais = mb_strtoupper(mb_substr($usuario->nome, 0, 1) . mb_substr($usuario->sobrenome, 0, 1));
}
$nomeCompleto = $usuario !== null ? trim($usuario->nome . ' ' . $usuario->sobrenome) : '';
$conta = $usuario?->conta;
$statusLabel = $conta !== null ? Navigation::contaStatusLabel($conta->statusConta->value) : 'Conta';

$notificacoes = [];
$notificacoesNaoLidas = 0;

if ($usuario instanceof \App\Models\Usuario) {
    $notificacaoService = new \App\Services\NotificacaoService();
    $notificacoes = $notificacaoService->recentes($usuario->id, $usuario->contaId);
    $notificacoesNaoLidas = $notificacaoService->contarNaoLidas($usuario->id, $usuario->contaId);
}

$bodyClassAttr = isset($bodyClass) ? (string) $bodyClass : '';
$sidebarPadrao = (str_contains($bodyClassAttr, 'app-body--painel') || str_contains($bodyClassAttr, 'app-body--funnel'))
    ? 'collapsed'
    : 'expanded';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Blue Box — CRM para prestadores de serviço.">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app-body<?= $bodyClassAttr !== '' ? ' ' . e($bodyClassAttr) : '' ?>" data-sidebar="<?= e($sidebarPadrao) ?>">
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

<div class="app-layout">
    <?php require BASE_PATH . '/frontend/components/layout/header.php'; ?>

    <div class="app-shell">
        <?php require BASE_PATH . '/frontend/components/layout/sidebar.php'; ?>

        <div class="app-frame">
            <main id="conteudo" class="app-main" tabindex="-1">
                <?php if ($flashMessages !== []): ?>
                    <div class="app-flashes" aria-live="polite">
                        <?php foreach ($flashMessages as $flash): ?>
                            <div class="alert alert--<?= e($flash['type'] ?? 'info') ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                                <?= e($flash['message'] ?? '') ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>
</div>

<div class="sidebar-backdrop" data-sidebar-close hidden></div>

<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
