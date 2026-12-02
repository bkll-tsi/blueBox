/**
 * Funil de vendas — interações de pipeline no estilo Trello.
 *
 * Tudo acontece apenas no navegador: criar/mover/excluir colunas, criar cards e
 * mover cards entre colunas. A persistência será conectada na etapa de backend.
 */

const numberFormat = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    maximumFractionDigits: 0,
});

const brl = (value) => numberFormat.format(Number(value) || 0);

const trashSvg = `
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>
    </svg>`;

export function initFunnel() {
    const root = document.querySelector('[data-funnel]');
    if (root === null) {
        return;
    }

    const board = root.querySelector('[data-board]');
    if (board === null) {
        return;
    }

    let draggedCard = null;
    let draggedColumn = null;
    let cardDrop = null; // { column, ref }
    let columnDrop = null; // { target, after }
    let suppressTitleClick = false;

    const columns = () => [...board.querySelectorAll('[data-column]')];

    const clearDropMarks = () => {
        board.querySelectorAll('.is-drop-before, .is-drop-after, .is-drop-target').forEach((element) => {
            element.classList.remove('is-drop-before', 'is-drop-after', 'is-drop-target');
        });
        cardDrop = null;
        columnDrop = null;
    };

    const clearDragState = () => {
        clearDropMarks();
        draggedCard?.classList.remove('is-dragging');
        draggedColumn?.classList.remove('is-column-dragging');
        draggedCard = null;
        draggedColumn = null;
    };

    const updateKpis = () => {
        let open = 0;
        let value = 0;
        let weighted = 0;

        columns().forEach((column) => {
            const probability = Number(column.dataset.probability || 0);
            const cards = [...column.querySelectorAll('[data-card]')];
            let columnValue = 0;

            cards.forEach((card) => {
                const cardValue = Number(card.dataset.value || 0);
                const pond = Math.round((cardValue * probability) / 100);
                columnValue += cardValue;
                weighted += pond;
                value += cardValue;

                const pondLabel = card.querySelector('[data-card-pond]');
                if (pondLabel !== null) {
                    pondLabel.textContent = `pond. ${brl(pond)}`;
                }
            });

            open += cards.length;

            const totals = column.querySelector('[data-column-totals]');
            if (totals !== null) {
                const columnWeighted = Math.round((columnValue * probability) / 100);
                totals.textContent = `${brl(columnValue)} · pond. ${brl(columnWeighted)}`;
            }

            const count = column.querySelector('[data-column-count]');
            if (count !== null) {
                count.textContent = String(cards.length);
            }

            const remove = column.querySelector('[data-column-delete]');
            if (remove !== null) {
                remove.disabled = cards.length > 0;
                remove.title = cards.length > 0
                    ? 'Mova ou remova os negócios antes de excluir'
                    : 'Excluir coluna';
            }
        });

        const openKpi = root.querySelector('[data-kpi="open"]');
        const valueKpi = root.querySelector('[data-kpi="value"]');
        const weightedKpi = root.querySelector('[data-kpi="weighted"]');

        if (openKpi !== null) openKpi.textContent = String(open);
        if (valueKpi !== null) valueKpi.textContent = brl(value);
        if (weightedKpi !== null) weightedKpi.textContent = brl(weighted);
    };

    const focusInput = (form) => {
        const input = form.querySelector('.funnel-compose__input');
        input?.focus();
        input?.select();
    };

    const closeComposers = () => {
        board.querySelectorAll('.funnel-column--compose').forEach((element) => element.remove());
        board.querySelectorAll('.funnel-card-compose').forEach((element) => element.remove());
    };

    const cancelCompose = (form) => {
        const columnCompose = form.closest('.funnel-column--compose');
        form.remove();
        columnCompose?.remove();
    };

    const buildColumn = (name) => {
        const section = document.createElement('section');
        section.className = 'funnel-column';
        section.dataset.column = '';
        section.dataset.probability = '10';
        section.innerHTML = `
            <div class="funnel-column__head">
                <div class="funnel-column__heading" data-column-handle draggable="true" title="Segure e arraste para mover a coluna. Clique no título para renomear.">
                    <div class="funnel-column__ident">
                        <h2 class="funnel-column__name">
                            <button class="funnel-column__title" type="button" data-column-title></button>
                        </h2>
                        <p class="funnel-column__totals" data-column-totals>R$ 0 · pond. R$ 0</p>
                    </div>
                </div>
                <span class="funnel-column__count" data-column-count>0</span>
            </div>
            <div class="funnel-cards" data-cards></div>
            <div class="funnel-column__footer">
                <button class="funnel-card-add" type="button" data-add-card>+ negócio</button>
                <button class="funnel-column__delete" type="button" data-column-delete title="Excluir coluna" aria-label="Excluir coluna">
                    ${trashSvg}
                </button>
            </div>`;

        section.querySelector('[data-column-title]').textContent = name;

        return section;
    };

    const buildCard = (name) => {
        const card = document.createElement('article');
        card.className = 'deal-card deal-card--p2';
        card.dataset.card = '';
        card.dataset.value = '0';
        card.draggable = true;
        card.innerHTML = `
            <div class="deal-card__top">
                <p class="deal-card__name"></p>
            </div>
            <p class="deal-card__company">Novo negócio</p>
            <p class="deal-card__value">
                R$ 0
                <em data-card-pond>pond. R$ 0</em>
            </p>
            <div class="deal-card__next">
                <span>Aguardando definição da próxima ação</span>
            </div>
            <div class="deal-card__foot">
                <span>0d na etapa</span>
                <span>Manual</span>
            </div>`;

        card.querySelector('.deal-card__name').textContent = name;

        return card;
    };

    const openColumnComposer = () => {
        if (board.querySelector('.funnel-column--compose') !== null) {
            focusInput(board.querySelector('.funnel-column--compose form'));
            return;
        }

        const section = document.createElement('section');
        section.className = 'funnel-column funnel-column--compose';
        section.innerHTML = `
            <form class="funnel-compose" novalidate>
                <input class="funnel-compose__input" type="text" name="columnName" placeholder="Nome da coluna" autocomplete="off" maxlength="60" aria-label="Nome da coluna">
                <div class="funnel-compose__actions">
                    <button class="funnel-compose__submit" type="submit">Adicionar coluna</button>
                    <button class="funnel-compose__cancel" type="button" data-cancel aria-label="Desistir de criar a coluna">×</button>
                </div>
            </form>`;

        board.appendChild(section);
        focusInput(section);

        const form = section.querySelector('form');
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const input = form.querySelector('.funnel-compose__input');
            const name = input.value.trim();

            if (name === '') {
                cancelCompose(form);
                return;
            }

            const column = buildColumn(name);
            section.replaceWith(column);
            updateKpis();
            scrollToColumn(column);
        });

        form.querySelector('[data-cancel]').addEventListener('click', () => cancelCompose(form));
        form.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                cancelCompose(form);
            }
        });
    };

    const openCardComposer = (column) => {
        const cards = column.querySelector('[data-cards]');
        const existing = column.querySelector('.funnel-card-compose');

        if (existing !== null) {
            focusInput(existing);
            return;
        }

        const form = document.createElement('form');
        form.className = 'funnel-compose funnel-card-compose';
        form.innerHTML = `
            <input class="funnel-compose__input" type="text" name="cardName" placeholder="Título do negócio" autocomplete="off" maxlength="80" aria-label="Título do negócio">
            <div class="funnel-compose__actions">
                <button class="funnel-compose__submit" type="submit">Adicionar cartão</button>
                <button class="funnel-compose__cancel" type="button" data-cancel aria-label="Desistir de criar o cartão">×</button>
            </div>`;

        cards.after(form);
        focusInput(form);

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const input = form.querySelector('.funnel-compose__input');
            const name = input.value.trim();

            if (name === '') {
                form.remove();
                return;
            }

            const card = buildCard(name);
            cards.appendChild(card);
            form.remove();
            updateKpis();
        });

        form.querySelector('[data-cancel]').addEventListener('click', () => form.remove());
        form.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                form.remove();
            }
        });
    };

    const scrollToColumn = (column) => {
        const boardRect = board.getBoundingClientRect();
        const columnRect = column.getBoundingClientRect();

        board.scrollBy({
            left: columnRect.left - boardRect.left - 12,
            behavior: 'smooth',
        });
    };

    const startTitleEditing = (column) => {
        const heading = column.querySelector('.funnel-column__heading');
        const name = column.querySelector('.funnel-column__name');
        const button = name?.querySelector('[data-column-title]');

        if (heading === null || name === null || button === null || name.querySelector('input') !== null) {
            return;
        }

        const original = button.textContent;
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'funnel-column__title-input';
        input.value = original;
        input.maxLength = 60;
        input.setAttribute('aria-label', 'Nome da coluna');

        heading.draggable = false;
        heading.classList.add('is-editing');
        name.replaceChildren(input);
        input.focus();
        input.select();

        let finished = false;
        const finish = (save) => {
            if (finished) {
                return;
            }
            finished = true;

            const value = input.value.trim();
            if (save && value !== '') {
                button.textContent = value;

                const remove = column.querySelector('[data-column-delete]');
                if (remove !== null) {
                    remove.setAttribute('aria-label', `Excluir coluna ${value}`);
                }
            }

            name.replaceChildren(button);
            heading.draggable = true;
            heading.classList.remove('is-editing');
        };

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                finish(true);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                finish(false);
            }
        });
        input.addEventListener('blur', () => finish(true));
    };

    root.addEventListener('click', (event) => {
        const title = event.target.closest('[data-column-title]');
        if (title !== null) {
            if (suppressTitleClick) {
                return;
            }
            const column = title.closest('[data-column]');
            if (column !== null) {
                startTitleEditing(column);
            }
            return;
        }

        const addColumn = event.target.closest('[data-add-column]');
        if (addColumn !== null) {
            openColumnComposer();
            return;
        }

        const addCard = event.target.closest('[data-add-card]');
        if (addCard !== null) {
            const column = addCard.closest('[data-column]');
            if (column !== null) {
                openCardComposer(column);
            }
            return;
        }

        const removeColumn = event.target.closest('[data-column-delete]');
        if (removeColumn !== null) {
            const column = removeColumn.closest('[data-column]');
            if (column === null || column.querySelector('[data-card]') !== null) {
                return;
            }
            column.remove();
            updateKpis();
        }
    });

    board.addEventListener('dragstart', (event) => {
        const handle = event.target.closest('[data-column-handle]');
        if (handle !== null) {
            const column = handle.closest('[data-column]');
            if (column === null) {
                return;
            }
            draggedColumn = column;
            column.classList.add('is-column-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', column.querySelector('.funnel-column__name')?.textContent ?? '');
            return;
        }

        const card = event.target.closest('[data-card]');
        if (card !== null) {
            draggedCard = card;
            card.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.querySelector('.deal-card__name')?.textContent ?? '');
        }
    });

    board.addEventListener('dragend', () => {
        const draggedAColumn = draggedColumn !== null;
        clearDragState();
        updateKpis();

        if (draggedAColumn) {
            suppressTitleClick = true;
            window.setTimeout(() => {
                suppressTitleClick = false;
            }, 80);
        }
    });

    board.addEventListener('dragover', (event) => {
        if (draggedColumn !== null) {
            event.preventDefault();
            clearDropMarks();

            const target = event.target.closest('[data-column]');
            if (target === null || target === draggedColumn) {
                return;
            }

            const rect = target.getBoundingClientRect();
            const after = event.clientX > rect.left + rect.width / 2;
            target.classList.add(after ? 'is-drop-after' : 'is-drop-before');
            columnDrop = { target, after };
            return;
        }

        if (draggedCard === null) {
            return;
        }

        const column = event.target.closest('[data-column]');
        if (column === null) {
            return;
        }

        event.preventDefault();
        board.querySelectorAll('.is-drop-target, .deal-card.is-drop-before').forEach((element) => {
            element.classList.remove('is-drop-target', 'is-drop-before');
        });

        const cards = [...column.querySelectorAll('[data-card]:not(.is-dragging)')];
        let reference = null;
        for (const card of cards) {
            const rect = card.getBoundingClientRect();
            if (event.clientY < rect.top + rect.height / 2) {
                reference = card;
                break;
            }
        }

        reference?.classList.add('is-drop-before');

        const container = column.querySelector('[data-cards]');
        container?.classList.add('is-drop-target');
        cardDrop = { column, reference };
    });

    board.addEventListener('drop', (event) => {
        if (draggedColumn !== null) {
            event.preventDefault();
            if (columnDrop !== null && columnDrop.target !== draggedColumn) {
                if (columnDrop.after) {
                    columnDrop.target.after(draggedColumn);
                } else {
                    columnDrop.target.before(draggedColumn);
                }
            }
            clearDragState();
            updateKpis();
            return;
        }

        if (draggedCard === null) {
            return;
        }

        event.preventDefault();
        const column = cardDrop?.column ?? event.target.closest('[data-column]');
        const reference = cardDrop?.reference ?? null;

        if (column !== null) {
            const container = column.querySelector('[data-cards]');
            if (container !== null) {
                if (reference !== null && reference.parentElement === container) {
                    container.insertBefore(draggedCard, reference);
                } else {
                    container.appendChild(draggedCard);
                }
            }
        }

        clearDragState();
        updateKpis();
    });

    // Fecha o menu de filtros ao clicar fora dele.
    document.addEventListener('click', (event) => {
        document.querySelectorAll('details.funnel-filter[open]').forEach((details) => {
            if (!details.contains(event.target)) {
                details.removeAttribute('open');
            }
        });
    });

    // Marca visualmente a opção escolhida no menu de filtros (sem filtrar ainda).
    root.querySelectorAll('.funnel-filter__option').forEach((option) => {
        option.addEventListener('click', () => {
            root.querySelectorAll('.funnel-filter__option').forEach((item) => {
                item.classList.remove('is-selected');
                item.setAttribute('aria-pressed', 'false');
                const check = item.querySelector('.funnel-filter__check');
                if (check !== null) check.textContent = '';
            });

            option.classList.add('is-selected');
            option.setAttribute('aria-pressed', 'true');
            const check = option.querySelector('.funnel-filter__check');
            if (check !== null) check.textContent = '✓';

            option.closest('details')?.removeAttribute('open');
        });
    });

    updateKpis();
}
