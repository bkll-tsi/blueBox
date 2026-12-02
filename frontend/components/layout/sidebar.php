<?php

declare(strict_types=1);

use App\Support\Navigation;

/** @var array<int, array{key:string,label:string,path:string,icon:string,route:string}> $navItems */
/** @var string $currentPath */
?>
<aside id="app-sidebar" class="app-sidebar" aria-label="Menu principal">
    <nav class="sidebar-nav" aria-label="Navegação principal">
        <?php foreach ($navItems as $item): ?>
            <?php $available = Navigation::isAvailable($item); ?>
            <?php $active = Navigation::isActive($item, $currentPath); ?>
            <?php if ($available): ?>
                <a class="sidebar-nav__link<?= $active ? ' is-active' : '' ?>" href="<?= e(url($item['path'])) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <span class="sidebar-nav__icon">
                        <?php $icon = $item['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    </span>
                    <span class="sidebar-nav__label"><?= e($item['label']) ?></span>
                </a>
            <?php else: ?>
                <span class="sidebar-nav__link is-disabled" aria-disabled="true" title="<?= e($item['label']) ?> — disponível em breve">
                    <span class="sidebar-nav__icon">
                        <?php $icon = $item['icon']; require BASE_PATH . '/frontend/components/ui/icon.php'; ?>
                    </span>
                    <span class="sidebar-nav__label"><?= e($item['label']) ?></span>
                </span>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>
