/**
 * Catálogo de serviços — busca com debounce, máscara de valor e modais.
 *
 * Sem JavaScript os links "Novo serviço", "Editar" e "Excluir" abrem a mesma
 * página com o diálogo correspondente já visível; os formulários continuam
 * funcionando por POST tradicional.
 */

const onlyDigits = (value) => String(value ?? '').replace(/\D+/g, '');

const formatMoneyDigits = (value) => {
    let digits = onlyDigits(value).slice(0, 12);

    if (digits === '') {
        return '';
    }

    digits = digits.replace(/^0+(?=\d)/, '');
    digits = digits.padStart(3, '0');

    const cents = digits.slice(-2);
    const integer = digits.slice(0, -2);
    const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${grouped},${cents}`;
};

const applyMoneyMask = (input) => {
    input.value = formatMoneyDigits(input.value);
};

const openDialog = (dialog) => {
    if (dialog === null) {
        return;
    }

    // O atributo open vem do servidor para o fallback sem JS. O showModal()
    // exige que o diálogo não esteja aberto no modo não-modal.
    if (dialog.hasAttribute('open')) {
        dialog.removeAttribute('open');
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }
};

const closeDialog = (dialog) => {
    if (dialog === null) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }
};

const clearErrors = (form) => {
    if (form === null) {
        return;
    }

    form.querySelectorAll('.field--error').forEach((field) => field.classList.remove('field--error'));
    form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
    });
    form.querySelectorAll('.field__error').forEach((error) => error.remove());
    form.querySelectorAll('.alert[role="alert"]').forEach((alert) => alert.remove());
};

const currentFilters = () => {
    const params = new URLSearchParams(window.location.search);

    ['novo', 'editar', 'excluir'].forEach((key) => params.delete(key));

    const query = params.toString();

    return query === '' ? '' : `?${query}`;
};

const syncServiceStatus = (form, value) => {
    const root = form.querySelector('[data-service-active-select]');
    const native = root !== null ? root.querySelector('[data-service-active-native]') : null;
    const display = root !== null ? root.querySelector('[data-service-active-display]') : null;
    const normalized = String(value ?? '1') === '0' ? '0' : '1';

    if (root === null || !(native instanceof HTMLSelectElement)) {
        return;
    }

    native.value = normalized;

    if (display instanceof HTMLInputElement) {
        const selected = native.selectedOptions[0] instanceof HTMLOptionElement
            ? native.selectedOptions[0]
            : null;

        display.value = selected !== null ? selected.textContent.trim() : (normalized === '0' ? 'Inativo' : 'Ativo');
    }

    root.querySelectorAll('[data-service-active-option]').forEach((option) => {
        const selected = option.getAttribute('data-value') === normalized;
        option.classList.toggle('is-selected', selected);
        option.setAttribute('aria-selected', selected ? 'true' : 'false');
    });
};

const fillForm = (form, data) => {
    ['nome', 'descricao'].forEach((field) => {
        const input = form.elements.namedItem(field);

        if (input !== null && 'value' in input) {
            input.value = data[field] ?? '';
        }
    });

    const valor = form.elements.namedItem('valor_referencia');

    if (valor !== null && 'value' in valor) {
        valor.value = formatMoneyDigits(data.valor ?? '');
    }

    const ativo = form.elements.namedItem('ativo');
    const ativoValue = String(data.ativo ?? '1') === '0' ? '0' : '1';

    if (ativo !== null && 'value' in ativo) {
        ativo.value = ativoValue;
    }

    syncServiceStatus(form, ativoValue);
};

const focusFirst = (dialog) => {
    if (dialog === null) {
        return;
    }

    const target = dialog.querySelector('[aria-invalid="true"]')
        ?? dialog.querySelector('input:not([type="hidden"]), textarea, select')
        ?? dialog.querySelector('button');

    if (target !== null && typeof target.focus === 'function') {
        target.focus();
    }
};

const initSearch = (root) => {
    const input = root.querySelector('[data-service-search]');
    const form = input !== null ? input.closest('form') : null;

    if (input === null || form === null) {
        return;
    }

    let timer = null;

    input.addEventListener('input', () => {
        if (timer !== null) {
            window.clearTimeout(timer);
        }

        timer = window.setTimeout(() => {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            }
        }, 450);
    });

    const status = form.querySelector('[data-service-status]');

    if (status !== null) {
        status.addEventListener('change', () => {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            }
        });
    }
};

const initMasks = (dialog) => {
    dialog.querySelectorAll('[data-mask="money"]').forEach((input) => {
        input.addEventListener('input', () => applyMoneyMask(input));

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && onlyDigits(input.value).replace(/0/g, '') === '') {
                input.value = '';
                event.preventDefault();
            }
        });

        if (input.value !== '') {
            applyMoneyMask(input);
        }
    });
};

const initStatusSelect = (dialog) => {
    const root = dialog.querySelector('[data-service-active-select]');
    const native = root !== null ? root.querySelector('[data-service-active-native]') : null;
    const toggle = root !== null ? root.querySelector('[data-service-active-toggle]') : null;
    const panel = root !== null ? root.querySelector('[data-service-active-panel]') : null;
    const list = root !== null ? root.querySelector('[data-service-active-list]') : null;
    const display = root !== null ? root.querySelector('[data-service-active-display]') : null;
    const form = root !== null ? root.closest('form') : null;

    if (
        !(root instanceof HTMLElement)
        || !(native instanceof HTMLSelectElement)
        || !(toggle instanceof HTMLElement)
        || !(panel instanceof HTMLElement)
        || !(list instanceof HTMLElement)
    ) {
        return;
    }

    const options = () => [...list.querySelectorAll('[data-service-active-option]')];

    const close = (focusToggle = false) => {
        root.classList.remove('is-open');
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');

        if (focusToggle) {
            toggle.focus();
        }
    };

    const open = () => {
        if (!panel.hidden) {
            return;
        }

        root.classList.add('is-open');
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');

        const selected = options().find((option) => option.classList.contains('is-selected')) ?? options()[0];

        selected?.focus();
    };

    list.replaceChildren();

    [...native.options].forEach((option) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'services-select__option';
        button.setAttribute('role', 'option');
        button.setAttribute('aria-selected', 'false');
        button.setAttribute('data-service-active-option', '');
        button.setAttribute('data-value', option.value);
        button.textContent = option.textContent.trim();
        list.appendChild(button);
    });

    root.classList.add('is-enhanced');

    if (display instanceof HTMLInputElement && display.id !== '') {
        const label = dialog.querySelector('#servico-ativo-label');

        if (label instanceof HTMLLabelElement) {
            label.htmlFor = display.id;
        }
    }

    if (form instanceof HTMLFormElement) {
        syncServiceStatus(form, native.value);
    }

    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (panel.hidden) {
            open();
        } else {
            close(true);
        }
    });

    toggle.addEventListener('keydown', (event) => {
        if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            open();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
        }
    });

    list.addEventListener('click', (event) => {
        const option = event.target instanceof Element
            ? event.target.closest('[data-service-active-option]')
            : null;

        if (!(option instanceof HTMLElement) || !(form instanceof HTMLFormElement)) {
            return;
        }

        syncServiceStatus(form, option.getAttribute('data-value') || '1');
        close(true);
    });

    list.addEventListener('keydown', (event) => {
        const items = options();
        const index = items.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
            return;
        }

        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            return;
        }

        event.preventDefault();

        if (items.length === 0) {
            return;
        }

        let next = index;

        if (event.key === 'ArrowDown') {
            next = (index + 1) % items.length;
        } else if (event.key === 'ArrowUp') {
            next = (index - 1 + items.length) % items.length;
        } else if (event.key === 'Home') {
            next = 0;
        } else if (event.key === 'End') {
            next = items.length - 1;
        }

        items[Math.max(0, next)]?.focus();
    });

    document.addEventListener('click', (event) => {
        if (!panel.hidden && event.target instanceof Node && !root.contains(event.target)) {
            close();
        }
    });
};

const initServiceDialog = (root) => {
    const dialog = root.querySelector('[data-service-dialog]');

    if (dialog === null) {
        return;
    }

    const form = dialog.querySelector('[data-service-form]');
    const title = dialog.querySelector('[data-service-dialog-title]');
    const submit = form !== null ? form.querySelector('[type="submit"]') : null;
    const base = root.getAttribute('data-service-base') || '/servicos';

    const setMode = (mode, data = {}) => {
        if (form === null) {
            return;
        }

        form.reset();
        clearErrors(form);

        const editing = mode === 'editar';
        const id = data.id ?? '';
        const suffix = currentFilters();

        form.action = `${base}${editing && id !== '' ? `/${id}` : ''}${suffix}`;

        if (title !== null) {
            title.textContent = editing ? 'Editar serviço' : 'Novo serviço';
        }

        if (submit !== null) {
            submit.textContent = editing ? 'Salvar alterações' : 'Cadastrar serviço';
            submit.removeAttribute('data-submitting');
            submit.disabled = false;
        }

        fillForm(form, editing ? data : { ativo: '1' });

        openDialog(dialog);
        focusFirst(dialog);
    };

    root.querySelectorAll('[data-service-new]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            setMode('novo');
        });
    });

    root.querySelectorAll('[data-service-edit]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            setMode('editar', {
                id: link.dataset.serviceId ?? '',
                nome: link.dataset.serviceNome ?? '',
                descricao: link.dataset.serviceDescricao ?? '',
                valor: link.dataset.serviceValor ?? '',
                ativo: link.dataset.serviceAtivo ?? '1',
            });
        });
    });

    dialog.querySelectorAll('[data-service-close]').forEach((button) => {
        button.addEventListener('click', () => closeDialog(dialog));
    });

    if (form !== null) {
        form.addEventListener('submit', () => {
            if (submit !== null && submit.dataset.submitting !== '1') {
                submit.dataset.submitting = '1';
                submit.disabled = true;
            }
        });
    }

    initMasks(dialog);
    initStatusSelect(dialog);

    if (dialog.getAttribute('data-open') === '1') {
        openDialog(dialog);
        focusFirst(dialog);
    }
};

const initDeleteDialog = (root) => {
    const dialog = root.querySelector('[data-service-delete-dialog]');

    if (dialog === null) {
        return;
    }

    const form = dialog.querySelector('[data-service-delete-form]');
    const name = dialog.querySelector('[data-service-delete-name]');
    const submit = form !== null ? form.querySelector('[type="submit"]') : null;

    const prepare = (nome, action) => {
        if (form !== null && typeof action === 'string' && action !== '') {
            form.action = action;
        }

        if (name !== null) {
            name.textContent = nome || 'este serviço';
        }

        if (submit !== null) {
            submit.removeAttribute('data-submitting');
            submit.disabled = false;
        }

        openDialog(dialog);
        focusFirst(dialog);
    };

    root.querySelectorAll('[data-service-delete]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            prepare(
                link.dataset.serviceNome ?? '',
                link.dataset.serviceDeleteUrl ?? ''
            );
        });
    });

    dialog.querySelectorAll('[data-service-delete-close]').forEach((button) => {
        button.addEventListener('click', () => closeDialog(dialog));
    });

    if (form !== null) {
        form.addEventListener('submit', () => {
            if (submit !== null && submit.dataset.submitting !== '1') {
                submit.dataset.submitting = '1';
                submit.disabled = true;
            }
        });
    }

    if (dialog.getAttribute('data-open') === '1') {
        openDialog(dialog);
    }
};

export function initServices() {
    const root = document.querySelector('[data-services]');

    if (root === null) {
        return;
    }

    initSearch(root);
    initServiceDialog(root);
    initDeleteDialog(root);
}

// A página carrega este módulo diretamente, sem depender do app.js do shell.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initServices, { once: true });
} else {
    initServices();
}
