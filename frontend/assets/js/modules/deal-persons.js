/**
 * Pessoas do negócio (TASK-17).
 *
 * A aba é carregada de forma assíncrona, por isso o módulo usa delegação de
 * eventos no documento. Sem JavaScript, o formulário de cadastro faz POST
 * tradicional. Com JavaScript, o modal envia JSON e a seção é recarregada sem
 * sair do detalhe. A exclusão sempre passa pelo diálogo de confirmação e o foco
 * volta ao botão que abriu o modal.
 */

const DEFAULT_CREATE_ERROR = 'Não foi possível cadastrar o contato. Tente novamente.';
const DEFAULT_DELETE_ERROR = 'Não foi possível excluir o contato. Tente novamente.';

const elementFrom = (target) => (target instanceof Element ? target : null);

const clearErrors = (form) => {
    form.querySelectorAll('[data-person-error]').forEach((error) => {
        error.textContent = '';
        error.hidden = true;
    });

    form.querySelectorAll('[data-person-field]').forEach((field) => {
        field.removeAttribute('aria-invalid');
    });

    const feedback = form.querySelector('[data-person-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.textContent = '';
        feedback.hidden = true;
    }
};

const showErrors = (form, fields, message) => {
    let first = null;

    Object.entries(fields || {}).forEach(([name, text]) => {
        const error = form.querySelector(`[data-person-error="${name}"]`);
        const field = form.querySelector(`[data-person-field="${name}"]`);

        if (error instanceof HTMLElement) {
            error.textContent = String(text ?? '');
            error.hidden = false;
        }

        if (field instanceof HTMLElement) {
            field.setAttribute('aria-invalid', 'true');
            first = first ?? field;
        }
    });

    const feedback = form.querySelector('[data-person-feedback]');

    if (feedback instanceof HTMLElement && message !== '') {
        feedback.textContent = message;
        feedback.hidden = false;
    }

    if (first instanceof HTMLElement) {
        first.focus();
    }
};

const setBusy = (button, busy, label) => {
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    if (busy) {
        button.dataset.idleLabel = button.textContent || '';
        button.disabled = true;
        button.textContent = label || 'Salvando…';
        return;
    }

    button.disabled = false;
    button.textContent = button.dataset.idleLabel || 'Adicionar contato';
};

const bindDialog = (dialog) => {
    if (dialog.dataset.personBound === '1') {
        return;
    }

    dialog.dataset.personBound = '1';

    dialog.addEventListener('close', () => {
        const trigger = dialog.__personTrigger;

        if (trigger instanceof HTMLElement && document.contains(trigger)) {
            trigger.focus();
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog(dialog);
        }
    });
};

const openDialog = (dialog, trigger, focusSelector) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    bindDialog(dialog);
    dialog.__personTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

    if (dialog.open) {
        dialog.close();
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    const focusTarget = focusSelector === undefined
        ? dialog.querySelector('input:not([type="hidden"]), textarea, select, button')
        : dialog.querySelector(focusSelector);

    if (focusTarget instanceof HTMLElement) {
        focusTarget.focus();
    }
};

const closeDialog = (dialog) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
        return;
    }

    dialog.removeAttribute('open');

    const trigger = dialog.__personTrigger;

    if (trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const resetCreateForm = (root) => {
    const dialog = root.querySelector('[data-person-dialog]');
    const form = dialog instanceof HTMLElement ? dialog.querySelector('[data-person-form]') : null;
    const warning = dialog instanceof HTMLElement
        ? dialog.querySelector('[data-person-email-warning]')
        : null;

    if (form instanceof HTMLFormElement) {
        form.reset();
        delete form.dataset.submitting;
        clearErrors(form);
    }

    if (warning instanceof HTMLElement) {
        warning.hidden = true;
    }
};

const updateEmailWarning = (root, form) => {
    const input = form.elements.namedItem('email');
    const warning = form.querySelector('[data-person-email-warning]');

    if (!(input instanceof HTMLInputElement) || !(warning instanceof HTMLElement)) {
        return;
    }

    const email = input.value.trim().toLowerCase();

    if (email === '') {
        warning.hidden = true;
        return;
    }

    const repeated = [...root.querySelectorAll('[data-person-item]')].some(
        (item) => item.getAttribute('data-person-email') === email
    );

    warning.hidden = !repeated;
};

const showToast = (root, message) => {
    const toast = root.querySelector('[data-person-toast]');

    if (!(toast instanceof HTMLElement) || message === '') {
        return;
    }

    toast.textContent = message;
    toast.hidden = false;
};

const refreshSection = async (root, message) => {
    const url = root.getAttribute('data-persons-url') || '';

    if (url === '') {
        window.location.reload();
        return;
    }

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        window.location.reload();
        return;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const next = doc.querySelector('[data-persons-root]');

    if (!(next instanceof HTMLElement)) {
        window.location.reload();
        return;
    }

    root.replaceWith(next);
    showToast(next, message);

    const add = next.querySelector('[data-person-open]');

    if (add instanceof HTMLElement) {
        add.focus();
    }
};

const submitCreate = async (event, form) => {
    event.preventDefault();

    const root = form.closest('[data-persons-root]');

    if (!(root instanceof HTMLElement) || form.dataset.submitting === '1') {
        return;
    }

    clearErrors(form);
    form.dataset.submitting = '1';

    const submit = form.querySelector('[data-person-submit]');
    setBusy(submit, true);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => null);

        if (!response.ok || payload === null || payload.ok !== true) {
            const error = payload !== null && typeof payload === 'object' ? payload.error : null;
            showErrors(
                form,
                error !== null && typeof error === 'object' ? error.fields : {},
                error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_CREATE_ERROR)
                    : DEFAULT_CREATE_ERROR
            );
            return;
        }

        const dialog = form.closest('dialog');

        if (dialog instanceof HTMLDialogElement) {
            closeDialog(dialog);
        }

        await refreshSection(root, String(payload.message || 'Contato cadastrado.'));
    } catch (error) {
        showErrors(form, {}, DEFAULT_CREATE_ERROR);
    } finally {
        form.dataset.submitting = '0';
        setBusy(submit, false);
    }
};

const submitDelete = async (event, form) => {
    event.preventDefault();

    const dialog = form.closest('dialog');
    const root = form.closest('[data-persons-root]');

    if (!(root instanceof HTMLElement) || form.dataset.submitting === '1') {
        return;
    }

    if (form.dataset.personDeleteUrl === undefined || form.dataset.personDeleteUrl === '') {
        return;
    }

    form.dataset.submitting = '1';

    const feedback = form.querySelector('[data-person-delete-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.textContent = '';
        feedback.hidden = true;
    }

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => null);

        if (!response.ok || payload === null || payload.ok !== true) {
            const error = payload !== null && typeof payload === 'object' ? payload.error : null;

            if (feedback instanceof HTMLElement) {
                feedback.textContent = error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_DELETE_ERROR)
                    : DEFAULT_DELETE_ERROR;
                feedback.hidden = false;
            }
            return;
        }

        if (dialog instanceof HTMLDialogElement) {
            closeDialog(dialog);
        }

        await refreshSection(root, String(payload.message || 'Contato excluído.'));
    } catch (error) {
        if (feedback instanceof HTMLElement) {
            feedback.textContent = DEFAULT_DELETE_ERROR;
            feedback.hidden = false;
        }
    } finally {
        form.dataset.submitting = '0';
    }
};

export function initDealPersons() {
    document.addEventListener('click', (event) => {
        const target = elementFrom(event.target);

        if (target === null) {
            return;
        }

        const open = target.closest('[data-person-open]');
        const remove = target.closest('[data-person-delete]');
        const close = target.closest('[data-person-close]');
        const closeDelete = target.closest('[data-person-delete-close]');

        if (open instanceof HTMLElement) {
            event.preventDefault();

            const root = open.closest('[data-persons-root]');
            const dialog = root instanceof HTMLElement ? root.querySelector('[data-person-dialog]') : null;

            if (root instanceof HTMLElement && dialog instanceof HTMLDialogElement) {
                resetCreateForm(root);
                openDialog(dialog, open, '[data-person-field="nome"]');
            }
            return;
        }

        if (remove instanceof HTMLElement) {
            event.preventDefault();

            const root = remove.closest('[data-persons-root]');
            const dialog = root instanceof HTMLElement
                ? root.querySelector('[data-person-delete-dialog]')
                : null;

            if (!(root instanceof HTMLElement) || !(dialog instanceof HTMLDialogElement)) {
                return;
            }

            const form = dialog.querySelector('[data-person-delete-form]');
            const name = dialog.querySelector('[data-person-delete-name]');
            const feedback = dialog.querySelector('[data-person-delete-feedback]');
            const action = remove.getAttribute('data-person-action') || '';

            if (!(form instanceof HTMLFormElement) || action === '') {
                return;
            }

            form.action = action;
            form.dataset.personDeleteUrl = action;
            delete form.dataset.submitting;

            if (name instanceof HTMLElement) {
                name.textContent = remove.getAttribute('data-person-name') || 'este contato';
            }

            if (feedback instanceof HTMLElement) {
                feedback.textContent = '';
                feedback.hidden = true;
            }

            openDialog(dialog, remove, '[data-person-delete-close]');
            return;
        }

        if (close instanceof HTMLElement) {
            event.preventDefault();

            const dialog = close.closest('dialog');

            if (dialog instanceof HTMLDialogElement) {
                closeDialog(dialog);
            }
            return;
        }

        if (closeDelete instanceof HTMLElement) {
            event.preventDefault();

            const dialog = closeDelete.closest('dialog');

            if (dialog instanceof HTMLDialogElement) {
                closeDialog(dialog);
            }
        }
    });

    document.addEventListener('input', (event) => {
        const target = elementFrom(event.target);
        const form = target?.closest('[data-person-form]');
        const root = target?.closest('[data-persons-root]');

        if (form instanceof HTMLFormElement
            && root instanceof HTMLElement
            && target instanceof HTMLElement
            && target.matches('[data-person-field="email"]')) {
            updateEmailWarning(root, form);
        }
    });

    document.addEventListener('submit', (event) => {
        const form = elementFrom(event.target)?.closest('[data-person-form]');

        if (form instanceof HTMLFormElement) {
            void submitCreate(event, form);
            return;
        }

        const deleteForm = elementFrom(event.target)?.closest('[data-person-delete-form]');

        if (deleteForm instanceof HTMLFormElement) {
            void submitDelete(event, deleteForm);
        }
    });
}
