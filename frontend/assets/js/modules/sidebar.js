/**
 * Módulo da sidebar do app shell.
 *
 * - Desktop: o botão do menu recolhe/expande a sidebar e persiste em localStorage.
 * - Mobile/tablet: a sidebar vira offcanvas com backdrop.
 */
const STORAGE_KEY = 'bb.sidebar';
const DESKTOP_QUERY = '(min-width: 1024px)';

export function initSidebar() {
    const body = document.body;
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const backdrop = document.querySelector('[data-sidebar-close]');
    const media = window.matchMedia(DESKTOP_QUERY);

    if (!toggle) {
        return;
    }

    const isMobile = () => !media.matches;
    const isOpen = () => body.dataset.sidebarOpen === 'true';
    const isCollapsed = () => body.dataset.sidebar === 'collapsed';

    const syncAria = () => {
        const expanded = isMobile() ? isOpen() : !isCollapsed();
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        toggle.setAttribute('aria-label', expanded ? 'Recolher menu' : 'Abrir menu');
    };

    const setOpen = (open) => {
        body.dataset.sidebarOpen = open ? 'true' : 'false';

        if (backdrop) {
            backdrop.hidden = !open;
        }

        syncAria();
    };

    const toggleDesktop = () => {
        const collapsed = !isCollapsed();
        body.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';

        try {
            localStorage.setItem(STORAGE_KEY, body.dataset.sidebar);
        } catch {
            /* localStorage indisponível: estado só na sessão atual. */
        }

        syncAria();
    };

    const onToggle = () => {
        if (isMobile()) {
            setOpen(!isOpen());
            return;
        }

        toggleDesktop();
    };

    if (!isMobile() && localStorage.getItem(STORAGE_KEY) === 'collapsed') {
        body.dataset.sidebar = 'collapsed';
    }

    body.dataset.sidebarOpen = 'false';
    if (backdrop) {
        backdrop.hidden = true;
    }

    toggle.addEventListener('click', onToggle);
    backdrop?.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
        }
    });

    media.addEventListener('change', () => {
        setOpen(false);
        syncAria();
    });

    syncAria();
}
