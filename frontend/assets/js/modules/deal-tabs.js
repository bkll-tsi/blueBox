/**
 * Detalhe do negócio — abas, histórico e encaixes (TASK-12).
 *
 * O servidor entrega todo o HTML inicial e as abas funcionam como links
 * (`?aba=...`). O JavaScript apenas melhora a experiência: alterna painéis,
 * carrega abas/encaixes assíncronos e abre o detalhe como modal sobre o funil.
 * Fragmentos recebidos do próprio servidor já chegam escapados.
 */

const EMPTY_MESSAGE = 'Este recurso ainda não está disponível.';
const RESTRICTED_MESSAGE = 'Este recurso é restrito ao administrador.';
const LOAD_ERROR_MESSAGE = 'Não foi possível carregar este recurso.';
const SKELETON = `
    <div class="deal-skeleton" aria-hidden="true">
        <span class="deal-skeleton__line"></span>
        <span class="deal-skeleton__line deal-skeleton__line--short"></span>
        <span class="deal-skeleton__block"></span>
    </div>
`;

const emptyState = (message) => `<p class="deal-empty">${message}</p>`;

const focusableSelector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

const visibleFocusables = (root) => [...root.querySelectorAll(focusableSelector)].filter((element) => {
    if (element.hasAttribute('hidden')) {
        return false;
    }

    return element.getClientRects().length > 0;
});

const readFragment = async (url) => {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html, application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        const error = new Error('request_failed');
        error.status = response.status;
        throw error;
    }

    const type = (response.headers.get('content-type') || '').toLowerCase();

    if (type.includes('application/json')) {
        const payload = await response.json();

        if (payload !== null && typeof payload === 'object' && typeof payload.html === 'string') {
            return payload.html;
        }

        throw new Error('invalid_payload');
    }

    return response.text();
};

const loadPanel = async (panel) => {
    const primary = panel.getAttribute('data-async-url') || '';
    const fallback = panel.getAttribute('data-async-fallback') || '';
    const urls = [primary, fallback].filter((url, index, list) => url !== '' && list.indexOf(url) === index);

    if (urls.length === 0 || panel.dataset.loaded === '1' || panel.dataset.loading === '1') {
        return;
    }

    panel.dataset.loading = '1';
    panel.setAttribute('aria-busy', 'true');
    panel.innerHTML = SKELETON;

    let lastError = null;

    for (const url of urls) {
        try {
            panel.innerHTML = await readFragment(url);
            panel.dataset.loaded = '1';
            panel.dataset.loading = '0';
            panel.removeAttribute('aria-busy');
            return;
        } catch (error) {
            lastError = error;

            if (error instanceof Error && error.status === 403) {
                break;
            }
        }
    }

    if (lastError instanceof Error && lastError.status === 403) {
        panel.innerHTML = emptyState(RESTRICTED_MESSAGE);
    } else if (lastError instanceof Error && lastError.status === 404) {
        panel.innerHTML = emptyState(EMPTY_MESSAGE);
    } else {
        panel.innerHTML = emptyState(LOAD_ERROR_MESSAGE);
    }

    panel.dataset.loading = '0';
    panel.removeAttribute('aria-busy');
};

const initTabs = (root) => {
    const tabs = [...root.querySelectorAll('[data-deal-tab]')];
    const panels = [...root.querySelectorAll('[data-deal-panel]')];

    if (tabs.length === 0 || panels.length === 0) {
        return;
    }

    const activate = (key, options = {}) => {
        const tab = tabs.find((candidate) => candidate.getAttribute('data-deal-tab') === key) || tabs[0];
        const target = tab.getAttribute('data-deal-tab') || 'resumo';

        tabs.forEach((candidate) => {
            const active = candidate === tab;
            candidate.classList.toggle('is-active', active);
            candidate.setAttribute('aria-selected', active ? 'true' : 'false');
            candidate.setAttribute('tabindex', active ? '0' : '-1');
        });

        panels.forEach((panel) => {
            const active = panel.getAttribute('data-deal-panel') === target;
            panel.hidden = !active;

            if (active && panel.hasAttribute('data-async-url')) {
                void loadPanel(panel);
            }
        });

        if (options.updateHash !== false) {
            const current = new URL(window.location.href);
            const currentAba = current.searchParams.get('aba');
            const url = new URL(window.location.href);
            url.searchParams.set('aba', target);
            url.hash = target;

            if (window.location.hash !== `#${target}` || currentAba !== target) {
                window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
            }
        }

        if (options.focus === true) {
            tab.focus();
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', (event) => {
            event.preventDefault();
            activate(tab.getAttribute('data-deal-tab') || 'resumo', { focus: true });
        });

        tab.addEventListener('keydown', (event) => {
            let nextIndex = null;

            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            }

            if (nextIndex === null) {
                return;
            }

            event.preventDefault();
            activate(tabs[nextIndex].getAttribute('data-deal-tab') || 'resumo', { focus: true });
        });
    });

    const hash = window.location.hash.replace(/^#/, '');
    const initial = tabs.some((tab) => tab.getAttribute('data-deal-tab') === hash)
        ? hash
        : (root.getAttribute('data-aba-ativa') || 'resumo');

    activate(initial, { updateHash: false });
};

const initHistory = (root) => {
    const next = root.querySelector('[data-history-next]');
    const list = root.querySelector('[data-history-list]');
    const more = root.querySelector('[data-history-more]');

    if (next === null || list === null || more === null) {
        return;
    }

    next.addEventListener('click', async (event) => {
        event.preventDefault();

        if (next.dataset.loading === '1') {
            return;
        }

        next.dataset.loading = '1';
        next.setAttribute('aria-busy', 'true');

        try {
            const html = await readFragment(next.getAttribute('href') || '');
            const fragment = document.createElement('ol');
            fragment.innerHTML = html;
            const items = [...fragment.children].filter((child) => child.matches('[data-history-item]'));

            items.forEach((item) => list.appendChild(item));

            if (items.length === 0) {
                more.hidden = true;
                return;
            }

            const proxima = Number.parseInt(next.getAttribute('data-pagina') || '1', 10) + 1;
            const url = new URL(next.getAttribute('href') || '', window.location.href);
            url.searchParams.set('pagina', String(proxima));
            next.setAttribute('href', url.toString());
            next.setAttribute('data-pagina', String(proxima));

            if (items.length < 30) {
                more.hidden = true;
            }
        } catch (error) {
            more.hidden = true;
        } finally {
            next.dataset.loading = '0';
            next.removeAttribute('aria-busy');
        }
    });
};

const initSlots = (root) => {
    root.querySelectorAll('[data-deal-slot][data-url]').forEach((slot) => {
        const url = slot.getAttribute('data-url') || '';

        if (url === '') {
            return;
        }

        slot.hidden = false;
        slot.setAttribute('aria-busy', 'true');

        readFragment(url)
            .then((html) => {
                slot.innerHTML = html;
                slot.dataset.loaded = '1';
            })
            .catch(() => {
                slot.hidden = true;
                slot.innerHTML = '';
            })
            .finally(() => {
                slot.removeAttribute('aria-busy');
            });
    });
};

const closeModalRoot = (root) => {
    const fetched = root.dataset.dealFetched === '1';
    const pushed = root.dataset.dealPushed === '1';
    const trigger = root.__dealTrigger;

    if (fetched) {
        root.remove();
        document.body.classList.remove('deal-modal-open');

        if (trigger instanceof HTMLElement && document.contains(trigger) && typeof trigger.focus === 'function') {
            trigger.focus();
        }

        if (pushed && window.history.state !== null && window.history.state.dealDetailModal === true) {
            window.history.back();
        }

        return;
    }

    const back = root.querySelector('[data-deal-back]');
    const fallback = back instanceof HTMLAnchorElement ? back.href : '/funil';

    if (root.getAttribute('data-modal') === '1') {
        window.location.assign(fallback);
        return;
    }

    let sameOriginReferrer = false;

    try {
        const referrer = document.referrer !== '' ? new URL(document.referrer) : null;
        sameOriginReferrer = referrer !== null
            && referrer.origin === window.location.origin
            && referrer.pathname.includes('/funil')
            && !referrer.pathname.includes('/funil/negocios/');
    } catch (error) {
        sameOriginReferrer = false;
    }

    if (sameOriginReferrer && window.history.length > 1) {
        window.history.back();
    } else {
        window.location.assign(fallback);
    }
};

const initModalBehavior = (root) => {
    const isModal = root.getAttribute('data-modal') === '1' || root.dataset.dealFetched === '1';

    if (!isModal) {
        root.querySelectorAll('[data-deal-close], [data-deal-back]').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                closeModalRoot(root);
            });
        });

        return;
    }

    document.body.classList.add('deal-modal-open');

    root.querySelectorAll('[data-deal-close], [data-deal-back]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            closeModalRoot(root);
        });
    });

    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModalRoot(root);
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusables = visibleFocusables(root);

        if (focusables.length === 0) {
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    const surface = root.querySelector('.deal-detail__surface');

    if (surface !== null) {
        surface.setAttribute('tabindex', '-1');
        surface.focus({ preventScroll: true });
    }
};

const initRoot = (root) => {
    if (root.dataset.dealReady === '1') {
        return;
    }

    root.dataset.dealReady = '1';

    initTabs(root);
    initHistory(root);
    initSlots(root);
    initModalBehavior(root);
};

let modalRequest = null;

const openDealModal = async (href, trigger = null) => {
    if (document.querySelector('[data-deal-fetched="1"]') !== null || modalRequest !== null) {
        return;
    }

    const url = new URL(href, window.location.href);
    url.searchParams.set('modal', '1');
    modalRequest = url.toString();

    try {
        const response = await fetch(modalRequest, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            window.location.assign(url.toString());
            return;
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const root = doc.querySelector('[data-deal-detail]');
        const style = doc.querySelector('link[rel="stylesheet"][href*="deal-detail.css"]');

        if (!(root instanceof HTMLElement)) {
            window.location.assign(url.toString());
            return;
        }

        if (style instanceof HTMLLinkElement && document.querySelector('link[href*="deal-detail.css"]') === null) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = style.href;
            document.head.appendChild(link);
        }

        root.dataset.dealFetched = '1';
        root.dataset.dealPushed = '1';
        root.__dealTrigger = trigger;
        document.body.appendChild(root);
        document.body.classList.add('deal-modal-open');

        window.history.pushState({ dealDetailModal: true }, '', `${url.pathname}${url.search}`);
        initRoot(root);

        const close = root.querySelector('[data-deal-close]');

        if (close instanceof HTMLElement) {
            close.focus({ preventScroll: true });
        }

    } catch (error) {
        window.location.assign(url.toString());
    } finally {
        modalRequest = null;
    }
};

const initModalLink = () => {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        const link = event.target.closest('[data-deal-detail-open]');

        if (link instanceof HTMLAnchorElement) {
            event.preventDefault();
            void openDealModal(link.href, link);
            return;
        }

        const card = event.target.closest('.deal-card[data-deal-open-url]');

        if (!(card instanceof HTMLElement)) {
            return;
        }

        if (event.target.closest('a, button, select, summary, details, form, input, label, textarea') !== null) {
            return;
        }

        event.preventDefault();
        void openDealModal(card.getAttribute('data-deal-open-url') || '', card);
    });
};

document.addEventListener('popstate', () => {
    const root = document.querySelector('[data-deal-fetched="1"]');

    if (root === null) {
        return;
    }

    root.remove();
    document.body.classList.remove('deal-modal-open');
});

const initDealDeepLink = () => {
    if (document.querySelector('[data-deal-detail]') !== null) {
        return;
    }

    const current = new URL(window.location.href);

    if (!/\/funil\/?$/.test(current.pathname)) {
        return;
    }

    const negocio = Number.parseInt(current.searchParams.get('negocio') || '', 10);

    if (!Number.isInteger(negocio) || negocio <= 0) {
        return;
    }

    const proposta = Number.parseInt(current.searchParams.get('proposta') || '', 10);
    const aba = current.searchParams.get('aba') || 'proposta';
    const destino = new URL(window.location.href);
    destino.pathname = current.pathname.replace(/\/funil\/?$/, '') + '/funil/negocios/' + String(negocio);
    destino.search = '';
    destino.searchParams.set('aba', aba);

    if (Number.isInteger(proposta) && proposta > 0) {
        destino.searchParams.set('proposta', String(proposta));
    }

    destino.hash = aba;

    current.searchParams.delete('negocio');
    current.searchParams.delete('proposta');
    current.searchParams.delete('aba');
    window.history.replaceState(window.history.state, '', current.pathname + current.search + current.hash);

    void openDealModal(destino.toString(), null);
};

export function initDealTabs() {
    initModalLink();
    initDealDeepLink();

    const root = document.querySelector('[data-deal-detail]');

    if (root !== null) {
        initRoot(root);
    }
}
