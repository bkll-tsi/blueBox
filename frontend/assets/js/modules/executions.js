/**
 * Serviços em execução — filtros e atualização de status (TASK-19).
 *
 * Sem JavaScript, os filtros funcionam por GET e o link "Atualizar status"
 * abre a mesma página com o diálogo visível; o formulário segue por POST
 * tradicional. Com JavaScript, a atualização usa o mesmo endpoint em JSON e
 * atualiza a linha, o prazo, o atraso e os indicadores sem recarregar a tela.
 */

const FALLBACK_MESSAGE = 'Não foi possível atualizar a execução. Tente novamente.';
const ACTIVE_STATUSES = ['planejado', 'em_execucao', 'pausado'];

const onlyText = (value) => String(value ?? '').trim();

const todayIso = () => {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

const formatDateBr = (value) => {
    const text = onlyText(value);

    if (text === '') {
        return '—';
    }

    const [date] = text.split(' ');
    const parts = date.split('-');

    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : '—';
};

const parseTransitions = (root) => {
    try {
        const parsed = JSON.parse(root.getAttribute('data-execution-transitions') || '{}');

        return parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
    } catch (error) {
        return {};
    }
};

const openDialog = (dialog, trigger = null) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    dialog.__executionTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

    if (dialog.hasAttribute('open')) {
        dialog.removeAttribute('open');
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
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

    const trigger = dialog.__executionTrigger;

    if (restoreFocus && trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const clearFeedback = (form) => {
    const feedback = form.querySelector('[data-execution-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
    }

    form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
        input.removeAttribute('aria-invalid');
    });
};

const showFeedback = (form, message) => {
    const feedback = form.querySelector('[data-execution-feedback]');

    if (!(feedback instanceof HTMLElement) || message === '') {
        return;
    }

    feedback.textContent = message;
    feedback.hidden = false;
};

const setBusy = (form, busy) => {
    const button = form.querySelector('[type="submit"]');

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

const updateCsrf = (root, token) => {
    if (typeof token !== 'string' || token === '') {
        return;
    }

    root.querySelectorAll('input[name="_csrf"]').forEach((input) => {
        if (input instanceof HTMLInputElement) {
            input.value = token;
        }
    });
};

const filterStatusOptions = (select, transitions, status) => {
    if (!(select instanceof HTMLSelectElement)) {
        return;
    }

    const allowed = Array.isArray(transitions[status]) ? transitions[status] : [];
    let first = '';

    [...select.options].forEach((option) => {
        const enabled = allowed.includes(option.value);
        option.disabled = !enabled;

        if (enabled && first === '') {
            first = option.value;
        }
    });

    select.value = first;
};

const prepareDialog = (dialog, form, transitions, trigger) => {
    const status = onlyText(trigger.getAttribute('data-execution-status'));
    const select = form.querySelector('[data-execution-status-select]');
    const observations = form.querySelector('[data-execution-observations]');
    const title = dialog.querySelector('[data-execution-dialog-title]');
    const subtitle = dialog.querySelector('[data-execution-dialog-service]');
    const current = dialog.querySelector('[data-execution-current-label]');
    const action = onlyText(trigger.getAttribute('data-execution-url'));

    form.reset();
    clearFeedback(form);
    setBusy(form, false);

    if (action !== '') {
        form.action = action;
    }

    form.dataset.currentStatus = status;

    if (title instanceof HTMLElement) {
        title.textContent = 'Atualizar status';
    }

    if (subtitle instanceof HTMLElement) {
        subtitle.textContent = onlyText(trigger.getAttribute('data-execution-servico'));
    }

    if (current instanceof HTMLElement) {
        const currentLabel = onlyText(trigger.getAttribute('data-execution-status-label')) || '—';
        current.textContent = currentLabel;
        current.className = 'executions-badge' + (status !== '' ? ` executions-badge--${status}` : '');
    }

    if (observations instanceof HTMLTextAreaElement) {
        observations.value = trigger.getAttribute('data-execution-observacoes') || '';
    }

    filterStatusOptions(select, transitions, status);

    openDialog(dialog, trigger);
};

const counterValue = (root, name) => {
    const wrapper = root.querySelector(`[data-execution-counter="${name}"]`);
    const value = wrapper instanceof HTMLElement ? wrapper.querySelector('.kpi-card__value') : null;

    return value instanceof HTMLElement ? Number.parseInt(value.textContent || '0', 10) || 0 : 0;
};

const setCounter = (root, name, value) => {
    const wrapper = root.querySelector(`[data-execution-counter="${name}"]`);
    const target = wrapper instanceof HTMLElement ? wrapper.querySelector('.kpi-card__value') : null;

    if (target instanceof HTMLElement) {
        target.textContent = String(Math.max(0, value));
    }
};

const adjustCounters = (root, oldStatus, newStatus, wasLate, isLate) => {
    if (oldStatus !== newStatus) {
        if (oldStatus === 'em_execucao') {
            setCounter(root, 'em_execucao', counterValue(root, 'em_execucao') - 1);
        }
        if (newStatus === 'em_execucao') {
            setCounter(root, 'em_execucao', counterValue(root, 'em_execucao') + 1);
        }

        if (oldStatus === 'pausado') {
            setCounter(root, 'pausados', counterValue(root, 'pausados') - 1);
        }
        if (newStatus === 'pausado') {
            setCounter(root, 'pausados', counterValue(root, 'pausados') + 1);
        }

        if (oldStatus === 'concluido') {
            setCounter(root, 'concluidos_mes', counterValue(root, 'concluidos_mes') - 1);
        }
        if (newStatus === 'concluido') {
            setCounter(root, 'concluidos_mes', counterValue(root, 'concluidos_mes') + 1);
        }
    }

    if (wasLate !== isLate) {
        setCounter(root, 'atrasados', counterValue(root, 'atrasados') + (isLate ? 1 : -1));
    }
};

const updateRow = (root, form, data) => {
    const row = root.querySelector(`[data-execution-row][data-execution-id="${data.id}"]`);

    if (!(row instanceof HTMLElement)) {
        return;
    }

    const oldStatus = onlyText(form.dataset.currentStatus);
    const newStatus = onlyText(data.status);
    const select = form.querySelector('[data-execution-status-select]');
    const selectedLabel = select instanceof HTMLSelectElement && select.selectedOptions[0] instanceof HTMLOptionElement
        ? select.selectedOptions[0].textContent
        : newStatus;
    const badge = row.querySelector('[data-execution-status-badge]');
    const statusCell = row.querySelector('[data-execution-status-cell]');
    const latePill = row.querySelector('[data-execution-late]');
    const deadline = row.querySelector('[data-execution-deadline]');
    const started = row.querySelector('[data-execution-started]');
    const openLink = row.querySelector('[data-execution-open]');
    const prazo = onlyText(row.getAttribute('data-execution-prazo'));
    const wasLate = latePill instanceof HTMLElement;
    const isLate = prazo !== '' && prazo < todayIso() && ACTIVE_STATUSES.includes(newStatus);
    const startedText = onlyText(data.iniciado_em);

    if (badge instanceof HTMLElement) {
        badge.className = `executions-badge executions-badge--${newStatus}`;
        badge.textContent = onlyText(selectedLabel) || newStatus;
    }

    if (started instanceof HTMLElement) {
        started.textContent = formatDateBr(startedText);
    }

    if (deadline instanceof HTMLElement) {
        deadline.classList.toggle('is-late', isLate);
    }

    if (isLate && !(latePill instanceof HTMLElement) && statusCell instanceof HTMLElement) {
        const pill = document.createElement('span');
        pill.className = 'executions-late';
        pill.setAttribute('data-execution-late', '');
        pill.textContent = 'Atrasada';
        statusCell.appendChild(pill);
    } else if (!isLate && latePill instanceof HTMLElement) {
        latePill.remove();
    }

    if (openLink instanceof HTMLElement && newStatus === 'cancelado') {
        const ended = document.createElement('span');
        ended.className = 'executions-readonly';
        ended.textContent = 'Encerrada';
        openLink.replaceWith(ended);
    } else if (openLink instanceof HTMLElement) {
        openLink.setAttribute('data-execution-status', newStatus);
        openLink.setAttribute('data-execution-status-label', onlyText(selectedLabel) || newStatus);
        openLink.setAttribute('data-execution-observacoes', form.querySelector('[data-execution-observations]')?.value || '');
    }

    adjustCounters(root, oldStatus, newStatus, wasLate, isLate);
};

const showToast = (root, message) => {
    const toast = root.querySelector('[data-execution-toast]');

    if (!(toast instanceof HTMLElement) || message === '') {
        return;
    }

    toast.textContent = message;
    toast.hidden = false;

    window.setTimeout(() => {
        toast.hidden = true;
    }, 6000);
};

const sendForm = async (form) => {
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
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

const initFilters = (root) => {
    root.querySelectorAll('[data-execution-filter]').forEach((field) => {
        field.addEventListener('change', () => {
            const form = field.closest('form');

            if (form instanceof HTMLFormElement && typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            }
        });
    });
};

const initDialog = (root, transitions) => {
    const dialog = root.querySelector('[data-execution-dialog]');

    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const form = dialog.querySelector('[data-execution-form]');

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    root.querySelectorAll('[data-execution-open]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            prepareDialog(dialog, form, transitions, trigger);
        });
    });

    dialog.querySelectorAll('[data-execution-close]').forEach((button) => {
        button.addEventListener('click', () => closeDialog(dialog));
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        clearFeedback(form);
        setBusy(form, true);

        try {
            const payload = await sendForm(form);
            updateCsrf(root, payload.csrf);
            updateRow(root, form, payload.data || {});
            closeDialog(dialog);
            showToast(root, payload.message || 'Status atualizado.');
        } catch (error) {
            const payload = error?.payload;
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

            showFeedback(form, messages[0] || payload?.error?.message || FALLBACK_MESSAGE);
            setBusy(form, false);
        }
    });

    if (dialog.hasAttribute('open')) {
        openDialog(dialog);
    }
};

export function initExecutions() {
    const root = document.querySelector('[data-executions]');

    if (root === null) {
        return;
    }

    initFilters(root);
    initDialog(root, parseTransitions(root));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initExecutions, { once: true });
} else {
    initExecutions();
}
