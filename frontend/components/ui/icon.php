<?php

declare(strict_types=1);

/**
 * Ícone SVG inline (sem dependência de sprite ou fonte de ícones).
 *
 * Uso: definir $icon antes do require.
 *
 * @var string $icon
 */
$icon = is_string($icon ?? null) ? $icon : 'circle';
$isNavIcon = in_array($icon, ['nav-painel', 'nav-funil', 'nav-clientes', 'nav-servicos', 'nav-execucoes', 'nav-relatorios'], true);
$viewBox = $isNavIcon ? '0 0 18 18' : '0 0 24 24';
$iconSize = $isNavIcon ? 18 : 20;

$paths = match ($icon) {
    'nav-painel' => '<path d="M2.25 8.25L9 2.25L15.75 8.25V15.75H2.25V8.25Z" stroke-width="1.5"/>',
    'nav-funil' => '<path d="M2.25 3H15.75L10.5 9.75V15L7.5 13.5V9.75L2.25 3Z" stroke-width="1.5"/>',
    'nav-clientes' => '<path d="M9 6C9 7.24264 7.99264 8.25 6.75 8.25C5.50736 8.25 4.5 7.24264 4.5 6C4.5 4.75736 5.50736 3.75 6.75 3.75C7.99264 3.75 9 4.75736 9 6Z" stroke-width="1.5"/><path d="M2.25 15C2.25 12 4.5 10.5 6.75 10.5C9 10.5 11.25 12 11.25 15M12.75 8.25C13.3467 8.25 13.919 8.01295 14.341 7.59099C14.7629 7.16903 15 6.59674 15 6C15 5.40326 14.7629 4.83097 14.341 4.40901C13.919 3.98705 13.3467 3.75 12.75 3.75" stroke-width="1.5"/>',
    'nav-servicos' => '<path d="M9 2.25H5.25A2.25 2.25 0 0 0 3 4.5v3.75l7.5 7.5 6-6L9 2.25Z" stroke-width="1.5"/><circle cx="6.75" cy="6" r=".75" fill="currentColor" stroke="none"/>',
    'nav-execucoes' => '<path d="M2.25 5.25H6.75L8.25 6.75H15.75V14.25H2.25V5.25Z" stroke-width="1.5"/>',
    'nav-relatorios' => '<path d="M3 15V7.5M7.5 15V3M12 15V9M16.5 15H1.5" stroke-width="1.5"/>',
    'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
    'funnel' => '<path d="M3 4h18l-7 8v7l-4 2v-9L3 4z"/>',
    'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.5a3 3 0 0 1 0 5.5"/><path d="M18 14a5.5 5.5 0 0 1 3.5 6"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7"/><path d="M3 12h18"/>',
    'chart' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M3 10h18"/>',
    'settings' => '<path d="M4 7h10"/><path d="M18 7h2"/><circle cx="16" cy="7" r="2"/><path d="M4 17h2"/><path d="M10 17h10"/><circle cx="8" cy="17" r="2"/>',
    'logout' => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="M16 8l4 4-4 4"/><path d="M20 12H9"/>',
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
    'menu' => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
    'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
    'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
    'check' => '<path d="m4 12.5 5 5L20 6.5"/>',
    'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'target' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1"/>',
    'spark' => '<path d="M12 3v4"/><path d="M12 17v4"/><path d="M3 12h4"/><path d="M17 12h4"/><path d="m5.6 5.6 2.8 2.8"/><path d="m15.6 15.6 2.8 2.8"/><path d="m18.4 5.6-2.8 2.8"/><path d="m8.4 15.6-2.8 2.8"/>',
    'grid' => '<rect x="3" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.6"/>',
    'file' => '<path d="M13.5 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5L13.5 3Z"/><path d="M13.5 3v5.5H19"/><path d="M9 13h6"/><path d="M9 17h4"/>',
    'trend' => '<path d="M3.5 16.5 9 11l3.5 3.5L20 7"/><path d="M15 7h5v5"/>',
    'play' => '<path d="m8.5 5.5 9 6.5-9 6.5v-13Z" fill="currentColor" stroke="none"/>',
    'arrow-right' => '<path d="M4 12h15"/><path d="m13.5 6.5 6 5.5-6 5.5"/>',
    'x' => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
    default => '<circle cx="12" cy="12" r="8.5"/>',
};
?>
<svg class="icon" width="<?= $iconSize ?>" height="<?= $iconSize ?>" viewBox="<?= $viewBox ?>" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $paths ?></svg>
