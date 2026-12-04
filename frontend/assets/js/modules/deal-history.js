/**
 * Aba Histórico do negócio (TASK-12).
 *
 * Controla o recolhimento da timeline do sistema, o editor rico de comentários,
 * a edição/exclusão apenas dos comentários do próprio autor e a atualização da
 * aba após cada escrita. O histórico do sistema não possui ações de escrita.
 */

const DEFAULT_CREATE_ERROR = 'Não foi possível publicar o comentário. Tente novamente.';
const DEFAULT_EDIT_ERROR = 'Não foi possível atualizar o comentário. Tente novamente.';
const DEFAULT_DELETE_ERROR = 'Não foi possível excluir o comentário. Tente novamente.';

const elementFrom = (target) => (target instanceof Element ? target : null);

const setBusy = (button, busy, idleLabel, busyLabel) => {
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    if (busy) {
        button.dataset.idleLabel = idleLabel || button.textContent || '';
        button.disabled = true;
        button.textContent = busyLabel || 'Salvando…';
        return;
    }

    button.disabled = false;
    button.textContent = button.dataset.idleLabel || idleLabel || 'Salvar';
};

const showFeedback = (form, selector, message) => {
    const feedback = form.querySelector(selector);

    if (feedback instanceof HTMLElement) {
        feedback.textContent = message;
        feedback.hidden = message === '';
    }
};

const syncEditor = (editor, value, submit) => {
    if (!(editor instanceof HTMLElement)) {
        return '';
    }

    const text = (editor.textContent || '').replace(/\u00A0/g, ' ').trim();

    if (text === '') {
        editor.innerHTML = '';
        editor.dataset.empty = '1';
    } else {
        editor.dataset.empty = '0';
    }

    if (value instanceof HTMLInputElement) {
        value.value = editor.innerHTML;
    }

    if (submit instanceof HTMLButtonElement) {
        submit.disabled = text === '';
    }

    return text;
};

const editorFromForm = (form) => {
    if (form.matches('[data-comment-edit-form]')) {
        return form.querySelector('[data-comment-edit-editor]');
    }

    return form.querySelector('[data-comment-editor]');
};

const valueFromForm = (form) => {
    if (form.matches('[data-comment-edit-form]')) {
        return form.querySelector('[data-comment-edit-value]');
    }

    return form.querySelector('[data-comment-value]');
};

const syncForm = (form) => {
    const editor = editorFromForm(form);
    const value = valueFromForm(form);
    const submit = form.querySelector('[data-comment-submit]');

    return syncEditor(editor, value, submit);
};

const placeCaretAtEnd = (editor) => {
    if (!(editor instanceof HTMLElement)) {
        return;
    }

    editor.focus();

    const selection = window.getSelection();

    if (selection === null) {
        return;
    }

    const range = document.createRange();
    range.selectNodeContents(editor);
    range.collapse(false);
    selection.removeAllRanges();
    selection.addRange(range);
};

const insertText = (editor, text) => {
    if (!(editor instanceof HTMLElement)) {
        return;
    }

    editor.focus();

    const selection = window.getSelection();

    if (selection === null || selection.rangeCount === 0) {
        document.execCommand('insertText', false, text);
        return;
    }

    const range = selection.getRangeAt(0);

    if (!editor.contains(range.commonAncestorContainer)) {
        placeCaretAtEnd(editor);
    }

    document.execCommand('insertText', false, text);
};

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const insertHtml = (editor, html) => {
    if (!(editor instanceof HTMLElement)) {
        return;
    }

    editor.focus();
    placeCaretAtEndIfOutside(editor);
    document.execCommand('insertHTML', false, html);
};

const updateToggle = (root, expanded) => {
    const details = root.querySelector('[data-history-details]');
    const toggle = root.querySelector('[data-history-toggle]');

    if (details instanceof HTMLElement) {
        details.hidden = !expanded;
    }

    if (toggle instanceof HTMLElement) {
        toggle.textContent = expanded ? 'Ocultar detalhes' : 'Mostrar detalhes';
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
};

const showHistoryFeedback = (root, message) => {
    const feedback = root.querySelector('[data-history-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.textContent = message;
        feedback.hidden = message === '';
    }
};

const hideHelpMessage = (form) => {
    const message = form.querySelector('[data-comment-help-message]');
    const button = form.querySelector('[data-comment-help]');

    if (message instanceof HTMLElement) {
        message.hidden = true;
    }

    if (button instanceof HTMLElement) {
        button.setAttribute('aria-expanded', 'false');
    }
};

const hideMentionList = (form) => {
    const list = form.querySelector('[data-comment-mentions]');
    const button = form.querySelector('[data-comment-mention]');

    if (list instanceof HTMLElement) {
        list.hidden = true;
    }

    if (button instanceof HTMLElement) {
        button.setAttribute('aria-expanded', 'false');
    }
};

const refreshTab = async (root, message) => {
    const url = root.getAttribute('data-history-tab-url') || '';

    if (url === '') {
        window.location.reload();
        return null;
    }

    const details = root.querySelector('[data-history-details]');
    const expanded = details instanceof HTMLElement ? !details.hidden : true;

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        window.location.reload();
        return null;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const next = doc.querySelector('[data-history-root]');

    if (!(next instanceof HTMLElement)) {
        window.location.reload();
        return null;
    }

    root.replaceWith(next);
    updateToggle(next, expanded);
    showHistoryFeedback(next, message);

    return next;
};

const submitCreate = async (event, form) => {
    event.preventDefault();

    if (form.dataset.submitting === '1') {
        return;
    }

    const root = form.closest('[data-history-root]');
    const text = syncForm(form);

    if (!(root instanceof HTMLElement)) {
        return;
    }

    if (text === '') {
        showFeedback(form, '[data-comment-feedback]', 'Escreva um comentário.');
        return;
    }

    form.dataset.submitting = '1';

    const submit = form.querySelector('[data-comment-submit]');
    setBusy(submit, true, 'Salvar', 'Salvando…');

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
            showFeedback(
                form,
                '[data-comment-feedback]',
                error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_CREATE_ERROR)
                    : DEFAULT_CREATE_ERROR
            );
            return;
        }

        const next = await refreshTab(root, String(payload.message || 'Comentário publicado.'));
        const editor = next?.querySelector('[data-comment-editor]');

        if (editor instanceof HTMLElement) {
            editor.focus();
        }
    } catch (error) {
        showFeedback(form, '[data-comment-feedback]', DEFAULT_CREATE_ERROR);
    } finally {
        form.dataset.submitting = '0';
        setBusy(submit, false, 'Salvar');
    }
};

const submitEdit = async (event, form) => {
    event.preventDefault();

    if (form.dataset.submitting === '1') {
        return;
    }

    const root = form.closest('[data-history-root]');
    const text = syncForm(form);

    if (!(root instanceof HTMLElement)) {
        return;
    }

    if (text === '') {
        showFeedback(form, '[data-comment-edit-feedback]', 'Escreva um comentário.');
        return;
    }

    const item = form.closest('[data-comment-item]');
    const comentarioId = item?.getAttribute('data-comment-id') || '';

    form.dataset.submitting = '1';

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
            showFeedback(
                form,
                '[data-comment-edit-feedback]',
                error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_EDIT_ERROR)
                    : DEFAULT_EDIT_ERROR
            );
            return;
        }

        const next = await refreshTab(root, String(payload.message || 'Comentário atualizado.'));
        const nextItem = next?.querySelector(`[data-comment-item][data-comment-id="${comentarioId}"]`);
        const edit = nextItem?.querySelector('[data-comment-edit]');

        if (edit instanceof HTMLElement) {
            edit.focus();
        }
    } catch (error) {
        showFeedback(form, '[data-comment-edit-feedback]', DEFAULT_EDIT_ERROR);
    } finally {
        form.dataset.submitting = '0';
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

    const trigger = dialog.__historyTrigger;

    if (trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const bindDialog = (dialog) => {
    if (dialog.dataset.historyBound === '1') {
        return;
    }

    dialog.dataset.historyBound = '1';

    dialog.addEventListener('close', () => {
        const trigger = dialog.__historyTrigger;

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

const openDeleteDialog = (button) => {
    const root = button.closest('[data-history-root]');
    const dialog = root instanceof HTMLElement
        ? root.querySelector('[data-comment-delete-dialog]')
        : null;

    if (!(root instanceof HTMLElement) || !(dialog instanceof HTMLDialogElement)) {
        return;
    }

    bindDialog(dialog);

    const form = dialog.querySelector('[data-comment-delete-form]');
    const name = dialog.querySelector('[data-comment-delete-name]');
    const action = button.getAttribute('data-comment-delete-url') || '';

    if (!(form instanceof HTMLFormElement) || action === '') {
        return;
    }

    form.action = action;
    form.dataset.ready = '1';
    delete form.dataset.submitting;

    if (name instanceof HTMLElement) {
        name.textContent = button.getAttribute('data-comment-name') || 'este usuário';
    }

    showFeedback(form, '[data-comment-delete-feedback]', '');
    dialog.__historyTrigger = button;

    if (dialog.open) {
        dialog.close();
    }

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    const cancel = dialog.querySelector('[data-comment-delete-cancel]');

    if (cancel instanceof HTMLElement) {
        cancel.focus();
    }
};

const submitDelete = async (event, form) => {
    event.preventDefault();

    if (form.dataset.submitting === '1' || form.dataset.ready !== '1') {
        return;
    }

    const root = form.closest('[data-history-root]');
    const dialog = form.closest('dialog');

    if (!(root instanceof HTMLElement)) {
        return;
    }

    form.dataset.submitting = '1';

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
            showFeedback(
                form,
                '[data-comment-delete-feedback]',
                error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_DELETE_ERROR)
                    : DEFAULT_DELETE_ERROR
            );
            return;
        }

        if (dialog instanceof HTMLDialogElement) {
            closeDialog(dialog);
        }

        const next = await refreshTab(root, String(payload.message || 'Comentário excluído.'));
        const toggle = next?.querySelector('[data-history-toggle]');

        if (toggle instanceof HTMLElement) {
            toggle.focus();
        }
    } catch (error) {
        showFeedback(form, '[data-comment-delete-feedback]', DEFAULT_DELETE_ERROR);
    } finally {
        form.dataset.submitting = '0';
    }
};

const loadMore = async (event, link) => {
    event.preventDefault();

    if (link.dataset.loading === '1') {
        return;
    }

    const root = link.closest('[data-history-root]');
    const list = root instanceof HTMLElement ? root.querySelector('[data-history-list]') : null;
    const more = root instanceof HTMLElement ? root.querySelector('[data-history-more]') : null;

    if (!(root instanceof HTMLElement) || !(list instanceof HTMLElement) || !(more instanceof HTMLElement)) {
        return;
    }

    link.dataset.loading = '1';
    link.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(link.getAttribute('href') || '', {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('load_failed');
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const items = [...doc.querySelectorAll('[data-history-item]')];

        items.forEach((item) => {
            list.appendChild(document.importNode(item, true));
        });

        if (items.length < 30) {
            more.hidden = true;
            return;
        }

        const pagina = Number.parseInt(link.getAttribute('data-pagina') || '1', 10) + 1;
        const url = new URL(link.getAttribute('href') || '', window.location.href);
        url.searchParams.set('pagina', String(pagina));
        link.setAttribute('href', url.toString());
        link.setAttribute('data-pagina', String(pagina));
    } catch (error) {
        more.hidden = true;
    } finally {
        link.dataset.loading = '0';
        link.removeAttribute('aria-busy');
    }
};

const copyFileToComment = async (form, file) => {
    const docsUrl = form.getAttribute('data-docs-url') || '';
    const editor = form.querySelector('[data-comment-editor]');
    const tokenInput = form.querySelector('input[name="_csrf"]');
    const token = tokenInput instanceof HTMLInputElement ? tokenInput.value : '';

    if (!(editor instanceof HTMLElement) || file.size <= 0) {
        return;
    }

    if (docsUrl === '') {
        insertText(editor, 'Anexo: ' + file.name);
        syncForm(form);
        return;
    }

    if (file.size > 5242880) {
        showFeedback(form, '[data-comment-feedback]', 'Arquivo acima de 5 MB.');
        return;
    }

    const extension = (file.name.split('.').pop() || '').toLowerCase();

    if (!['pdf', 'png', 'jpg', 'jpeg', 'docx'].includes(extension)) {
        showFeedback(form, '[data-comment-feedback]', 'Tipo de arquivo não permitido.');
        return;
    }

    showFeedback(form, '[data-comment-feedback]', '');

    const data = new FormData();
    data.set('_csrf', token);
    data.set('tipo_documento', 'outro');
    data.set('nome_exibicao', file.name);
    data.append('arquivo', file, file.name);

    try {
        const response = await fetch(docsUrl, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': token,
            },
        });

        const payload = await response.json().catch(() => null);

        if (!response.ok || payload === null || payload.ok !== true) {
            const error = payload !== null && typeof payload === 'object' ? payload.error : null;
            showFeedback(
                form,
                '[data-comment-feedback]',
                error !== null && typeof error === 'object'
                    ? String(error.message || 'Não foi possível anexar o documento.')
                    : 'Não foi possível anexar o documento.'
            );
            return;
        }

        const documento = payload.data !== null && typeof payload.data === 'object' ? payload.data : null;
        const documentoId = documento !== null ? String(documento.id || '') : '';

        if (documentoId === '') {
            throw new Error('missing_document');
        }

        const titulo = documento !== null && documento.titulo
            ? String(documento.titulo)
            : file.name;
        const downloadUrl = docsUrl.replace(/\/$/, '') + '/' + encodeURIComponent(documentoId);

        insertHtml(
            editor,
            '<a href="' + escapeHtml(downloadUrl) + '">Anexo: ' + escapeHtml(titulo) + '</a>&nbsp;'
        );
        syncForm(form);
    } catch (error) {
        showFeedback(form, '[data-comment-feedback]', 'Não foi possível anexar o documento. Tente novamente.');
    }
};

const handleFormat = (button) => {
    const form = button.closest('[data-comment-form]');

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const editor = form.querySelector('[data-comment-editor]');

    if (!(editor instanceof HTMLElement)) {
        return;
    }

    const command = button.getAttribute('data-comment-format') || '';

    if (command === '') {
        return;
    }

    placeCaretAtEndIfOutside(editor);

    if (command === 'createLink') {
        const url = window.prompt('URL do link:');

        if (url === null || !/^(https?:\/\/|mailto:)/i.test(url.trim())) {
            return;
        }

        document.execCommand('createLink', false, url.trim());
    } else {
        document.execCommand(command, false, null);
    }

    syncForm(form);
};

const placeCaretAtEndIfOutside = (editor) => {
    const selection = window.getSelection();

    if (selection === null || selection.rangeCount === 0) {
        placeCaretAtEnd(editor);
        return;
    }

    if (!editor.contains(selection.getRangeAt(0).commonAncestorContainer)) {
        placeCaretAtEnd(editor);
    }
};

const openEdit = (button) => {
    const item = button.closest('[data-comment-item]');
    const form = item?.querySelector('[data-comment-edit-form]');
    const content = item?.querySelector('[data-comment-content]');
    const actions = item?.querySelector('[data-comment-actions]');

    if (!(item instanceof HTMLElement) || !(form instanceof HTMLFormElement)) {
        return;
    }

    if (content instanceof HTMLElement) {
        content.hidden = true;
    }

    if (actions instanceof HTMLElement) {
        actions.hidden = true;
    }

    form.hidden = false;

    const editor = form.querySelector('[data-comment-edit-editor]');

    if (editor instanceof HTMLElement) {
        placeCaretAtEnd(editor);
    }
};

const closeEdit = (button) => {
    const item = button.closest('[data-comment-item]');
    const form = item?.querySelector('[data-comment-edit-form]');
    const content = item?.querySelector('[data-comment-content]');
    const actions = item?.querySelector('[data-comment-actions]');

    if (!(item instanceof HTMLElement) || !(form instanceof HTMLFormElement)) {
        return;
    }

    form.hidden = true;

    if (content instanceof HTMLElement) {
        content.hidden = false;
    }

    if (actions instanceof HTMLElement) {
        actions.hidden = false;
    }

    const edit = actions?.querySelector('[data-comment-edit]');

    if (edit instanceof HTMLElement) {
        edit.focus();
    }
};

export function initDealHistory() {
    document.addEventListener('mousedown', (event) => {
        const target = elementFrom(event.target);

        if (target !== null && target.closest('[data-comment-format], [data-comment-mention]') !== null) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', (event) => {
        const target = elementFrom(event.target);

        if (target === null) {
            return;
        }

        const toggle = target.closest('[data-history-toggle]');
        const format = target.closest('[data-comment-format]');
        const mention = target.closest('[data-comment-mention]');
        const mentionOption = target.closest('[data-comment-mention-option]');
        const help = target.closest('[data-comment-help]');
        const attach = target.closest('[data-comment-attach]');
        const edit = target.closest('[data-comment-edit]');
        const cancelEdit = target.closest('[data-comment-edit-cancel]');
        const remove = target.closest('[data-comment-delete]');
        const cancelDelete = target.closest('[data-comment-delete-cancel]');
        const next = target.closest('[data-history-next]');

        if (toggle instanceof HTMLElement) {
            const root = toggle.closest('[data-history-root]');
            const details = root instanceof HTMLElement
                ? root.querySelector('[data-history-details]')
                : null;

            if (root instanceof HTMLElement && details instanceof HTMLElement) {
                updateToggle(root, details.hidden);
            }
            return;
        }

        if (format instanceof HTMLElement) {
            event.preventDefault();
            handleFormat(format);
            return;
        }

        if (mentionOption instanceof HTMLElement) {
            event.preventDefault();

            const form = mentionOption.closest('[data-comment-form]');
            const editor = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-editor]')
                : null;
            const nome = mentionOption.getAttribute('data-mention-name') || '';
            const href = mentionOption.getAttribute('data-mention-href') || '';
            const userId = mentionOption.getAttribute('data-mention-user-id') || '';

            if (form instanceof HTMLFormElement && editor instanceof HTMLElement && nome !== '') {
                if (href !== '' && /^[1-9]\d*$/.test(userId)) {
                    insertHtml(
                        editor,
                        '<a href="' + escapeHtml(href) + '" data-mencao-id="' + escapeHtml(userId) + '">@'
                            + escapeHtml(nome) + '</a>&nbsp;'
                    );
                } else {
                    insertText(editor, '@' + nome + ' ');
                }

                syncForm(form);
                hideMentionList(form);
                editor.focus();
            }
            return;
        }

        if (mention instanceof HTMLElement) {
            event.preventDefault();

            const form = mention.closest('[data-comment-form]');
            const list = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-mentions]')
                : null;

            if (form instanceof HTMLFormElement && list instanceof HTMLElement) {
                const willOpen = list.hidden;
                hideHelpMessage(form);
                list.hidden = !willOpen;
                mention.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

                if (willOpen) {
                    const first = list.querySelector('[data-comment-mention-option]');

                    if (first instanceof HTMLElement) {
                        first.focus();
                    }
                } else {
                    mention.focus();
                }
            }
            return;
        }

        if (help instanceof HTMLElement) {
            event.preventDefault();

            const form = help.closest('[data-comment-form]');
            const message = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-help-message]')
                : null;

            if (form instanceof HTMLFormElement && message instanceof HTMLElement) {
                const willOpen = message.hidden;
                hideMentionList(form);
                message.hidden = !willOpen;
                help.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

                if (!willOpen) {
                    help.focus();
                }
            }
            return;
        }

        if (attach instanceof HTMLElement) {
            event.preventDefault();

            const form = attach.closest('[data-comment-form]');
            const input = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-file]')
                : null;

            if (input instanceof HTMLInputElement) {
                input.click();
            }
            return;
        }

        if (edit instanceof HTMLElement) {
            event.preventDefault();
            openEdit(edit);
            return;
        }

        if (cancelEdit instanceof HTMLElement) {
            event.preventDefault();
            closeEdit(cancelEdit);
            return;
        }

        if (remove instanceof HTMLElement) {
            event.preventDefault();
            openDeleteDialog(remove);
            return;
        }

        if (cancelDelete instanceof HTMLElement) {
            event.preventDefault();

            const dialog = cancelDelete.closest('dialog');

            if (dialog instanceof HTMLDialogElement) {
                closeDialog(dialog);
            }
            return;
        }

        if (next instanceof HTMLAnchorElement) {
            void loadMore(event, next);
            return;
        }

        if (target.closest('[data-comment-help-message]') === null) {
            document.querySelectorAll('[data-comment-form]').forEach((form) => {
                if (form instanceof HTMLFormElement) {
                    hideHelpMessage(form);
                }
            });
        }

        if (target.closest('[data-comment-mentions]') === null) {
            document.querySelectorAll('[data-comment-form]').forEach((form) => {
                if (form instanceof HTMLFormElement) {
                    hideMentionList(form);
                }
            });
        }
    });

    document.addEventListener('input', (event) => {
        const target = elementFrom(event.target);
        const editor = target?.closest('[data-comment-editor], [data-comment-edit-editor]');
        const form = editor?.closest('form');

        if (editor instanceof HTMLElement && form instanceof HTMLFormElement) {
            syncForm(form);
        }
    });

    document.addEventListener('change', (event) => {
        const input = elementFrom(event.target);

        if (!(input instanceof HTMLInputElement) || !input.matches('[data-comment-file]')) {
            return;
        }

        const form = input.closest('[data-comment-form]');
        const file = input.files?.[0];

        if (form instanceof HTMLFormElement && file instanceof File) {
            void copyFileToComment(form, file);
        }

        input.value = '';
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const ajudasAbertas = [...document.querySelectorAll('[data-comment-help-message]')].filter(
            (message) => message instanceof HTMLElement && !message.hidden
        );
        const mencoesAbertas = [...document.querySelectorAll('[data-comment-mentions]')].filter(
            (list) => list instanceof HTMLElement && !list.hidden
        );

        if (ajudasAbertas.length === 0 && mencoesAbertas.length === 0) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        ajudasAbertas.forEach((message) => {
            const form = message.closest('[data-comment-form]');
            const button = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-help]')
                : null;

            if (form instanceof HTMLFormElement) {
                hideHelpMessage(form);
            }

            if (button instanceof HTMLElement) {
                button.focus();
            }
        });

        mencoesAbertas.forEach((list) => {
            const form = list.closest('[data-comment-form]');
            const button = form instanceof HTMLFormElement
                ? form.querySelector('[data-comment-mention]')
                : null;

            if (form instanceof HTMLFormElement) {
                hideMentionList(form);
            }

            if (button instanceof HTMLElement) {
                button.focus();
            }
        });
    }, true);

    document.addEventListener('submit', (event) => {
        const form = elementFrom(event.target)?.closest('form');

        if (form instanceof HTMLFormElement && form.matches('[data-comment-form]')) {
            void submitCreate(event, form);
            return;
        }

        if (form instanceof HTMLFormElement && form.matches('[data-comment-edit-form]')) {
            void submitEdit(event, form);
            return;
        }

        if (form instanceof HTMLFormElement && form.matches('[data-comment-delete-form]')) {
            void submitDelete(event, form);
        }
    });
}
