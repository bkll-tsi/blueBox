/**
 * Tarefas do negócio — lista compacta, edição inline e fallback POST (TASK-13).
 *
 * O fragmento é carregado no encaixe `#deal-tasks`. Sem JavaScript, os links
 * abrem o fragmento com o editor aberto e os formulários fazem POST tradicional.
 * Com JavaScript, criar/editar/excluir usam JSON e a seção é recarregada.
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

const openDialog = (dialog, trigger = null) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    dialog.__taskTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

    if (dialog.hasAttribute('open')) {
        dialog.removeAttribute('open');
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    const first = dialog.querySelector('[aria-invalid="true"]')
        ?? dialog.querySelector('input:not([type="hidden"]), textarea, select, button');

    if (first instanceof HTMLElement) {
        first.focus();
    }
};

const closeDialog = (dialog) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }

    const trigger = dialog.__taskTrigger;

    if (trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const requestJson = async (form) => {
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

const reloadSection = async (root, after = null) => {
    const slot = root.parentElement;
    const url = root.getAttribute('data-tasks-url') || root.getAttribute('data-tasks-base') || '';

    if (url === '' || slot === null) {
        window.location.reload();
        return;
    }

    slot.setAttribute('aria-busy', 'true');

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

        slot.innerHTML = await response.text();

        const next = slot.querySelector('[data-deal-tasks]');

        if (next instanceof HTMLElement) {
            setupRoot(next);

            if (typeof after === 'function') {
                after(next);
            }
        }
    } catch (error) {
        window.location.reload();
        return;
    } finally {
        slot.removeAttribute('aria-busy');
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

const selectionMap = (root) => {
    if (!(root.__taskSelection instanceof Map)) {
        root.__taskSelection = new Map();
    }

    return root.__taskSelection;
};

const renderSelection = (root) => {
    const map = selectionMap(root);
    const button = root.querySelector('[data-task-delete-active]');

    if (button instanceof HTMLButtonElement) {
        button.disabled = map.size === 0;
    }

    root.querySelectorAll('[data-task-item]').forEach((row) => {
        row.classList.toggle('is-selected', map.has(row.getAttribute('data-task-id') || ''));
    });
};

const setSelectedTask = (root, data = {}) => {
    const map = selectionMap(root);
    const id = data.id !== undefined && data.id !== null ? String(data.id) : '';

    map.clear();

    if (id !== '') {
        map.set(id, {
            id,
            action: String(data.action ?? ''),
            titulo: String(data.titulo ?? ''),
        });
    }

    renderSelection(root);
};

const toggleSelectedTask = (root, data = {}, selected = true) => {
    const map = selectionMap(root);
    const id = data.id !== undefined && data.id !== null ? String(data.id) : '';

    if (id === '') {
        return;
    }

    if (selected) {
        map.set(id, {
            id,
            action: String(data.action ?? ''),
            titulo: String(data.titulo ?? ''),
        });
    } else {
        map.delete(id);
    }

    renderSelection(root);
};

const selectedTasks = (root) => [...selectionMap(root).values()];

const updateTaskSummary = (root) => {
    const rows = [...root.querySelectorAll('[data-task-item]')];
    let pendentes = 0;
    let atrasadas = 0;
    let ativas = 0;
    let concluidas = 0;

    rows.forEach((row) => {
        if (row.classList.contains('deal-task--cancelled')) {
            return;
        }

        ativas++;

        if (row.classList.contains('deal-task--done')) {
            concluidas++;
            return;
        }

        pendentes++;

        if (row.classList.contains('deal-task--late')) {
            atrasadas++;
        }
    });

    const count = root.querySelector('[data-task-count]');

    if (count instanceof HTMLElement) {
        let text = `${pendentes} ${pendentes === 1 ? 'pendente' : 'pendentes'}`;

        if (atrasadas > 0) {
            text += ` · ${atrasadas} ${atrasadas === 1 ? 'atrasada' : 'atrasadas'}`;
        }

        count.textContent = text;
    }

    const percentual = ativas > 0 ? Math.round((concluidas / ativas) * 100) : 0;
    const percent = root.querySelector('.deal-tasks__percent');
    const fill = root.querySelector('.deal-tasks__fill');

    if (percent instanceof HTMLElement) {
        percent.textContent = `${percentual}%`;
    }

    if (fill instanceof HTMLElement) {
        fill.style.width = `${percentual}%`;
    }
};

const setupEditor = (root) => {
    const item = root.querySelector('[data-task-editor-item]');
    const form = root.querySelector('[data-task-editor]');

    if (!(item instanceof HTMLElement) || !(form instanceof HTMLFormElement)) {
        return;
    }

    const base = root.getAttribute('data-tasks-base') || form.action;
    const defaultResponsavel = root.getAttribute('data-default-responsavel') || '';
    const title = form.elements.namedItem('titulo');
    const prazo = form.elements.namedItem('prazo');
    const responsavel = form.elements.namedItem('responsavel_id');
    const feedback = form.querySelector('[data-task-feedback]');
    const submit = form.querySelector('[data-task-editor-save]');
    const remove = form.querySelector('[data-task-editor-delete]');
    const closeX = form.querySelector('[data-task-editor-close]');
    const deleteActive = root.querySelector('[data-task-delete-active]');

    const setMode = (mode, data = {}, trigger = null) => {
        const editing = mode === 'editar' && data.id !== undefined && String(data.id) !== '';
        const id = editing ? String(data.id) : '';

        form.reset();
        clearErrors(form, feedback);

        form.action = editing && data.action ? String(data.action) : base;
        form.dataset.taskId = id;
        form.dataset.taskDeleteUrl = editing ? String(data.deleteUrl ?? '') : '';
        form.dataset.taskTitle = editing ? String(data.titulo ?? '') : '';

        if (title instanceof HTMLTextAreaElement) {
            title.value = editing ? String(data.titulo ?? '') : '';
        }

        if (prazo instanceof HTMLInputElement) {
            prazo.value = editing ? String(data.prazo ?? '') : '';
        }

        if (responsavel instanceof HTMLSelectElement) {
            const resp = editing ? String(data.responsavel ?? '') : defaultResponsavel;

            if (resp !== '') {
                responsavel.value = resp;
            }
        }

        if (remove instanceof HTMLElement) {
            remove.hidden = !editing;

            if (remove instanceof HTMLAnchorElement) {
                remove.href = editing ? `${base}?excluir=${encodeURIComponent(id)}` : base;
            }
        }

        if (closeX instanceof HTMLElement) {
            closeX.hidden = editing;
        }

        root.querySelectorAll('[data-task-item]').forEach((row) => {
            const same = editing && row instanceof HTMLElement && row.getAttribute('data-task-id') === id;
            row.classList.toggle('is-hidden-for-edit', same);
        });

        setSelectedTask(root, editing
            ? { id, action: form.dataset.taskDeleteUrl, titulo: form.dataset.taskTitle }
            : {});

        item.hidden = false;
        form.__taskTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

        const empty = root.querySelector('.deal-tasks__empty');

        if (empty instanceof HTMLElement) {
            empty.hidden = true;
        }

        if (title instanceof HTMLTextAreaElement) {
            title.focus();
        }
    };

    const closeEditor = (focus = true) => {
        if (item.hidden) {
            return;
        }

        const trigger = form.__taskTrigger;
        item.hidden = true;
        form.reset();
        clearErrors(form, feedback);
        form.dataset.taskId = '';
        form.dataset.taskDeleteUrl = '';
        form.dataset.taskTitle = '';

        root.querySelectorAll('[data-task-item]').forEach((row) => {
            row.classList.remove('is-hidden-for-edit');
        });

        setSelectedTask(root, {});

        const empty = root.querySelector('.deal-tasks__empty');

        if (empty instanceof HTMLElement && root.querySelectorAll('[data-task-item]').length === 0) {
            empty.hidden = false;
        }

        if (focus && trigger instanceof HTMLElement && document.contains(trigger)) {
            trigger.focus();
        }
    };

    root.querySelectorAll('[data-task-new]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            setMode('nova', {}, link);
        });
    });

    root.querySelectorAll('[data-task-edit]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            setMode('editar', {
                id: link.getAttribute('data-task-id') || '',
                action: link.getAttribute('data-task-action') || '',
                titulo: link.getAttribute('data-task-titulo') || '',
                prazo: link.getAttribute('data-task-prazo') || '',
                responsavel: link.getAttribute('data-task-responsavel') || '',
                deleteUrl: link.getAttribute('data-task-delete-url') || '',
            }, link);
        });
    });

    root.querySelectorAll('[data-task-editor-cancel]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            closeEditor();
        });
    });

    if (closeX instanceof HTMLElement) {
        closeX.addEventListener('click', () => closeEditor());
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submit instanceof HTMLButtonElement && submit.dataset.submitting === '1') {
            return;
        }

        setBusy(submit, true);
        clearErrors(form, feedback);

        try {
            await requestJson(form);
            closeEditor(false);
            await reloadSection(root);
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                form.submit();
                return;
            }

            showErrors(form, feedback, error.payload);
            setBusy(submit, false);
        }
    });

    const editorPayload = () => ({
        id: form.dataset.taskId || '',
        action: form.dataset.taskDeleteUrl || '',
        titulo: form.dataset.taskTitle || '',
    });

    if (remove instanceof HTMLElement) {
        remove.addEventListener('click', (event) => {
            const payload = editorPayload();

            if (payload.id === '' || payload.action === '') {
                return;
            }

            event.preventDefault();
            root.dispatchEvent(new CustomEvent('deal-task:confirm-delete', {
                bubbles: true,
                detail: { tasks: [payload], trigger: remove },
            }));
        });
    }

    if (deleteActive instanceof HTMLButtonElement) {
        deleteActive.addEventListener('click', () => {
            const tasks = !item.hidden && form.dataset.taskId !== ''
                ? [editorPayload()]
                : selectedTasks(root);

            if (tasks.length === 0 || tasks.some((task) => task.action === '')) {
                return;
            }

            root.dispatchEvent(new CustomEvent('deal-task:confirm-delete', {
                bubbles: true,
                detail: { tasks, trigger: deleteActive },
            }));
        });
    }

    if (!item.hidden && form.dataset.taskId !== '') {
        setSelectedTask(root, {
            id: form.dataset.taskId,
            action: form.dataset.taskDeleteUrl,
            titulo: form.dataset.taskTitle,
        });
    }
};

const setupDeleteDialog = (root) => {
    const dialog = root.querySelector('[data-task-delete-dialog]');
    const form = root.querySelector('[data-task-delete-form]');

    if (!(dialog instanceof HTMLDialogElement) || !(form instanceof HTMLFormElement)) {
        return;
    }

    const name = dialog.querySelector('[data-task-delete-name]');
    const feedback = dialog.querySelector('[data-task-delete-feedback]');
    const submit = dialog.querySelector('[data-task-delete-submit]');
    let pendingTasks = [];

    const requestDelete = async (url, csrf) => {
        const body = new FormData();
        body.append('_csrf', csrf);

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

    const prepare = (tasks) => {
        pendingTasks = tasks.filter((task) => task.action);
        const single = pendingTasks.length === 1 ? pendingTasks[0] : null;

        if (single !== null) {
            form.action = String(single.action);
        } else {
            form.action = root.getAttribute('data-tasks-url') || form.action;
        }

        if (name !== null) {
            name.textContent = single !== null
                ? (single.titulo || 'esta tarefa')
                : `${pendingTasks.length} tarefas selecionadas`;
        }

        clearErrors(form, feedback);
        setBusy(submit, false);

        return dialog;
    };

    root.addEventListener('deal-task:confirm-delete', (event) => {
        const detail = event instanceof CustomEvent ? event.detail : null;
        const tasks = Array.isArray(detail?.tasks)
            ? detail.tasks
            : (detail?.data ? [detail.data] : []);

        if (tasks.length === 0 || tasks.some((task) => !task.action)) {
            return;
        }

        openDialog(prepare(tasks), detail?.trigger ?? null);
    });

    root.querySelectorAll('[data-task-delete-close]').forEach((button) => {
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
        const trigger = dialog.__taskTrigger;

        if (trigger instanceof HTMLElement && document.contains(trigger)) {
            trigger.focus();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submit instanceof HTMLButtonElement && submit.dataset.submitting === '1') {
            return;
        }

        const csrfInput = form.elements.namedItem('_csrf');
        const csrf = csrfInput instanceof HTMLInputElement ? csrfInput.value : '';

        if (pendingTasks.length === 0 || csrf === '') {
            showErrors(form, feedback, {
                error: { message: 'Sua sessão expirou. Atualize a página e tente novamente.' },
            });
            return;
        }

        setBusy(submit, true);
        clearErrors(form, feedback);

        try {
            for (const task of pendingTasks) {
                await requestDelete(task.action, csrf);
            }

            closeDialog(dialog);
            closeEditor(root, false);
            setSelectedTask(root, {});
            await reloadSection(root);
        } catch (error) {
            if (!(error instanceof Error) || !('status' in error)) {
                if (pendingTasks.length === 1) {
                    form.action = pendingTasks[0].action;
                    form.submit();
                    return;
                }

                window.alert(FALLBACK_MESSAGE);
                closeDialog(dialog);
                await reloadSection(root);
                return;
            }

            showErrors(form, feedback, error.payload);
            setBusy(submit, false);

            if (pendingTasks.length > 1) {
                await reloadSection(root);
            }
        }
    });

    if (dialog.getAttribute('data-open') === '1') {
        pendingTasks = form.action
            ? [{ id: '', action: form.action, titulo: name?.textContent?.trim() || '' }]
            : [];
        openDialog(dialog);
    }
};

const closeEditor = (root, focus = true) => {
    const item = root.querySelector('[data-task-editor-item]');
    const form = root.querySelector('[data-task-editor]');

    if (!(item instanceof HTMLElement) || !(form instanceof HTMLFormElement) || item.hidden) {
        return;
    }

    const trigger = form.__taskTrigger;
    item.hidden = true;

    root.querySelectorAll('[data-task-item]').forEach((row) => {
        row.classList.remove('is-hidden-for-edit');
    });

    setSelectedTask(root, {});

    const empty = root.querySelector('.deal-tasks__empty');

    if (empty instanceof HTMLElement && root.querySelectorAll('[data-task-item]').length === 0) {
        empty.hidden = false;
    }

    if (focus && trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const setupHideDone = (root) => {
    const button = root.querySelector('[data-task-hide-done]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    button.addEventListener('click', () => {
        const hiding = !root.classList.contains('is-hiding-done');
        root.classList.toggle('is-hiding-done', hiding);
        root.dataset.hidingDone = hiding ? '1' : '0';
        button.setAttribute('aria-pressed', hiding ? 'true' : 'false');
        button.textContent = hiding ? 'Mostrar itens marcados' : 'Ocultar itens marcados';
    });
};

const setupToggle = (root) => {
    root.querySelectorAll('[data-task-toggle-form]').forEach((form) => {
        const checkbox = form.querySelector('[data-task-toggle]');
        const item = form.closest('[data-task-item]');

        if (!(checkbox instanceof HTMLInputElement) || !(item instanceof HTMLElement)) {
            return;
        }

        const action = form.querySelector('input[name="acao"]');

        const applyState = (done) => {
            checkbox.checked = done;
            item.classList.toggle('deal-task--done', done);
            updateTaskSummary(root);
        };

        const setNextAction = (done) => {
            if (action instanceof HTMLInputElement) {
                action.value = done ? 'reabrir' : 'concluir';
            }
        };

        checkbox.addEventListener('change', async () => {
            const done = checkbox.checked;
            const wasDone = item.classList.contains('deal-task--done');
            const selection = {
                id: form.getAttribute('data-task-id') || item.getAttribute('data-task-id') || '',
                action: form.getAttribute('data-task-delete-url') || '',
                titulo: form.getAttribute('data-task-title') || '',
            };
            const wasSelected = selectionMap(root).has(selection.id);

            closeEditor(root, false);
            toggleSelectedTask(root, selection, done);

            if (action instanceof HTMLInputElement) {
                action.value = wasDone ? 'reabrir' : 'concluir';
            }

            applyState(done);
            item.dataset.optimistic = '1';

            try {
                await requestJson(form);
                setNextAction(done);
                item.removeAttribute('data-optimistic');
            } catch (error) {
                item.removeAttribute('data-optimistic');

                if (!(error instanceof Error) || !('status' in error)) {
                    form.submit();
                    return;
                }

                applyState(wasDone);
                setNextAction(wasDone);
                toggleSelectedTask(root, selection, wasSelected);
                window.alert(error.payload?.error?.message || FALLBACK_MESSAGE);
            }
        });
    });
};

const setupRoot = (root) => {
    if (!(root instanceof HTMLElement) || root.dataset.taskReady === '1') {
        return;
    }

    root.dataset.taskReady = '1';
    setupEditor(root);
    setupDeleteDialog(root);
    setupHideDone(root);
    setupToggle(root);
};

const scan = () => {
    document.querySelectorAll('[data-deal-tasks]').forEach(setupRoot);
};

let started = false;

export function initDealTasks() {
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
    document.addEventListener('DOMContentLoaded', initDealTasks, { once: true });
} else {
    initDealTasks();
}
