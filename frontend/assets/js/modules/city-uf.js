/**
 * Cidade/UF com busca de municípios.
 *
 * Reproduz o comportamento dos campos do cadastro: a cidade abre uma lista
 * pesquisável carregada de `municipios.json` e a UF é preenchida e mantida
 * somente leitura de acordo com o município escolhido.
 */

const normalize = (value) => String(value ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase();

const rootFrom = (element) => (element instanceof Element ? element.closest('[data-city-uf]') : null);

const state = new WeakMap();

const elements = (root) => ({
    display: root.querySelector('[data-city-uf-city-display]'),
    hidden: root.querySelector('[data-city-uf-city-hidden]'),
    ufDisplay: root.querySelector('[data-city-uf-uf-display]'),
    ufHidden: root.querySelector('[data-city-uf-uf-hidden]'),
    panel: root.querySelector('[data-city-uf-panel]'),
    search: root.querySelector('[data-city-uf-search]'),
    list: root.querySelector('[data-city-uf-list]'),
});

const setUf = (root, uf) => {
    const { ufDisplay, ufHidden } = elements(root);

    if (ufHidden instanceof HTMLInputElement) {
        ufHidden.value = uf;
    }

    if (ufDisplay instanceof HTMLInputElement) {
        ufDisplay.value = uf;
    }
};

const close = (root) => {
    const { panel, display, search } = elements(root);

    root.classList.remove('is-open');

    if (panel instanceof HTMLElement) {
        panel.hidden = true;
    }

    if (display instanceof HTMLElement) {
        display.setAttribute('aria-expanded', 'false');
    }

    if (search instanceof HTMLInputElement) {
        search.value = '';
    }
};

const closeAll = (except = null) => {
    document.querySelectorAll('[data-city-uf]').forEach((root) => {
        if (root !== except) {
            close(root);
        }
    });
};

const render = (root, query = '') => {
    const { list } = elements(root);
    const data = state.get(root);

    if (!(list instanceof HTMLElement) || data === undefined) {
        return;
    }

    const normalized = normalize(query);
    const cities = normalized === ''
        ? data.cities
        : data.cities.filter((city) => normalize(`${city.n} ${city.u}`).includes(normalized));

    list.replaceChildren();

    if (cities.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'city-uf__empty';
        empty.textContent = 'Nenhuma cidade encontrada.';
        list.appendChild(empty);
        return;
    }

    cities.slice(0, 200).forEach((city) => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'city-uf__option';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.dataset.cityName = city.n;
        option.dataset.cityUf = city.u;
        option.textContent = `${city.n} — ${city.u}`;
        list.appendChild(option);
    });
};

const select = (root, option) => {
    const { display, hidden } = elements(root);
    const name = option.dataset.cityName || '';
    const uf = option.dataset.cityUf || '';

    if (name === '' || uf === '') {
        return;
    }

    if (hidden instanceof HTMLInputElement) {
        hidden.value = name;
    }

    if (display instanceof HTMLInputElement) {
        display.value = name;
    }

    setUf(root, uf);
    close(root);
    display?.focus();

    hidden?.dispatchEvent(new Event('change', { bubbles: true }));
    root.dispatchEvent(new CustomEvent('cityuf:change', {
        bubbles: true,
        detail: { cidade: name, uf },
    }));
};

const load = async (root) => {
    const data = state.get(root);

    if (data === undefined || data.loading || data.loaded) {
        return;
    }

    data.loading = true;

    const { list } = elements(root);

    if (list instanceof HTMLElement) {
        list.innerHTML = '<p class="city-uf__empty">Carregando cidades...</p>';
    }

    try {
        const response = await fetch(root.getAttribute('data-source-url') || '', {
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('load_failed');
        }

        const payload = await response.json();
        data.cities = Array.isArray(payload.municipios) ? payload.municipios : [];
        data.loaded = true;

        const { search } = elements(root);
        render(root, search instanceof HTMLInputElement ? search.value : '');
    } catch (error) {
        if (list instanceof HTMLElement) {
            list.innerHTML = '<p class="city-uf__empty">Não foi possível carregar as cidades.</p>';
        }
    } finally {
        data.loading = false;
    }
};

const open = (root) => {
    if (root.querySelector('input[disabled]') !== null) {
        return;
    }

    const { panel, display, search } = elements(root);

    if (!(panel instanceof HTMLElement)) {
        return;
    }

    closeAll(root);
    root.classList.add('is-open');
    panel.hidden = false;
    display?.setAttribute('aria-expanded', 'true');

    if (search instanceof HTMLInputElement) {
        search.value = '';
        search.focus();
    }

    void load(root);
};

const initRoot = (root) => {
    if (state.has(root)) {
        return;
    }

    state.set(root, { cities: [], loaded: false, loading: false });

    const { display, search } = elements(root);

    display?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (root.classList.contains('is-open')) {
            close(root);
        } else {
            open(root);
        }
    });

    display?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown') {
            event.preventDefault();
            open(root);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close(root);
        }
    });

    search?.addEventListener('input', () => render(root, search.value));

    search?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close(root);
            display?.focus();
        }
    });

    root.querySelector('[data-city-uf-panel]')?.addEventListener('click', (event) => {
        event.stopPropagation();

        const option = event.target instanceof Element
            ? event.target.closest('[data-city-name]')
            : null;

        if (option instanceof HTMLElement) {
            select(root, option);
        }
    });

    root.addEventListener('cityuf:refresh', () => {
        const { hidden, ufHidden } = elements(root);

        if (display instanceof HTMLInputElement) {
            display.value = hidden instanceof HTMLInputElement ? hidden.value : '';
        }

        if (root.querySelector('[data-city-uf-uf-display]') instanceof HTMLInputElement) {
            setUf(root, ufHidden instanceof HTMLInputElement ? ufHidden.value : '');
        }

        close(root);
    });
};

export function initCityUf() {
    document.querySelectorAll('[data-city-uf]').forEach(initRoot);

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        if (target !== null && rootFrom(target) === null) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (!(node instanceof Element)) {
                    return;
                }

                if (node.matches('[data-city-uf]')) {
                    initRoot(node);
                }

                node.querySelectorAll('[data-city-uf]').forEach(initRoot);
            });
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });
}
