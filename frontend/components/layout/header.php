<?php

declare(strict_types=1);

use App\Support\Navigation;

/** @var array<int, array{key:string,label:string,path:string,icon:string,route:string}> $settingsItems */
/** @var string $currentPath */
/** @var string $primeiroNome */
/** @var string $nomeCompleto */
/** @var string $iniciais */
/** @var string $statusLabel */
/** @var \App\Models\Usuario|null $usuario */
?>
<header class="app-header">
    <button class="app-header__toggle" type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Recolher menu">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true" focusable="false">
            <path d="M3 4.5H15M3 9H15M3 13.5H15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>

    <a class="app-header__brand" href="<?= e(url('/painel')) ?>" aria-label="Blue Box — painel">
        <img class="app-header__mark" src="<?= e(asset('images/mascote/logo.png')) ?>" alt="" width="36" height="36" decoding="async">
        <span class="app-header__wordmark">
            <span class="app-header__rule" aria-hidden="true"></span>
            <span class="app-header__name">Blue<br>Box</span>
        </span>
    </a>

    <div class="app-header__search" role="search">
        <label class="sr-only" for="busca-global">Buscar por cliente, projeto ou serviço</label>
        <input id="busca-global" class="app-header__input" type="search" placeholder="Buscar por cliente, projeto ou serviço…" disabled aria-describedby="busca-global-ajuda">
        <span id="busca-global-ajuda" class="sr-only">A busca global será habilitada nas próximas entregas.</span>
    </div>

    <details
        class="app-notifications"
        data-notifications
        data-mark-url="<?= e(url('/notificacoes/ler')) ?>"
        data-csrf="<?= e(csrf_token()) ?>"
        data-unread="<?= e((string) $notificacoesNaoLidas) ?>"
    >
        <summary class="app-notifications__trigger" aria-label="Notificações<?= $notificacoesNaoLidas > 0 ? ', ' . e((string) $notificacoesNaoLidas) . ($notificacoesNaoLidas === 1 ? ' não lida' : ' não lidas') : '' ?>">
            <img src="<?= e(asset('icons/bell.png')) ?>" alt="" width="18" height="18">
            <span
                class="app-notifications__badge"
                data-notifications-badge
                <?= $notificacoesNaoLidas === 0 ? 'hidden' : '' ?>
            ><?= e($notificacoesNaoLidas > 9 ? '9+' : (string) $notificacoesNaoLidas) ?></span>
        </summary>

        <div class="app-notifications__menu">
            <header class="app-notifications__head">
                <p class="app-notifications__title">Notificações</p>
                <?php if ($notificacoesNaoLidas > 0): ?>
                    <span class="app-notifications__count" data-notifications-count>
                        <?= e((string) $notificacoesNaoLidas) ?> nova<?= $notificacoesNaoLidas === 1 ? '' : 's' ?>
                    </span>
                <?php endif; ?>
            </header>

            <?php if ($notificacoes === []): ?>
                <p class="app-notifications__empty">Nenhuma notificação por aqui.</p>
            <?php else: ?>
                <ul class="app-notifications__list">
                    <?php foreach ($notificacoes as $notificacao): ?>
                        <?php if (!$notificacao instanceof \App\Models\Notificacao) {
                            continue;
                        } ?>
                        <li
                            class="app-notifications__item<?= $notificacao->isLida() ? '' : ' is-unread' ?>"
                            data-notification-item
                        >
                            <a class="app-notifications__link" href="<?= e($notificacao->urlDestino()) ?>">
                                <span class="app-notifications__dot" aria-hidden="true"></span>
                                <span class="app-notifications__body">
                                    <span class="app-notifications__item-title"><?= e($notificacao->titulo) ?></span>
                                    <span class="app-notifications__message"><?= e($notificacao->mensagem) ?></span>
                                    <time class="app-notifications__time"><?= e(datetime_br($notificacao->criadoEm?->format('Y-m-d H:i:s'))) ?></time>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($notificacoesNaoLidas > 0): ?>
                <form class="app-notifications__mark" method="post" action="<?= e(url('/notificacoes/ler')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect" value="<?= e($currentPath) ?>">
                    <button class="app-notifications__mark-button" type="submit" data-notifications-mark>
                        Marcar todas como lidas
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </details>

    <details class="app-user">
        <summary class="app-user__summary" aria-label="Menu do usuário">
            <span class="avatar" aria-hidden="true"><?= e($iniciais !== '' ? $iniciais : 'BB') ?></span>
        </summary>

        <div class="app-user__menu">
            <div class="app-user__head">
                <p class="app-user__name"><?= e($nomeCompleto !== '' ? $nomeCompleto : 'Usuário') ?></p>
                <p class="app-user__email"><?= e($usuario?->email ?? '') ?></p>
                <p class="app-user__status"><?= e($statusLabel) ?></p>
            </div>

            <?php if ($usuario?->isAdmin()): ?>
                <?php foreach ($settingsItems as $item): ?>
                    <?php $available = Navigation::isAvailable($item); ?>
                    <?php if ($available): ?>
                        <a class="app-user__link" href="<?= e(url($item['path'])) ?>">
                            <?php $icon = $item['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <span class="app-user__link is-disabled" aria-disabled="true" title="Disponível em breve">
                            <?php $icon = $item['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                            <span><?= e($item['label']) ?></span>
                            <span class="badge badge--soon">em breve</span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/logout')) ?>" class="app-user__logout">
                <?= csrf_field() ?>
                <button class="app-user__link app-user__link--danger" type="submit">
                    <?php $icon = 'logout'; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    <span>Sair da conta</span>
                </button>
            </form>
        </div>
    </details>
</header>
