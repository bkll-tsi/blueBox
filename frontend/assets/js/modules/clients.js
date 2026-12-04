/**
 * Clientes — busca com debounce, máscaras e modais de criação/edição/exclusão.
 *
 * Sem JavaScript os links "Novo cliente", "Editar" e "Excluir" abrem a mesma
 * página com o diálogo correspondente já visível; os formulários continuam
 * funcionando por POST tradicional.
 */

const onlyDigits = (value) => String(value ?? '').replace(/\D+/g, '');

const formatPhone = (value) => {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length === 0) {
        return '';
    }

    if (digits.length <= 2) {
        return `(${digits}`;
    }

    if (digits.length <= 6) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    }

    if (digits.length <= 10) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`;
    }

    return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
};

const formatDocument = (value) => {
    const digits = onlyDigits(value).slice(0, 14);

    if (digits.length <= 11) {
        let out = digits;

        if (digits.length > 3) {
            out = `${digits.slice(0, 3)}.${digits.slice(3)}`;
        }
        if (digits.length > 6) {
            out = `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6)}`;
        }
        if (digits.length > 9) {
            out = `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
        }

        return out;
    }

    let out = digits;

    if (digits.length > 2) {
        out = `${digits.slice(0, 2)}.${digits.slice(2)}`;
    }
    if (digits.length > 5) {
        out = `${digits.slice(0, 2)}.${digits.slice(2, 5)}.${digits.slice(5)}`;
    }
    if (digits.length > 8) {
        out = `${digits.slice(0, 2)}.${digits.slice(2, 5)}.${digits.slice(5, 8)}/${digits.slice(8)}`;
    }
    if (digits.length > 12) {
        out = `${digits.slice(0, 2)}.${digits.slice(2, 5)}.${digits.slice(5, 8)}/${digits.slice(8, 12)}-${digits.slice(12)}`;
    }

    return out;
};

const applyMask = (input) => {
    const type = input.getAttribute('data-mask');

    if (type === 'telefone') {
        input.value = formatPhone(input.value);
    } else if (type === 'documento') {
        input.value = formatDocument(input.value);
    }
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

const fillForm = (form, data) => {
    ['nome', 'email', 'telefone', 'documento', 'cidade', 'uf', 'observacoes'].forEach((field) => {
        const input = form.elements.namedItem(field);

        if (input !== null && 'value' in input) {
            input.value = data[field] ?? '';
        }
    });

    const cityUf = form.querySelector('[data-city-uf]');

    if (cityUf !== null) {
        const city = cityUf.querySelector('[data-city-uf-city-display]');
        const uf = cityUf.querySelector('[data-city-uf-uf-display]');

        if (city instanceof HTMLInputElement) {
            city.value = data.cidade ?? '';
        }

        if (uf instanceof HTMLInputElement) {
            uf.value = data.uf ?? '';
        }

        cityUf.dispatchEvent(new CustomEvent('cityuf:refresh', { bubbles: true }));
    }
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
    const input = root.querySelector('[data-client-search]');

    if (input === null) {
        return;
    }

    const form = input.closest('form');
    let timer = null;

    if (form === null) {
        return;
    }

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
};

const initMasks = (dialog) => {
    dialog.querySelectorAll('[data-mask]').forEach((input) => {
        input.addEventListener('input', () => applyMask(input));
        applyMask(input);
    });
};

const initClientDialog = (root) => {
    const dialog = root.querySelector('[data-client-dialog]');

    if (dialog === null) {
        return;
    }

    const form = dialog.querySelector('[data-client-form]');
    const title = dialog.querySelector('[data-client-dialog-title]');
    const submit = form !== null ? form.querySelector('[type="submit"]') : null;
    const base = root.getAttribute('data-client-base') || '/clientes';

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
            title.textContent = editing ? 'Editar cliente' : 'Novo cliente';
        }

        if (submit !== null) {
            submit.textContent = editing ? 'Salvar alterações' : 'Cadastrar cliente';
            submit.removeAttribute('data-submitting');
            submit.disabled = false;
        }

        fillForm(form, editing ? data : {});

        openDialog(dialog);
        focusFirst(dialog);
    };

    root.querySelectorAll('[data-client-new]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            setMode('novo');
        });
    });

    root.querySelectorAll('[data-client-edit]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            setMode('editar', {
                id: link.dataset.clientId ?? '',
                nome: link.dataset.clientNome ?? '',
                email: link.dataset.clientEmail ?? '',
                telefone: link.dataset.clientTelefone ?? '',
                documento: link.dataset.clientDocumento ?? '',
                cidade: link.dataset.clientCidade ?? '',
                uf: link.dataset.clientUf ?? '',
                observacoes: link.dataset.clientObservacoes ?? '',
            });
        });
    });

    dialog.querySelectorAll('[data-client-close]').forEach((button) => {
        button.addEventListener('click', () => closeDialog(dialog));
    });

    if (form !== null) {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[data-mask]').forEach((input) => {
                input.value = onlyDigits(input.value);
            });

            if (submit !== null && submit.dataset.submitting !== '1') {
                submit.dataset.submitting = '1';
                submit.disabled = true;
            }
        });
    }

    if (dialog.getAttribute('data-open') === '1') {
        openDialog(dialog);
        focusFirst(dialog);
    }
};

const initDeleteDialog = (root) => {
    const dialog = root.querySelector('[data-delete-dialog]');

    if (dialog === null) {
        return;
    }

    const form = dialog.querySelector('[data-delete-form]');
    const name = dialog.querySelector('[data-delete-name]');
    const warning = dialog.querySelector('[data-delete-warning]');
    const submit = form !== null ? form.querySelector('[type="submit"]') : null;

    const prepare = (id, nome, negocios, action) => {
        if (form !== null && typeof action === 'string' && action !== '') {
            form.action = action;
        }

        if (name !== null) {
            name.textContent = nome || 'este cliente';
        }

        if (warning !== null) {
            if (negocios > 0) {
                warning.hidden = false;
                warning.textContent = `Este cliente possui ${negocios} ${negocios === 1 ? 'negócio vinculado' : 'negócios vinculados'} e não poderá ser excluído.`;
            } else {
                warning.hidden = true;
                warning.textContent = '';
            }
        }

        if (submit !== null) {
            submit.removeAttribute('data-submitting');
            submit.disabled = false;
        }

        if (id !== null && id !== '') {
            form?.setAttribute('data-client-id', String(id));
        }

        openDialog(dialog);
        focusFirst(dialog);
    };

    root.querySelectorAll('[data-client-delete]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            prepare(
                link.dataset.clientId ?? '',
                link.dataset.clientNome ?? '',
                Number.parseInt(link.dataset.clientNegocios ?? '0', 10) || 0,
                link.dataset.clientDeleteUrl ?? ''
            );
        });
    });

    dialog.querySelectorAll('[data-delete-close]').forEach((button) => {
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

export function initClients() {
    const root = document.querySelector('[data-clients]');

    if (root === null) {
        return;
    }

    initSearch(root);
    initMasks(root);
    initClientDialog(root);
    initDeleteDialog(root);
}

// A página carrega este módulo diretamente, sem depender do app.js do shell.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initClients, { once: true });
} else {
    initClients();
}
