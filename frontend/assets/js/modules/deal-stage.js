/**
 * Movimentação do negócio pelos botões de etapa do detalhe (TASK-18).
 *
 * Reutiliza `POST /funil/negocios/{id}/etapa` da TASK-11. O formulário
 * funciona sem JavaScript; com JavaScript, a etapa ativa é atualizada no
 * detalhe, a barra de ações é recarregada e o card do funil é reposicionado
 * pela `deal:etapa-alterada`.
 */

const FALLBACK_MESSAGE = 'Não foi possível mover o negócio. Tente novamente.';
const brl = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const cardDaysLabel = (days) => {
    if (days <= 0) {
        return 'Hoje na etapa';
    }

    return days === 1 ? '1 dia na etapa' : `${days} dias na etapa`;
};

const clearFeedback = (root) => {
    const feedback = root.querySelector('[data-deal-stage-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.textContent = '';
        feedback.hidden = true;
        feedback.classList.remove('is-success');
    }
};

const showFeedback = (root, message, success = false) => {
    const feedback = root.querySelector('[data-deal-stage-feedback]');

    if (!(feedback instanceof HTMLElement) || message === '') {
        return;
    }

    feedback.textContent = message;
    feedback.hidden = false;
    feedback.classList.toggle('is-success', success);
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

const updateSteps = (root, stage) => {
    const steps = [...root.querySelectorAll('[data-deal-step]')];
    const target = steps.findIndex((step) => step.getAttribute('data-deal-step') === stage);

    if (target < 0) {
        return;
    }

    steps.forEach((step, index) => {
        const current = index === target;
        step.classList.toggle('is-past', index < target);
        step.classList.toggle('is-current', current);
        step.classList.toggle('is-future', index > target);
        step.classList.toggle('is-clickable', !current);

        if (current) {
            step.setAttribute('aria-current', 'step');
        } else {
            step.removeAttribute('aria-current');
        }

        step.querySelectorAll('[data-deal-stage-button]').forEach((button) => {
            if (button instanceof HTMLButtonElement) {
                button.disabled = current;
            }
        });
    });

    const label = steps[target].textContent?.trim() ?? '';
    const resumo = root.querySelector('[data-deal-etapa-label]');

    if (resumo instanceof HTMLElement && label !== '') {
        resumo.textContent = label;
    }
};

const refreshActions = async (root) => {
    const slot = root.querySelector('[data-deal-slot="actions"]');
    const url = slot instanceof HTMLElement ? slot.getAttribute('data-url') || '' : '';

    if (!(slot instanceof HTMLElement) || url === '') {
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
            return;
        }

        slot.innerHTML = await response.text();
    } catch (error) {
        // A movimentação já foi concluída; a falha de recarga não a desfaz.
    }
};

const announceStageChange = (root, stage, diasEtapa) => {
    document.dispatchEvent(new CustomEvent('deal:etapa-alterada', {
        detail: {
            id: root.getAttribute('data-deal-id') || '',
            etapa: stage,
            diasEtapa,
        },
    }));
};

const refreshFunnelColumns = (funnel) => {
    funnel.querySelectorAll('[data-column]').forEach((column) => {
        const cards = [...column.querySelectorAll('[data-card]')];
        const count = column.querySelector('[data-column-count]');
        const total = column.querySelector('[data-column-totals]');
        const empty = column.querySelector('[data-empty]');

        if (count instanceof HTMLElement) {
            count.textContent = String(cards.length);
        }

        if (total instanceof HTMLElement) {
            const cents = cards.reduce((sum, card) => {
                const value = Number.parseInt(card.getAttribute('data-valor') || '0', 10);

                return sum + (Number.isFinite(value) ? value : 0);
            }, 0);

            total.textContent = brl.format(cents / 100);
        }

        if (empty instanceof HTMLElement) {
            empty.hidden = cards.length > 0;
        }
    });
};

/**
 * Fallback direto no DOM do funil.
 *
 * A `deal:etapa-alterada` já reposiciona o card quando o funnel.js atual está
 * carregado. Este caminho garante a atualização imediata mesmo que o navegador
 * ainda tenha uma versão antiga em cache do módulo do funil.
 */
const moveFunnelCard = (id, stage, days) => {
    const funnel = document.querySelector('[data-funnel]');

    if (!(funnel instanceof HTMLElement) || id === '' || stage === '') {
        return;
    }

    const card = [...funnel.querySelectorAll('[data-card]')]
        .find((candidate) => candidate.getAttribute('data-id') === id);
    const column = [...funnel.querySelectorAll('[data-column]')]
        .find((candidate) => candidate.getAttribute('data-etapa') === stage);
    const dropzone = column instanceof HTMLElement ? column.querySelector('[data-cards]') : null;

    if (!(card instanceof HTMLElement) || !(dropzone instanceof HTMLElement)) {
        return;
    }

    if (card.getAttribute('data-etapa') === stage) {
        return;
    }

    dropzone.appendChild(card);
    card.setAttribute('data-etapa', stage);

    const daysLabel = card.querySelector('[data-card-days]');

    if (daysLabel instanceof HTMLElement) {
        daysLabel.textContent = cardDaysLabel(days);
    }

    try {
        const data = JSON.parse(card.getAttribute('data-deal') || '{}');
        data.etapa = stage;
        data.dias_etapa = days;

        if (column instanceof HTMLElement) {
            data.etapa_label = column.getAttribute('data-etapa-label') || stage;
        }

        card.setAttribute('data-deal', JSON.stringify(data));
    } catch (error) {
        // O snapshot é apenas uma otimização; a coluna já foi movida.
    }

    const select = card.querySelector('select[name="etapa"]');

    if (select instanceof HTMLSelectElement) {
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecione';
        select.replaceChildren(placeholder);

        funnel.querySelectorAll('[data-column]').forEach((target) => {
            const targetStage = target.getAttribute('data-etapa') || '';

            if (targetStage === '' || targetStage === stage) {
                return;
            }

            const option = document.createElement('option');
            option.value = targetStage;
            option.textContent = target.getAttribute('data-etapa-label') || targetStage;
            select.appendChild(option);
        });
    }

    refreshFunnelColumns(funnel);
};

const submitStage = async (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;

    if (!form || !form.matches('[data-deal-stage-form]')) {
        return;
    }

    event.preventDefault();

    const root = form.closest('[data-deal-detail]');
    const button = form.querySelector('[data-deal-stage-button]');

    if (!(root instanceof HTMLElement)
        || !(button instanceof HTMLButtonElement)
        || button.disabled
        || form.dataset.submitting === '1') {
        return;
    }

    const requestedStage = form.querySelector('input[name="etapa"]');
    const stage = requestedStage instanceof HTMLInputElement ? requestedStage.value : '';

    if (stage === '') {
        return;
    }

    form.dataset.submitting = '1';
    button.disabled = true;
    clearFeedback(root);

    try {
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

        const nextStage = String(payload?.data?.etapa ?? stage);
        const days = Number(payload?.data?.dias_etapa ?? 0);

        updateCsrf(root, String(payload.csrf ?? ''));
        updateSteps(root, nextStage);
        const safeDays = Number.isFinite(days) ? days : 0;
        announceStageChange(root, nextStage, safeDays);
        moveFunnelCard(root.getAttribute('data-deal-id') || '', nextStage, safeDays);
        showFeedback(root, String(payload.message ?? 'Negócio movido.'), true);
        await refreshActions(root);
    } catch (error) {
        if (!(error instanceof Error) || !('status' in error) || error.payload === null) {
            form.submit();
            return;
        }

        showFeedback(root, String(error.payload?.error?.message || FALLBACK_MESSAGE));
    } finally {
        delete form.dataset.submitting;

        if (button instanceof HTMLButtonElement) {
            const current = form.closest('[data-deal-step]');
            button.disabled = current instanceof HTMLElement
                && current.classList.contains('is-current');
        }
    }
};

let started = false;

export function initDealStage() {
    if (started) {
        return;
    }

    started = true;
    document.addEventListener('submit', submitStage);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDealStage, { once: true });
} else {
    initDealStage();
}
