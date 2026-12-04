/**
 * Funil de vendas — DnD, filtros por fetch e diálogos.
 *
 * Mantém a estrutura visual original do quadro (`funnel-*`/`deal-card`) e
 * conecta os cards aos endpoints reais. O JavaScript apenas complementa a
 * tela: DnD, atualização otimista, filtros sem reload e diálogos. Sem JS, os
 * formulários e links continuam funcionando.
 */

const brl = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const brlCompact = (cents) => 'R$' + new Intl.NumberFormat('pt-BR', {
    maximumFractionDigits: 0,
}).format(cents / 100);

const stageWeights = {
    prospeccao: 0.10,
    qualificacao: 0.25,
    envio_proposta: 0.40,
    reuniao_agendada: 0.60,
    negociacao: 0.80,
    fechamento: 0.90,
};

const openDialog = (dialog, trigger = null) => {
    if (dialog === null || dialog === undefined || dialog.open) {
        return;
    }

    if (trigger !== null && trigger !== undefined) {
        dialog.__returnFocus = trigger;
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }
};

const closeDialog = (dialog) => {
    if (dialog === null || dialog === undefined) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
        return;
    }

    dialog.removeAttribute('open');
    const trigger = dialog.__returnFocus;

    if (trigger !== null && trigger !== undefined && document.contains(trigger) && typeof trigger.focus === 'function') {
        trigger.focus();
    }
};

const focusFirst = (dialog) => {
    if (dialog === null || dialog === undefined) {
        return;
    }

    const target = dialog.querySelector('[aria-invalid="true"]')
        ?? dialog.querySelector('input:not([type="hidden"]), select, textarea')
        ?? dialog.querySelector('button');

    if (target !== null && typeof target.focus === 'function') {
        target.focus();
    }
};

const clearErrors = (form) => {
    if (form === null || form === undefined) {
        return;
    }

    form.querySelectorAll('.field--error').forEach((field) => field.classList.remove('field--error'));
    form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
    });
    form.querySelectorAll('.field__error').forEach((error) => error.remove());
    form.querySelectorAll('.alert[role="alert"]').forEach((alert) => alert.remove());
};

const startOfToday = () => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return today;
};

const addDays = (date, days) => {
    const next = new Date(date);
    next.setDate(next.getDate() + days);

    return next;
};

const parseDeal = (card) => {
    if (card === null || card === undefined) {
        return {};
    }

    try {
        return JSON.parse(card.getAttribute('data-deal') || '{}');
    } catch (error) {
        return {};
    }
};

export function initFunnel() {
    const root = document.querySelector('[data-funnel]');

    if (root === null || root.dataset.funnelReady === '1') {
        return;
    }

    root.dataset.funnelReady = '1';

    const admin = root.getAttribute('data-admin') === '1';
    const dealBase = (root.getAttribute('data-deal-base') || '/funil/negocios').replace(/\/$/, '');
    let csrf = root.getAttribute('data-csrf') || '';

    const dealDialog = root.querySelector('[data-deal-dialog]');
    const dealForm = dealDialog !== null ? dealDialog.querySelector('[data-deal-form]') : null;
    const dealTitle = dealDialog !== null ? dealDialog.querySelector('[data-deal-dialog-title]') : null;
    const dealSubmit = dealForm !== null ? dealForm.querySelector('[type="submit"]') : null;

    const deleteDialog = root.querySelector('[data-delete-dialog]');
    const deleteForm = deleteDialog !== null ? deleteDialog.querySelector('[data-delete-form]') : null;
    const deleteName = deleteDialog !== null ? deleteDialog.querySelector('[data-delete-name]') : null;

    const filterForm = root.querySelector('[data-funnel-filters]');
    const live = root.querySelector('[data-live]');
    const toasts = root.querySelector('[data-toasts]');
    const collapseButton = root.querySelector('[data-funnel-collapse]');
    const board = root.querySelector('[data-board]');
    const boardWrap = root.querySelector('[data-board-wrap]') ?? (board !== null ? board.parentElement : null);

    if (collapseButton !== null && board !== null && boardWrap !== null) {
        let boardTransitionHandler = null;

        const clearBoardTransition = () => {
            if (boardTransitionHandler !== null) {
                boardWrap.removeEventListener('transitionend', boardTransitionHandler);
                boardTransitionHandler = null;
            }
        };

        const clearBoardStyles = () => {
            boardWrap.style.height = '';
            boardWrap.style.overflow = '';
            boardWrap.style.opacity = '';
            boardWrap.style.transition = '';
        };

        const setBoardCollapsed = (collapsed, animate = true) => {
            clearBoardTransition();

            const shouldAnimate = animate
                && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const startHeight = boardWrap.getBoundingClientRect().height;

            root.classList.toggle('is-board-collapsed', collapsed);
            collapseButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseButton.setAttribute('aria-label', collapsed ? 'Expandir quadro do funil' : 'Recolher quadro do funil');
            board.setAttribute('aria-hidden', collapsed ? 'true' : 'false');

            if (!shouldAnimate) {
                boardWrap.hidden = collapsed;
                clearBoardStyles();
                return;
            }

            boardWrap.hidden = false;
            boardWrap.style.transition = 'none';
            boardWrap.style.overflow = 'hidden';

            if (collapsed) {
                boardWrap.style.height = `${startHeight}px`;
                boardWrap.style.opacity = '1';
                void boardWrap.offsetHeight;

                boardWrap.style.transition = 'height 340ms cubic-bezier(.22, 1, .36, 1), opacity 220ms ease';
                requestAnimationFrame(() => {
                    if (!root.classList.contains('is-board-collapsed')) {
                        return;
                    }

                    boardWrap.style.height = '0px';
                    boardWrap.style.opacity = '0';
                });
            } else {
                boardWrap.style.height = 'auto';
                boardWrap.style.opacity = '0';

                const targetHeight = boardWrap.getBoundingClientRect().height;
                boardWrap.style.height = '0px';
                void boardWrap.offsetHeight;

                boardWrap.style.transition = 'height 340ms cubic-bezier(.22, 1, .36, 1), opacity 240ms ease';
                requestAnimationFrame(() => {
                    if (root.classList.contains('is-board-collapsed')) {
                        return;
                    }

                    boardWrap.style.height = `${targetHeight}px`;
                    boardWrap.style.opacity = '1';
                });
            }

            boardTransitionHandler = (event) => {
                if (event.target !== boardWrap || event.propertyName !== 'height') {
                    return;
                }

                clearBoardTransition();
                clearBoardStyles();

                if (root.classList.contains('is-board-collapsed')) {
                    boardWrap.hidden = true;
                }
            };

            boardWrap.addEventListener('transitionend', boardTransitionHandler);
        };

        setBoardCollapsed(false, false);
        collapseButton.addEventListener('click', () => {
            setBoardCollapsed(!root.classList.contains('is-board-collapsed'));
        });
    }

    // O componente de estado vazio é compartilhado e não recebe data-*; o CTA
    // de criação usa o mesmo modal dos demais botões.
    root.querySelectorAll('.empty-state__cta').forEach((link) => {
        link.setAttribute('data-new-deal', '');
    });

    let draggedCard = null;
    let dragOrigin = null;
    let dragOverColumn = null;
    let dropReference = null;
    let interactivePress = false;

    const announce = (message) => {
        if (live === null) {
            return;
        }

        live.textContent = '';
        window.setTimeout(() => {
            live.textContent = message;
        }, 20);
    };

    const toast = (message, type = '') => {
        if (toasts === null) {
            return;
        }

        const element = document.createElement('div');
        element.className = 'funnel-toast' + (type !== '' ? ` funnel-toast--${type}` : '');
        element.textContent = message;
        toasts.appendChild(element);

        window.setTimeout(() => {
            element.remove();
        }, 4500);
    };

    const updateCsrf = (payload) => {
        if (payload === null || typeof payload !== 'object' || typeof payload.csrf !== 'string' || payload.csrf === '') {
            return;
        }

        csrf = payload.csrf;
        root.setAttribute('data-csrf', csrf);
        root.querySelectorAll('input[name="_csrf"]').forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.value = csrf;
            }
        });
    };

    const cardDaysLabel = (days) => {
        if (days <= 0) {
            return 'Hoje na etapa';
        }

        return days === 1 ? '1 dia na etapa' : `${days} dias na etapa`;
    };

    const setCardDays = (card, days) => {
        const label = card.querySelector('[data-card-days]');

        if (label !== null) {
            label.textContent = cardDaysLabel(days);
        }
    };

    const updateCardSnapshot = (card, stage, days) => {
        const data = parseDeal(card);
        const column = root.querySelector(`[data-column][data-etapa="${stage}"]`);

        data.etapa = stage;
        data.dias_etapa = days;

        if (column !== null) {
            data.etapa_label = column.getAttribute('data-etapa-label') || stage;
        }

        card.setAttribute('data-deal', JSON.stringify(data));
    };

    const ensureOption = (select, value, label) => {
        if (!(select instanceof HTMLSelectElement) || value === null || value === undefined || value === '') {
            return;
        }

        const normalized = String(value);

        if ([...select.options].some((option) => option.value === normalized)) {
            return;
        }

        const option = document.createElement('option');
        option.value = normalized;
        option.textContent = typeof label === 'string' && label !== '' ? label : 'Atual';
        select.appendChild(option);
    };

    const updateMoveOptions = (card, currentStage) => {
        const select = card.querySelector('select[name="etapa"]');

        if (select === null) {
            return;
        }

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecione';
        select.replaceChildren(placeholder);

        root.querySelectorAll('[data-column]').forEach((column) => {
            const stage = column.getAttribute('data-etapa') || '';

            if (stage === '' || stage === currentStage) {
                return;
            }

            const option = document.createElement('option');
            option.value = stage;
            option.textContent = column.getAttribute('data-etapa-label') || stage;
            select.appendChild(option);
        });
    };

    const refreshSummary = () => {
        let open = 0;
        let late = 0;
        let hot = 0;
        let valueCents = 0;
        let weightedCents = 0;

        const today = startOfToday();
        const sevenDays = addDays(today, 7);

        root.querySelectorAll('[data-column]').forEach((column) => {
            const cards = [...column.querySelectorAll('[data-card]')];
            const count = column.querySelector('[data-column-count]');
            const total = column.querySelector('[data-column-totals]');
            const empty = column.querySelector('[data-empty]');
            const stage = column.getAttribute('data-etapa') || '';
            const weight = stageWeights[stage] ?? 0;
            let columnCents = 0;
            let columnWeighted = 0;

            cards.forEach((card) => {
                if (admin) {
                    const cents = Number.parseInt(card.getAttribute('data-valor') || '0', 10);
                    const safeCents = Number.isFinite(cents) ? cents : 0;
                    columnCents += safeCents;
                    columnWeighted += Math.round(safeCents * weight);
                }
            });

            if (count !== null) {
                count.textContent = String(cards.length);
            }

            if (total !== null) {
                total.textContent = `${brlCompact(columnCents)} · pond. ${brlCompact(columnWeighted)}`;
            }

            if (empty !== null) {
                empty.hidden = cards.length > 0;
            }

            open += cards.length;
            valueCents += columnCents;
            weightedCents += columnWeighted;
        });

        root.querySelectorAll('[data-card]').forEach((card) => {
            const forecast = card.getAttribute('data-previsao') || '';

            if (forecast === '') {
                return;
            }

            const date = new Date(`${forecast}T00:00:00`);

            if (Number.isNaN(date.getTime())) {
                return;
            }

            if (date < today) {
                late += 1;
            } else if (date <= sevenDays) {
                hot += 1;
            }
        });

        const setKpi = (name, text) => {
            const element = root.querySelector(`[data-kpi="${name}"]`);

            if (element !== null) {
                element.textContent = text;
            }
        };

        setKpi('abertos', String(open));
        setKpi('atrasados', String(late));
        setKpi('quentes', String(hot));

        if (admin) {
            setKpi('valor', brlCompact(valueCents));
            setKpi('previsao', brlCompact(weightedCents));
            setKpi('ticket', open > 0 ? brl.format(Math.floor(valueCents / open) / 100) : '—');
        }
    };

    // O detalhe do negócio pode mover a etapa enquanto o funil continua
    // montado atrás do modal. Nesse caso reposicionamos o card sem novo POST.
    document.addEventListener('deal:etapa-alterada', (event) => {
        const detail = event instanceof CustomEvent ? event.detail : null;

        if (detail === null || typeof detail !== 'object') {
            return;
        }

        const id = String(detail.id ?? '');
        const stage = String(detail.etapa ?? '');

        if (id === '' || stage === '') {
            return;
        }

        const card = [...root.querySelectorAll('[data-card]')]
            .find((candidate) => candidate.getAttribute('data-id') === id);
        const column = [...root.querySelectorAll('[data-column]')]
            .find((candidate) => candidate.getAttribute('data-etapa') === stage);
        const dropzone = column instanceof HTMLElement ? column.querySelector('[data-cards]') : null;

        if (!(card instanceof HTMLElement) || !(dropzone instanceof HTMLElement)) {
            return;
        }

        if (card.getAttribute('data-etapa') === stage) {
            return;
        }

        const days = Number(detail.diasEtapa ?? 0);
        const safeDays = Number.isFinite(days) ? days : 0;

        dropzone.appendChild(card);
        card.setAttribute('data-etapa', stage);
        setCardDays(card, safeDays);
        updateCardSnapshot(card, stage, safeDays);
        updateMoveOptions(card, stage);
        refreshSummary();
    });

    const cleanupDrag = () => {
        if (draggedCard !== null) {
            draggedCard.classList.remove('is-dragging');
        }

        root.querySelectorAll('.deal-card.is-drop-before').forEach((card) => {
            card.classList.remove('is-drop-before');
        });

        root.querySelectorAll('[data-cards].is-drop-target').forEach((zone) => {
            zone.classList.remove('is-drop-target');
        });

        draggedCard = null;
        dragOrigin = null;
        dragOverColumn = null;
        dropReference = null;
        interactivePress = false;
    };

    const rollbackCard = (card, origin) => {
        if (origin === null || origin === undefined) {
            return;
        }

        const parent = origin.parent;

        if (parent === null || parent === undefined) {
            return;
        }

        if (origin.next !== null && origin.next !== undefined && origin.next.parentElement === parent) {
            parent.insertBefore(card, origin.next);
        } else {
            parent.appendChild(card);
        }

        card.setAttribute('data-etapa', origin.stage);
        updateMoveOptions(card, origin.stage);
    };

    const moveCard = async (card, targetStage, origin) => {
        const id = card.getAttribute('data-id') || '';
        const column = root.querySelector(`[data-column][data-etapa="${targetStage}"]`);
        const label = column !== null ? (column.getAttribute('data-etapa-label') || targetStage) : targetStage;

        try {
            const response = await fetch(`${dealBase}/${encodeURIComponent(id)}/etapa`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-CSRF-Token': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams({
                    _csrf: csrf,
                    etapa: targetStage,
                }),
            });

            let payload = null;
            try {
                payload = await response.json();
            } catch (error) {
                payload = null;
            }

            if (!response.ok || payload === null || payload.ok !== true) {
                const message = payload !== null && payload.error !== undefined && typeof payload.error.message === 'string'
                    ? payload.error.message
                    : 'Não foi possível mover o negócio.';
                throw new Error(message);
            }

            updateCsrf(payload);
            const days = Number(payload?.data?.dias_etapa ?? 0);
            const safeDays = Number.isFinite(days) ? days : 0;

            card.setAttribute('data-etapa', targetStage);
            setCardDays(card, safeDays);
            updateCardSnapshot(card, targetStage, safeDays);
            updateMoveOptions(card, targetStage);
            card.querySelectorAll('details[open]').forEach((details) => details.removeAttribute('open'));
            refreshSummary();
            announce(payload.message || `Negócio movido para ${label}`);
            toast(payload.message || `Negócio movido para ${label}.`, 'success');
        } catch (error) {
            rollbackCard(card, origin);
            refreshSummary();
            const message = error instanceof Error && error.message !== ''
                ? error.message
                : 'Não foi possível mover o negócio.';
            toast(message, 'error');
            announce('Não foi possível mover o negócio.');
        }
    };

    const openDealDialog = (mode, data = {}, trigger = null) => {
        if (dealDialog === null || dealForm === null) {
            return;
        }

        dealForm.reset();
        clearErrors(dealForm);

        const tokenField = dealForm.elements.namedItem('_csrf');

        if (tokenField !== null && 'value' in tokenField) {
            tokenField.value = csrf;
        }

        const editing = mode === 'editar';
        const id = data.id !== undefined && data.id !== null ? String(data.id) : '';

        dealForm.action = editing && id !== '' ? `${dealBase}/${id}` : dealBase;

        if (dealTitle !== null) {
            dealTitle.textContent = editing ? 'Editar negócio' : 'Novo negócio';
        }

        if (dealSubmit !== null) {
            dealSubmit.textContent = editing ? 'Salvar alterações' : 'Criar negócio';
            dealSubmit.disabled = false;
            dealSubmit.removeAttribute('data-submitting');
        }

        if (editing) {
            const fields = [
                'titulo',
                'cliente_id',
                'responsavel_id',
                'servico_id',
                'etapa',
                'origem',
                'previsao_fechamento',
                'condicao_pagamento',
                'concorrente',
            ];

            fields.forEach((name) => {
                const field = dealForm.elements.namedItem(name);

                if (field !== null && 'value' in field) {
                    field.value = data[name] !== undefined && data[name] !== null ? String(data[name]) : '';
                }
            });

            const valueField = dealForm.elements.namedItem('valor');

            if (valueField !== null && 'value' in valueField) {
                valueField.value = data.valor_input !== undefined && data.valor_input !== null
                    ? String(data.valor_input)
                    : '';
            }

            // Um negócio antigo pode apontar para cliente/serviço/responsável
            // fora da primeira página de opções. Garante a opção atual.
            ensureOption(dealForm.elements.namedItem('cliente_id'), data.cliente_id, data.cliente_nome);
            ensureOption(dealForm.elements.namedItem('servico_id'), data.servico_id, data.servico_nome);
            ensureOption(
                dealForm.elements.namedItem('responsavel_id'),
                data.responsavel_id,
                [data.responsavel_nome, data.responsavel_sobrenome].filter((part) => typeof part === 'string' && part !== '').join(' ')
            );

            ['cliente_id', 'servico_id', 'responsavel_id'].forEach((name) => {
                const field = dealForm.elements.namedItem(name);

                if (field !== null && 'value' in field) {
                    field.value = data[name] !== undefined && data[name] !== null ? String(data[name]) : '';
                }
            });
        }

        if (!editing && data.etapa !== undefined && data.etapa !== '') {
            const stageField = dealForm.elements.namedItem('etapa');

            if (stageField !== null && 'value' in stageField) {
                stageField.value = String(data.etapa);
            }
        }

        openDialog(dealDialog, trigger);
        focusFirst(dealDialog);
    };

    const openDeleteDialog = (action, title, trigger = null) => {
        if (deleteDialog === null || deleteForm === null) {
            return;
        }

        deleteForm.action = action;
        const deleteSubmit = deleteForm.querySelector('[type="submit"]');

        if (deleteSubmit !== null) {
            deleteSubmit.removeAttribute('data-submitting');
            deleteSubmit.disabled = false;
        }

        if (deleteName !== null) {
            deleteName.textContent = title !== '' ? title : 'este negócio';
        }

        openDialog(deleteDialog, trigger);
        focusFirst(deleteDialog);
    };

    const currentFiltersUrl = () => {
        if (filterForm === null) {
            return new URL(window.location.href);
        }

        const params = new URLSearchParams();
        const data = new FormData(filterForm);

        data.forEach((value, key) => {
            if (String(value).trim() !== '') {
                params.append(key, String(value));
            }
        });

        const url = new URL(filterForm.action, window.location.href);
        url.search = params.toString();

        return url;
    };

    let filterTimer = null;
    let filterLoading = false;

    const refreshBoard = async () => {
        if (filterForm === null || filterLoading) {
            return;
        }

        filterLoading = true;
        filterForm.setAttribute('aria-busy', 'true');
        const url = currentFiltersUrl();

        try {
            const response = await fetch(url.toString(), {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
            });

            if (!response.ok) {
                throw new Error('Não foi possível aplicar os filtros.');
            }

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextKpis = doc.querySelector('[data-kpis]');
            const nextBoard = doc.querySelector('[data-board]');
            const kpis = root.querySelector('[data-kpis]');

            if (nextKpis === null || nextBoard === null) {
                window.location.assign(url.toString());
                return;
            }

            if (kpis !== null) {
                kpis.innerHTML = nextKpis.innerHTML;
            }

            const board = root.querySelector('[data-board]');

            if (board !== null) {
                board.innerHTML = nextBoard.innerHTML;
            }

            const currentEmpty = root.querySelector('.funnel-empty-global');
            const nextEmpty = doc.querySelector('.funnel-empty-global');

            if (currentEmpty !== null) {
                currentEmpty.remove();
            }

            if (nextEmpty !== null && board !== null) {
                nextEmpty.querySelectorAll('.empty-state__cta').forEach((link) => {
                    link.setAttribute('data-new-deal', '');
                });
                board.before(nextEmpty);
            }

            window.history.replaceState({}, '', url.pathname + url.search);
            cleanupDrag();
            announce('Filtros aplicados.');
        } catch (error) {
            toast(error instanceof Error && error.message !== '' ? error.message : 'Não foi possível aplicar os filtros.', 'error');
        } finally {
            filterLoading = false;
            filterForm.removeAttribute('aria-busy');
        }
    };

    const markDragOver = (column) => {
        if (dragOverColumn === column) {
            return;
        }

        if (dragOverColumn !== null) {
            dragOverColumn.querySelector('[data-cards]')?.classList.remove('is-drop-target');
        }

        dragOverColumn = column;
        column.querySelector('[data-cards]')?.classList.add('is-drop-target');
    };

    // Cliques: diálogos, links "Novo/Editar" e fechamento dos menus.
    root.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.closest('[data-close-deal]') !== null) {
            closeDialog(dealDialog);
            return;
        }

        if (event.target.closest('[data-close-delete]') !== null) {
            closeDialog(deleteDialog);
            return;
        }

        const newDeal = event.target.closest('[data-new-deal]');

        if (newDeal !== null) {
            event.preventDefault();
            const stage = newDeal.getAttribute('data-stage') || '';
            openDealDialog('novo', stage !== '' ? { etapa: stage } : {}, newDeal);
            return;
        }

        const editDeal = event.target.closest('[data-edit-deal]');

        if (editDeal !== null) {
            event.preventDefault();
            const card = editDeal.closest('[data-card]');
            openDealDialog('editar', parseDeal(card), editDeal);
        }
    });

    // Fecha menus abertos ao clicar fora deles.
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        root.querySelectorAll('details[data-card-menu][open]').forEach((details) => {
            if (!details.contains(event.target)) {
                details.removeAttribute('open');
            }
        });

        root.querySelectorAll('details.funnel-filter[open]').forEach((details) => {
            if (!details.contains(event.target)) {
                details.removeAttribute('open');
            }
        });
    });

    // Formulários: exclusão inline pede confirmação; "Mover para..." usa API.
    root.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.matches('[data-delete-inline]')) {
            event.preventDefault();
            openDeleteDialog(
                form.getAttribute('action') || form.action,
                form.getAttribute('data-deal-title') || 'este negócio',
                form.querySelector('button')
            );
            return;
        }

        if (!form.matches('[data-move-form]')) {
            return;
        }

        const card = form.closest('[data-card]');
        const select = form.querySelector('select[name="etapa"]');

        if (card === null || select === null || select.value === '') {
            return;
        }

        const targetColumn = root.querySelector(`[data-column][data-etapa="${select.value}"]`);
        const targetStage = select.value;

        if (targetColumn === null || targetStage === card.getAttribute('data-etapa')) {
            return;
        }

        event.preventDefault();

        const dropzone = targetColumn.querySelector('[data-cards]');

        if (dropzone === null) {
            return;
        }

        const origin = {
            parent: card.parentElement,
            next: card.nextElementSibling,
            stage: card.getAttribute('data-etapa') || '',
        };

        dropzone.appendChild(card);
        card.setAttribute('data-etapa', targetStage);
        refreshSummary();

        void moveCard(card, targetStage, origin);
    });

    dealForm?.addEventListener('submit', () => {
        if (dealSubmit !== null && dealSubmit.dataset.submitting !== '1') {
            dealSubmit.dataset.submitting = '1';
            dealSubmit.disabled = true;
        }
    });

    deleteForm?.addEventListener('submit', () => {
        const submit = deleteForm.querySelector('[type="submit"]');

        if (submit !== null && submit.dataset.submitting !== '1') {
            submit.dataset.submitting = '1';
            submit.disabled = true;
        }
    });

    // DnD com atualização otimista.
    root.addEventListener('pointerdown', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        interactivePress = event.target.closest('a, button, select, summary, details, form, input, label, textarea') !== null;
    });

    root.addEventListener('pointerup', () => {
        interactivePress = false;
    });

    root.addEventListener('dragstart', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (interactivePress
            || event.target.closest('a, button, select, summary, details, form, input, label, textarea') !== null) {
            interactivePress = false;
            event.preventDefault();
            return;
        }

        const card = event.target.closest('[data-card]');

        if (card === null) {
            return;
        }

        draggedCard = card;
        dragOrigin = {
            parent: card.parentElement,
            next: card.nextElementSibling,
            stage: card.getAttribute('data-etapa') || '',
        };

        card.classList.add('is-dragging');

        if (event.dataTransfer !== null) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.getAttribute('data-id') || '');
        }
    });

    root.addEventListener('dragover', (event) => {
        if (draggedCard === null || !(event.target instanceof Element)) {
            return;
        }

        const column = event.target.closest('[data-column]');

        if (column === null) {
            return;
        }

        event.preventDefault();

        if (event.dataTransfer !== null) {
            event.dataTransfer.dropEffect = 'move';
        }

        markDragOver(column);

        root.querySelectorAll('.deal-card.is-drop-before').forEach((card) => {
            card.classList.remove('is-drop-before');
        });

        const dropzone = column.querySelector('[data-cards]');
        dropReference = null;

        if (dropzone === null) {
            return;
        }

        const cards = [...dropzone.querySelectorAll('[data-card]:not(.is-dragging)')];

        for (const card of cards) {
            const rect = card.getBoundingClientRect();

            if (event.clientY < rect.top + rect.height / 2) {
                dropReference = card;
                card.classList.add('is-drop-before');
                break;
            }
        }
    });

    root.addEventListener('drop', (event) => {
        if (draggedCard === null || dragOrigin === null || !(event.target instanceof Element)) {
            return;
        }

        const column = event.target.closest('[data-column]');

        if (column === null) {
            return;
        }

        event.preventDefault();

        const card = draggedCard;
        const origin = dragOrigin;
        const targetStage = column.getAttribute('data-etapa') || '';
        const dropzone = column.querySelector('[data-cards]');

        if (targetStage === origin.stage || dropzone === null) {
            cleanupDrag();
            return;
        }

        if (dropReference !== null && dropReference.parentElement === dropzone) {
            dropzone.insertBefore(card, dropReference);
        } else {
            dropzone.appendChild(card);
        }

        card.setAttribute('data-etapa', targetStage);
        cleanupDrag();
        refreshSummary();

        void moveCard(card, targetStage, origin);
    });

    root.addEventListener('dragend', () => {
        cleanupDrag();
    });

    if (filterForm !== null) {
        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            void refreshBoard();
        });

        filterForm.addEventListener('change', (event) => {
            if (!(event.target instanceof HTMLElement)) {
                return;
            }

            if (event.target.matches('input[type="checkbox"]')) {
                void refreshBoard();
                return;
            }

            if (event.target.matches('select, input[type="date"]')) {
                if (filterTimer !== null) {
                    window.clearTimeout(filterTimer);
                }

                filterTimer = window.setTimeout(() => {
                    void refreshBoard();
                }, 220);
            }
        });
    }

    [dealDialog, deleteDialog].forEach((dialog) => {
        if (dialog === null || dialog === undefined) {
            return;
        }

        dialog.addEventListener('close', () => {
            const trigger = dialog.__returnFocus;

            if (trigger !== null && trigger !== undefined && document.contains(trigger) && typeof trigger.focus === 'function') {
                trigger.focus();
            }
        });
    });

    if (dealDialog !== null && dealDialog.getAttribute('data-open') === '1') {
        dealDialog.removeAttribute('open');
        openDialog(dealDialog);
        focusFirst(dealDialog);
    }
}
