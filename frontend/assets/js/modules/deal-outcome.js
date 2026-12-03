/**
 * Ganho e perda do negócio — modais, POST AJAX e fallback POST (TASK-18).
 *
 * O fragmento é carregado no encaixe `#deal-actions`. Sem JavaScript, os
 * formulários fazem POST tradicional. Com JavaScript, os mesmos endpoints são
 * chamados em JSON; erros 409/422 permanecem no modal e o sucesso atualiza a
 * barra de ações (status) e mostra um toast acessível.
 */

const FALLBACK_MESSAGE = 'Não foi possível concluir a ação. Tente novamente.';

const clearErrors = (form, feedback) => {
    form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
        input.removeAttribute('aria-invalid');
    });

    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
    }
};

const showErrors = (form, feedback, payload) => {
    const fields = payload?.error?.fields;
    const messages = [];

    if (fields !== null && typeof fields === 'object') {
        Object.entries(fields).forEach(([name, text]) => {
            const input = form.elements.namedItem(name);

            if (input instanceof HTMLElement) {
                input.setAttribute('aria-invalid', 'true');
            }

            if (text) {
                messages.push(String(text));
            }
        });
    }

    if (feedback instanceof HTMLElement) {
        feedback.hidden = false;
        feedback.textContent = messages[0] || payload?.error?.message || FALLBACK_MESSAGE;
    }
};

const showToast = (root, message) => {
    const toast = root.querySelector('[data-outcome-toast]');

    if (!(toast instanceof HTMLElement) || message === '') {
        return;
    }

    toast.textContent = message;
    toast.hidden = false;
};

const openDialog = (dialog, trigger = null) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    dialog.__outcomeTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

    const form = dialog.querySelector('[data-outcome-dialog-form]');

    if (form instanceof HTMLFormElement) {
        form.reset();
        clearErrors(form, form.querySelector('[data-outcome-feedback]'));
    }

    if (typeof dialog.__resetLossReasons === 'function') {
        dialog.__resetLossReasons();
    }

    if (dialog.hasAttribute('open')) {
        dialog.removeAttribute('open');
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    const first = [...dialog.querySelectorAll('input:not([type="hidden"]), textarea, select, button')]
        .find((element) => element.getClientRects().length > 0 && !element.disabled)
        ?? dialog.querySelector('.deal-outcome-dialog__action--primary, .deal-outcome-dialog__action--danger');

    if (first instanceof HTMLElement) {
        first.focus();
    }
};

const closeDialog = (dialog, restoreFocus = true) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }

    const trigger = dialog.__outcomeTrigger;

    if (restoreFocus && trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const setBusy = (button, busy) => {
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    if (busy) {
        button.dataset.submitting = '1';
        button.disabled = true;
        return;
    }

    delete button.dataset.submitting;
    button.disabled = false;
};

const sendJson = async (url, body) => {
    const response = await fetch(url, {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    let payload = null;

    try {
        payload = await response.json();
    } catch (error) {
        payload = null;
    }

    if (!response.ok || payload === null || payload.ok !== true) {
        const failure = new Error('request_failed');
        failure.payload = payload;
        failure.status = response.status;
        throw failure;
    }

    return payload;
};

const requestJson = async (form) => sendJson(form.action, new FormData(form));

const refreshSection = async (root, message) => {
    const url = root.getAttribute('data-actions-url') || '';

    if (url === '') {
        window.location.reload();
        return;
    }

    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('reload_failed');
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const next = doc.querySelector('[data-deal-outcome]');

        if (!(next instanceof HTMLElement)) {
            throw new Error('invalid_payload');
        }

        root.replaceWith(next);
        setupRoot(next);
        showToast(next, message);
        next.scrollIntoView({ block: 'nearest' });
    } catch (error) {
        const detail = root.getAttribute('data-detail-url') || window.location.href;
        window.location.assign(detail);
    }
};

const reasonRow = (reason, reasonsUrl) => {
    const nome = String(reason?.nome ?? '');
    const id = reason?.id !== null && reason?.id !== undefined ? String(reason.id) : '';

    if (nome === '' || id === '') {
        return null;
    }

    const row = document.createElement('li');
    row.className = 'deal-outcome-reason is-custom';
    row.setAttribute('data-loss-reason', '');
    row.setAttribute('data-reason-id', id);
    row.setAttribute('data-reason-name', nome);
    row.setAttribute('data-reason-custom', '1');
    row.setAttribute('data-delete-url', reason?.delete_url
        ? String(reason.delete_url)
        : `${reasonsUrl}/${encodeURIComponent(id)}/excluir`);

    const label = document.createElement('label');
    label.className = 'deal-outcome-reason__label';

    const input = document.createElement('input');
    input.className = 'deal-outcome-reason__input';
    input.type = 'checkbox';
    input.name = 'motivo_perda[]';
    input.value = nome;
    input.setAttribute('data-loss-reason-check', '');

    const box = document.createElement('span');
    box.className = 'deal-outcome-reason__box';
    box.setAttribute('aria-hidden', 'true');

    const name = document.createElement('span');
    name.className = 'deal-outcome-reason__name';
    name.textContent = nome;

    const badge = document.createElement('span');
    badge.className = 'deal-outcome-reason__badge';
    badge.textContent = 'Criado por você';

    label.append(input, box, name, badge);

    const remove = document.createElement('button');
    remove.className = 'deal-outcome-reason__delete';
    remove.type = 'button';
    remove.setAttribute('data-loss-reason-delete', '');
    remove.setAttribute('aria-label', `Excluir motivo ${nome}`);
    remove.innerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 4h10M6 4V2.5A.5.5 0 0 1 6.5 2h3a.5.5 0 0 1 .5.5V4m-6 0 .5 9a1 1 0 0 0 1 1h5a1 1 0 0 0 1-1L12 4M6.5 7v4M9.5 7v4" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    row.append(label, remove);

    return row;
};

const setupLossReasons = (root) => {
    const dialog = root.querySelector('[data-outcome-dialog="perda"]');
    const container = dialog instanceof HTMLDialogElement
        ? dialog.querySelector('[data-loss-reasons]')
        : null;
    const form = dialog instanceof HTMLDialogElement
        ? dialog.querySelector('[data-outcome-dialog-form="perda"]')
        : null;

    if (!(dialog instanceof HTMLDialogElement)
        || !(container instanceof HTMLElement)
        || !(form instanceof HTMLFormElement)) {
        return;
    }

    const list = container.querySelector('[data-loss-reason-list]');
    const addButton = container.querySelector('[data-loss-reason-add]');
    const createBox = container.querySelector('[data-loss-reason-create]');
    const titleInput = container.querySelector('[data-loss-reason-title]');
    const createButton = container.querySelector('[data-loss-reason-submit]');
    const feedback = container.querySelector('[data-loss-reason-feedback]');
    const bulkButton = container.querySelector('[data-loss-reason-bulk]');
    const lossSubmit = dialog.querySelector('[data-outcome-loss-submit]');

    if (!(list instanceof HTMLElement)
        || !(addButton instanceof HTMLButtonElement)
        || !(createBox instanceof HTMLElement)
        || !(titleInput instanceof HTMLInputElement)
        || !(bulkButton instanceof HTMLButtonElement)) {
        return;
    }

    const csrf = () => {
        const input = form.elements.namedItem('_csrf');

        return input instanceof HTMLInputElement ? input.value : '';
    };

    const setFeedback = (message = '') => {
        if (!(feedback instanceof HTMLElement)) {
            return;
        }

        feedback.textContent = message;
        feedback.hidden = message === '';
    };

    const sync = () => {
        const rows = [...list.querySelectorAll('[data-loss-reason]')];
        const selected = [];

        rows.forEach((row) => {
            const check = row.querySelector('[data-loss-reason-check]');
            const checked = check instanceof HTMLInputElement && check.checked;

            row.classList.toggle('is-selected', checked);

            if (checked) {
                selected.push(row);
            }
        });

        const customSelected = selected.filter((row) => row.getAttribute('data-reason-custom') === '1');
        const showBulk = selected.length > 1 && customSelected.length > 0;

        bulkButton.hidden = !showBulk;
        bulkButton.textContent = `Remover selecionados (${selected.length})`;

        if (lossSubmit instanceof HTMLButtonElement && lossSubmit.dataset.submitting !== '1') {
            lossSubmit.disabled = selected.length === 0;
        }
    };

    const showCreate = (show) => {
        createBox.hidden = !show;
        addButton.setAttribute('aria-expanded', show ? 'true' : 'false');
        titleInput.value = '';
        titleInput.removeAttribute('aria-invalid');
        setFeedback('');

        if (show) {
            titleInput.focus();
        }
    };

    const createReason = async () => {
        const nome = titleInput.value.trim();

        if (nome.length < 3) {
            titleInput.setAttribute('aria-invalid', 'true');
            setFeedback('Informe o nome do motivo.');
            titleInput.focus();
            return;
        }

        titleInput.removeAttribute('aria-invalid');
        setFeedback('');
        setBusy(createButton, true);

        try {
            const body = new FormData();
            body.append('_csrf', csrf());
            body.append('titulo', nome);

            const payload = await sendJson(container.getAttribute('data-reasons-url') || '', body);
            const row = reasonRow(payload?.data, container.getAttribute('data-reasons-url') || '');

            if (!(row instanceof HTMLElement)) {
                throw new Error('invalid_payload');
            }

            list.appendChild(row);

            const check = row.querySelector('[data-loss-reason-check]');

            if (check instanceof HTMLInputElement) {
                check.checked = true;
            }

            showCreate(false);
            sync();

            if (check instanceof HTMLInputElement) {
                check.focus();
            }
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                setFeedback(FALLBACK_MESSAGE);
                return;
            }

            const mensagem = error.payload?.error?.fields?.titulo
                || error.payload?.error?.message
                || FALLBACK_MESSAGE;

            setFeedback(String(mensagem));
        } finally {
            setBusy(createButton, false);
        }
    };

    const deleteReason = async (button) => {
        const row = button.closest('[data-loss-reason]');

        if (!(row instanceof HTMLElement) || row.getAttribute('data-reason-custom') !== '1') {
            return;
        }

        const url = row.getAttribute('data-delete-url') || '';

        if (url === '') {
            return;
        }

        setBusy(button, true);
        setFeedback('');

        try {
            const body = new FormData();
            body.append('_csrf', csrf());
            await sendJson(url, body);
            row.remove();
            sync();
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                setFeedback(FALLBACK_MESSAGE);
                return;
            }

            setFeedback(String(error.payload?.error?.message || FALLBACK_MESSAGE));
            setBusy(button, false);
        }
    };

    const removeSelected = async () => {
        const rows = [...list.querySelectorAll('[data-loss-reason]')];
        const selected = rows.filter((row) => {
            const check = row.querySelector('[data-loss-reason-check]');

            return check instanceof HTMLInputElement && check.checked;
        });
        const custom = selected.filter((row) => row.getAttribute('data-reason-custom') === '1');
        const ids = custom
            .map((row) => row.getAttribute('data-reason-id') || '')
            .filter((id) => id !== '');

        if (ids.length === 0) {
            selected.forEach((row) => {
                const check = row.querySelector('[data-loss-reason-check]');

                if (check instanceof HTMLInputElement) {
                    check.checked = false;
                }
            });
            sync();
            return;
        }

        setBusy(bulkButton, true);
        setFeedback('');

        try {
            const body = new FormData();
            body.append('_csrf', csrf());
            ids.forEach((id) => body.append('motivos[]', id));

            const payload = await sendJson(container.getAttribute('data-bulk-delete-url') || '', body);
            const deleted = Array.isArray(payload?.data?.ids)
                ? payload.data.ids.map(String)
                : ids;

            custom
                .filter((row) => deleted.includes(row.getAttribute('data-reason-id') || ''))
                .forEach((row) => row.remove());

            selected.forEach((row) => {
                const check = row.querySelector('[data-loss-reason-check]');

                if (check instanceof HTMLInputElement && !row.isConnected) {
                    return;
                }

                if (check instanceof HTMLInputElement) {
                    check.checked = false;
                }
            });

            sync();
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                setFeedback(FALLBACK_MESSAGE);
                return;
            }

            setFeedback(String(error.payload?.error?.message || FALLBACK_MESSAGE));
        } finally {
            setBusy(bulkButton, false);
            sync();
        }
    };

    addButton.addEventListener('click', () => showCreate(createBox.hidden));

    createButton?.addEventListener('click', () => {
        void createReason();
    });

    titleInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            void createReason();
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            showCreate(false);
            addButton.focus();
        }
    });

    list.addEventListener('change', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-loss-reason-check]')) {
            sync();
        }
    });

    container.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const remove = event.target.closest('[data-loss-reason-delete]');

        if (remove instanceof HTMLButtonElement) {
            event.preventDefault();
            void deleteReason(remove);
            return;
        }

        if (event.target.closest('[data-loss-reason-bulk]') !== null) {
            event.preventDefault();
            void removeSelected();
        }
    });

    dialog.__resetLossReasons = () => {
        showCreate(false);
        setFeedback('');
        sync();
    };

    sync();
};

const setupDialog = (root, kind) => {
    const dialog = root.querySelector(`[data-outcome-dialog="${kind}"]`);
    const form = dialog instanceof HTMLDialogElement
        ? dialog.querySelector(`[data-outcome-dialog-form="${kind}"]`)
        : null;

    if (!(dialog instanceof HTMLDialogElement) || !(form instanceof HTMLFormElement)) {
        return;
    }

    const feedback = form.querySelector('[data-outcome-feedback]');
    const submit = form.querySelector('button[type="submit"]');

    root.querySelectorAll(`[data-outcome-open="${kind}"]`).forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            if (trigger instanceof HTMLButtonElement && trigger.disabled) {
                return;
            }

            event.preventDefault();
            openDialog(dialog, trigger);
        });
    });

    dialog.querySelectorAll('[data-outcome-close]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            closeDialog(dialog);
        });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog(dialog);
        }
    });

    dialog.addEventListener('close', () => {
        const trigger = dialog.__outcomeTrigger;

        if (trigger instanceof HTMLElement && document.contains(trigger)) {
            trigger.focus();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submit instanceof HTMLButtonElement && submit.dataset.submitting === '1') {
            return;
        }

        setBusy(submit, true);
        clearErrors(form, feedback);

        try {
            const payload = await requestJson(form, submit);
            const status = String(payload?.data?.status ?? '');

            closeDialog(dialog, false);

            if (status === 'ganho' || status === 'perdido') {
                const funnelUrl = root.getAttribute('data-funnel-url') || '';

                if (funnelUrl !== '') {
                    window.location.assign(funnelUrl);
                    return;
                }
            }

            await refreshSection(root, String(payload.message ?? ''));
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                form.submit();
                return;
            }

            showErrors(form, feedback, error.payload);
            setBusy(submit, false);

            if (error.status === 409 && error.payload?.error?.code === 'TERMINAL') {
                closeDialog(dialog, false);
                await refreshSection(root, error.payload?.error?.message || FALLBACK_MESSAGE);
            }
        }
    });
};

const setupForms = (root) => {
    root.querySelectorAll('[data-outcome-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        form.addEventListener('submit', (event) => {
            const kind = form.getAttribute('data-outcome-form') || '';

            if (kind === '' || root.querySelector(`[data-outcome-dialog="${kind}"]`) === null) {
                return;
            }

            event.preventDefault();

            const trigger = form.querySelector('[data-outcome-open]');
            const dialog = root.querySelector(`[data-outcome-dialog="${kind}"]`);

            if (dialog instanceof HTMLDialogElement) {
                openDialog(dialog, trigger instanceof HTMLElement ? trigger : form);
            }
        });
    });
};

const setupRoot = (root) => {
    if (!(root instanceof HTMLElement) || root.dataset.outcomeReady === '1') {
        return;
    }

    root.dataset.outcomeReady = '1';
    setupForms(root);
    setupLossReasons(root);
    setupDialog(root, 'ganho');
    setupDialog(root, 'perda');
};

const scan = () => {
    document.querySelectorAll('[data-deal-outcome]').forEach(setupRoot);
};

let started = false;

export function initDealOutcome() {
    if (started) {
        return;
    }

    started = true;
    scan();

    if (typeof MutationObserver !== 'function' || document.body === null) {
        return;
    }

    const observer = new MutationObserver(() => scan());
    observer.observe(document.body, { childList: true, subtree: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDealOutcome, { once: true });
} else {
    initDealOutcome();
}
