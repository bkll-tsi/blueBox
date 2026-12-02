/**
 * Proposta comercial do negócio (TASK-15).
 *
 * - aplica a máscara BRL no campo de valor;
 * - envia o formulário de nova proposta via fetch e atualiza a aba sem sair da
 *   página do negócio;
 * - permite ao convidado solicitar aprovação sem recarregar a página;
 * - destaca a proposta aberta a partir de uma atividade do painel.
 */

const onlyDigits = (value) => String(value ?? '').replace(/\D+/g, '');

const parseMoneyCents = (value) => {
    const digits = onlyDigits(value);

    if (digits === '') {
        return 0;
    }

    return Number.parseInt(digits, 10);
};

const parseQuantity = (value) => {
    const parsed = Number.parseFloat(String(value ?? '').replace(',', '.'));

    return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
};

const brl = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
});

const formatCents = (cents) => brl.format((Number(cents) || 0) / 100);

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

const sectionFor = (element) => element.closest('[data-proposals-url]');

const clearErrors = (form) => {
    form.querySelectorAll('[data-proposal-error]').forEach((error) => {
        error.textContent = '';
        error.hidden = true;
    });

    form.querySelectorAll('[data-proposal-field]').forEach((field) => {
        field.removeAttribute('aria-invalid');
    });

    const feedback = form.querySelector('[data-proposal-feedback]');
    if (feedback !== null) {
        feedback.textContent = '';
        feedback.hidden = true;
    }
};

const showErrors = (form, fields, message) => {
    let first = null;

    Object.entries(fields || {}).forEach(([name, text]) => {
        const error = form.querySelector(`[data-proposal-error="${name}"]`);
        const field = form.querySelector(`[data-proposal-field="${name}"]`)
            ?? (name === 'itens' ? form.querySelector('[data-proposal-item-field]') : null);

        if (error !== null) {
            error.textContent = String(text ?? '');
            error.hidden = false;
        }

        if (field !== null) {
            field.setAttribute('aria-invalid', 'true');
            first = first ?? field;
        }
    });

    if (message !== '') {
        const feedback = form.querySelector('[data-proposal-feedback]');
        if (feedback !== null) {
            feedback.textContent = message;
            feedback.hidden = false;
        }
    }

    if (first !== null && typeof first.focus === 'function') {
        first.focus();
    }
};

const showSectionMessage = (section, message, isError = false) => {
    const status = section.querySelector('[data-proposal-success]');

    if (status === null) {
        return;
    }

    status.textContent = message;
    status.hidden = false;
    status.classList.toggle('is-error', isError);
};

const recalcProposal = (form) => {
    const rows = [...form.querySelectorAll('[data-proposal-item]')];
    let subtotal = 0;

    rows.forEach((row) => {
        const qtyField = row.querySelector('[data-proposal-item-qty]');
        const valueField = row.querySelector('[data-proposal-item-value]');
        const totalField = row.querySelector('[data-proposal-item-total]');
        const qty = parseQuantity(qtyField instanceof HTMLInputElement ? qtyField.value : '0');
        const cents = parseMoneyCents(valueField instanceof HTMLInputElement ? valueField.value : '');
        const total = Math.round(qty * cents);

        subtotal += total;

        if (totalField instanceof HTMLElement) {
            totalField.textContent = formatCents(total);
        }
    });

    const discountField = form.querySelector('[data-proposal-discount]');
    const discountRaw = discountField instanceof HTMLInputElement
        ? Number.parseFloat(discountField.value.replace(',', '.'))
        : 0;
    const discount = Number.isFinite(discountRaw) ? Math.min(100, Math.max(0, discountRaw)) : 0;
    const discountCents = Math.round(subtotal * (discount / 100));
    const total = Math.max(0, subtotal - discountCents);

    const subtotalField = form.querySelector('[data-proposal-subtotal]');
    const totalField = form.querySelector('[data-proposal-total]');
    const costField = form.querySelector('[data-proposal-cost]');
    const marginField = form.querySelector('[data-proposal-margin]');
    const warning = form.querySelector('[data-proposal-margin-warning]');
    const cost = parseMoneyCents(costField instanceof HTMLInputElement ? costField.value : '');
    const margin = total > 0 && cost > 0 ? ((total - cost) / total) * 100 : null;

    if (subtotalField instanceof HTMLElement) {
        subtotalField.textContent = formatCents(subtotal);
    }

    if (totalField instanceof HTMLElement) {
        totalField.textContent = formatCents(total);
    }

    if (marginField instanceof HTMLElement) {
        marginField.textContent = margin === null ? '—' : `${Math.round(margin)}%`;
    }

    if (warning instanceof HTMLElement) {
        warning.hidden = margin === null || margin >= 22;
    }
};

const reindexItems = (form) => {
    form.querySelectorAll('[data-proposal-item]').forEach((row, index) => {
        row.querySelectorAll('input[data-proposal-item-field], input[data-proposal-item-qty], input[data-proposal-item-value]').forEach((input) => {
            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            if (input.hasAttribute('data-proposal-item-field')) {
                input.name = `itens[${index}][descricao]`;
                input.setAttribute('aria-label', `Descrição do item ${index + 1}`);
            } else if (input.hasAttribute('data-proposal-item-qty')) {
                input.name = `itens[${index}][quantidade]`;
                input.setAttribute('aria-label', `Quantidade do item ${index + 1}`);
            } else {
                input.name = `itens[${index}][valor_unitario]`;
                input.setAttribute('aria-label', `Valor unitário do item ${index + 1}`);
            }
        });

        const remove = row.querySelector('[data-proposal-item-remove]');
        if (remove instanceof HTMLElement) {
            remove.setAttribute('aria-label', `Remover item ${index + 1}`);
        }
    });
};

const clearItemRow = (row) => {
    row.querySelectorAll('input').forEach((input) => {
        if (input.hasAttribute('data-proposal-item-qty')) {
            input.value = '1';
        } else {
            input.value = '';
        }
    });
};

const addItemRow = (form) => {
    const rows = form.querySelectorAll('[data-proposal-item]');
    const last = rows[rows.length - 1];

    if (!(last instanceof HTMLElement)) {
        return;
    }

    const clone = last.cloneNode(true);
    clearItemRow(clone);
    last.after(clone);
    reindexItems(form);
    recalcProposal(form);

    const input = clone.querySelector('[data-proposal-item-field]');
    if (input instanceof HTMLElement) {
        input.focus();
    }
};

const removeItemRow = (form, row) => {
    const rows = form.querySelectorAll('[data-proposal-item]');

    if (rows.length <= 1) {
        clearItemRow(row);
    } else {
        row.remove();
    }

    reindexItems(form);
    recalcProposal(form);
};

const refreshProposals = async (section, message = '') => {
    const url = section.getAttribute('data-proposals-url') || '';

    if (url === '') {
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
        window.location.assign(url);
        return;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const next = doc.querySelector('.deal-proposals');

    if (!(next instanceof HTMLElement)) {
        window.location.assign(url);
        return;
    }

    section.replaceWith(next);

    if (message !== '') {
        showSectionMessage(next, message);
    }
};

const submitProposal = async (event, form, section) => {
    event.preventDefault();

    if (form.dataset.submitting === '1') {
        return;
    }

    clearErrors(form);
    form.dataset.submitting = '1';

    const submit = form.querySelector('[data-proposal-submit]');
    if (submit !== null) {
        submit.disabled = true;
        submit.textContent = 'Registrando…';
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
            showErrors(
                form,
                error !== null && typeof error === 'object' ? error.fields : {},
                error !== null && typeof error === 'object'
                    ? String(error.message || 'Não foi possível registrar a proposta.')
                    : 'Não foi possível registrar a proposta.'
            );
            return;
        }

        await refreshProposals(section, String(payload.message || 'Proposta registrada.'));
    } catch (error) {
        showErrors(form, {}, 'Não foi possível registrar a proposta. Tente novamente.');
    } finally {
        form.dataset.submitting = '0';

        if (submit !== null) {
            submit.disabled = false;
            submit.textContent = 'Registrar proposta';
        }
    }
};

const submitApprovalRequest = async (event, form, section) => {
    event.preventDefault();

    if (form.dataset.submitting === '1') {
        return;
    }

    form.dataset.submitting = '1';
    const button = form.querySelector('button[type="submit"]');
    const label = button !== null ? button.textContent : '';

    if (button !== null) {
        button.disabled = true;
        button.textContent = 'Solicitando…';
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
            const message = payload !== null && typeof payload === 'object' && payload.error
                ? String(payload.error.message || 'Não foi possível solicitar a aprovação.')
                : 'Não foi possível solicitar a aprovação.';
            showSectionMessage(section, message, true);
            return;
        }

        await refreshProposals(section, String(payload.message || 'Aprovação solicitada.'));
    } catch (error) {
        showSectionMessage(section, 'Não foi possível solicitar a aprovação. Tente novamente.', true);
    } finally {
        form.dataset.submitting = '0';

        if (button !== null) {
            button.disabled = false;
            button.textContent = label;
        }
    }
};

const initHighlight = () => {
    const highlight = () => {
        const target = document.querySelector('[data-proposal-highlight]:not([data-proposal-highlight-done])');

        if (target === null) {
            return;
        }

        target.setAttribute('data-proposal-highlight-done', '1');
        window.setTimeout(() => {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 80);
    };

    const observer = new MutationObserver(highlight);
    observer.observe(document.body, { childList: true, subtree: true });
    highlight();
};

export function initProposalForm() {
    document.addEventListener('input', (event) => {
        if (!(event.target instanceof HTMLInputElement)) {
            return;
        }

        if (event.target.matches('[data-proposal-money]')) {
            event.target.value = formatMoneyDigits(event.target.value);
        }

        const form = event.target.closest('[data-proposal-form]');

        if (form instanceof HTMLFormElement) {
            recalcProposal(form);
        }
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const add = event.target.closest('[data-proposal-item-add]');

        if (add !== null) {
            const form = add.closest('[data-proposal-form]');

            if (form instanceof HTMLFormElement) {
                addItemRow(form);
            }

            return;
        }

        const remove = event.target.closest('[data-proposal-item-remove]');

        if (remove !== null) {
            const form = remove.closest('[data-proposal-form]');
            const row = remove.closest('[data-proposal-item]');

            if (form instanceof HTMLFormElement && row instanceof HTMLElement) {
                removeItemRow(form, row);
            }
        }
    });

    document.addEventListener('submit', (event) => {
        if (!(event.target instanceof HTMLFormElement)) {
            return;
        }

        const section = sectionFor(event.target);

        if (section === null) {
            return;
        }

        if (event.target.matches('[data-proposal-form]')) {
            void submitProposal(event, event.target, section);
        } else if (event.target.matches('[data-proposal-approval-form]')) {
            void submitApprovalRequest(event, event.target, section);
        }
    });

    document.querySelectorAll('[data-proposal-form]').forEach((form) => {
        if (form instanceof HTMLFormElement) {
            recalcProposal(form);
        }
    });

    initHighlight();
}
