/**
 * Documentos do negócio — upload com progresso e exclusão com confirmação
 * (TASK-14).
 *
 * O fragmento da aba é carregado de forma assíncrona, por isso o módulo também
 * observa o DOM. Sem JavaScript, o download continua por link e a exclusão por
 * POST tradicional com CSRF.
 */

const MAX_BYTES = 5242880;
const ALLOWED_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'docx'];
const MSG_NO_FILE = 'Selecione um arquivo.';
const MSG_SIZE = 'Arquivo acima de 5 MB.';
const MSG_TYPE = 'Tipo de arquivo não permitido.';
const MSG_FAILURE = 'Falha no upload. Tente novamente.';
const MSG_DELETE_FAILURE = 'Não foi possível excluir o documento. Tente novamente.';

const extensionOf = (name) => {
    const parts = String(name ?? '').toLowerCase().split('.');
    return parts.length > 1 ? parts.pop() : '';
};

const sizeLabel = (bytes) => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} KB`;
    }

    return `${(bytes / (1024 * 1024)).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} MB`;
};

const validateFile = (file) => {
    if (!(file instanceof File)) {
        return MSG_NO_FILE;
    }

    if (file.size <= 0) {
        return MSG_NO_FILE;
    }

    if (file.size > MAX_BYTES) {
        return MSG_SIZE;
    }

    if (!ALLOWED_EXTENSIONS.includes(extensionOf(file.name))) {
        return MSG_TYPE;
    }

    return '';
};

const feedback = (root, message) => {
    const element = root.querySelector('[data-doc-feedback]');

    if (!(element instanceof HTMLElement)) {
        return;
    }

    element.textContent = message;
    element.hidden = message === '';
};

const toast = (root, message) => {
    const element = root.querySelector('[data-doc-toast]');

    if (!(element instanceof HTMLElement)) {
        return;
    }

    element.textContent = message;
    element.hidden = message === '';

    if (message !== '') {
        window.setTimeout(() => {
            if (document.contains(element)) {
                element.hidden = true;
                element.textContent = '';
            }
        }, 5000);
    }
};

const setProgress = (root, value, label = '') => {
    const wrapper = root.querySelector('[data-doc-progress]');
    const bar = root.querySelector('[data-doc-progressbar]');
    const fill = root.querySelector('[data-doc-progress-fill]');
    const text = root.querySelector('[data-doc-progress-label]');
    const percent = Math.max(0, Math.min(100, Math.round(value)));

    if (wrapper instanceof HTMLElement) {
        wrapper.hidden = false;
    }

    if (bar instanceof HTMLElement) {
        bar.setAttribute('aria-valuenow', String(percent));
    }

    if (fill instanceof HTMLElement) {
        fill.style.width = `${percent}%`;
    }

    if (text instanceof HTMLElement) {
        text.textContent = label !== '' ? label : `Enviando… ${percent}%`;
    }
};

const hideProgress = (root) => {
    const wrapper = root.querySelector('[data-doc-progress]');

    if (wrapper instanceof HTMLElement) {
        wrapper.hidden = true;
    }
};

const updateCsrf = (root, token) => {
    if (typeof token !== 'string' || token === '') {
        return;
    }

    root.setAttribute('data-csrf', token);
    root.querySelectorAll('input[name="_csrf"]').forEach((input) => {
        if (input instanceof HTMLInputElement) {
            input.value = token;
        }
    });
};

const parseJson = (xhr) => {
    try {
        return JSON.parse(xhr.responseText);
    } catch (error) {
        return null;
    }
};

const replaceSection = async (root) => {
    const url = root.getAttribute('data-docs-url') || '';

    if (url === '') {
        window.location.reload();
        return root;
    }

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
    const template = document.createElement('template');
    template.innerHTML = html.trim();
    const updated = template.content.querySelector('[data-documents]');

    if (!(updated instanceof HTMLElement)) {
        throw new Error('reload_invalid');
    }

    root.replaceWith(updated);
    initDocuments(updated);

    return updated;
};

const reloadAfterChange = async (root, message) => {
    try {
        const updated = await replaceSection(root);
        toast(updated, message);
    } catch (error) {
        window.location.reload();
    }
};

const uploadFile = (root, file, form = null, submit = null) => {
    if (file instanceof File) {
        const error = validateFile(file);

        if (error !== '') {
            feedback(root, error);
            return;
        }
    }

    feedback(root, '');
    toast(root, '');
    setProgress(root, 0);

    if (submit instanceof HTMLButtonElement) {
        submit.disabled = true;
    }

    const url = root.getAttribute('data-upload-url') || '';
    const token = root.getAttribute('data-csrf') || '';
    const data = form instanceof HTMLFormElement ? new FormData(form) : new FormData();
    data.delete('arquivo');
    data.set('_csrf', token);

    if (file instanceof File) {
        data.append('arquivo', file, file.name);
    }

    const xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('X-CSRF-Token', token);

    xhr.upload.addEventListener('progress', (event) => {
        if (event.lengthComputable && event.total > 0) {
            setProgress(root, (event.loaded / event.total) * 100);
        }
    });

    xhr.addEventListener('load', () => {
        const payload = parseJson(xhr);
        updateCsrf(root, payload?.csrf);

        if (xhr.status >= 200 && xhr.status < 300 && payload?.ok === true) {
            setProgress(root, 100, 'Upload concluído.');
            void reloadAfterChange(root, String(payload.message || 'Documento enviado.'));
            return;
        }

        hideProgress(root);
        feedback(root, String(payload?.error?.message || MSG_FAILURE));

        if (submit instanceof HTMLButtonElement) {
            submit.disabled = false;
        }
    });

    xhr.addEventListener('error', () => {
        hideProgress(root);
        feedback(root, MSG_FAILURE);

        if (submit instanceof HTMLButtonElement) {
            submit.disabled = false;
        }
    });

    xhr.addEventListener('abort', () => {
        hideProgress(root);
        feedback(root, MSG_FAILURE);

        if (submit instanceof HTMLButtonElement) {
            submit.disabled = false;
        }
    });

    xhr.send(data);
};

const showDialog = (dialog, trigger, focusTarget = null) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    dialog.__docTrigger = trigger instanceof HTMLElement ? trigger : document.activeElement;

    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }

    const target = focusTarget instanceof HTMLElement
        ? focusTarget
        : dialog.querySelector('button, input, select, textarea, a[href]');

    if (target instanceof HTMLElement) {
        target.focus();
    }
};

const hideDialog = (dialog) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }

    const trigger = dialog.__docTrigger;

    if (trigger instanceof HTMLElement && document.contains(trigger)) {
        trigger.focus();
    }
};

const openDeleteDialog = (dialog, form, trigger) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        form.submit();
        return;
    }

    dialog.setAttribute('data-doc-action', form.action);
    dialog.setAttribute('data-doc-csrf', String(new FormData(form).get('_csrf') || ''));

    const name = dialog.querySelector('[data-doc-delete-name]');

    if (name instanceof HTMLElement) {
        name.textContent = form.getAttribute('data-doc-name') || 'este documento';
    }

    const error = dialog.querySelector('[data-doc-delete-feedback]');

    if (error instanceof HTMLElement) {
        error.hidden = true;
        error.textContent = '';
    }

    const confirm = dialog.querySelector('button[type="submit"]');
    showDialog(dialog, trigger, confirm);
};

const submitDelete = (root, dialog, form) => {
    const feedbackElement = dialog.querySelector('[data-doc-delete-feedback]');
    const submit = form.querySelector('button[type="submit"]');

    if (feedbackElement instanceof HTMLElement) {
        feedbackElement.hidden = true;
        feedbackElement.textContent = '';
    }

    if (submit instanceof HTMLButtonElement) {
        submit.disabled = true;
    }

    const data = new FormData(form);
    data.set('_csrf', root.getAttribute('data-csrf') || String(data.get('_csrf') || ''));

    fetch(form.action, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': root.getAttribute('data-csrf') || '',
        },
    })
        .then(async (response) => {
            let payload = null;

            try {
                payload = await response.json();
            } catch (error) {
                payload = null;
            }

            if (!response.ok || payload?.ok !== true) {
                const failure = new Error('delete_failed');
                failure.payload = payload;
                throw failure;
            }

            updateCsrf(root, payload.csrf);
            hideDialog(dialog);
            await reloadAfterChange(root, String(payload.message || 'Documento excluído.'));
        })
        .catch((error) => {
            updateCsrf(root, error?.payload?.csrf);

            if (feedbackElement instanceof HTMLElement) {
                feedbackElement.textContent = String(error?.payload?.error?.message || MSG_DELETE_FAILURE);
                feedbackElement.hidden = false;
            }

            if (submit instanceof HTMLButtonElement) {
                submit.disabled = false;
            }
        });
};

export function initDocuments(root) {
    const section = root instanceof HTMLElement && root.matches('[data-documents]')
        ? root
        : document.querySelector('[data-documents]');

    if (!(section instanceof HTMLElement) || section.dataset.docReady === '1') {
        return;
    }

    section.dataset.docReady = '1';

    const input = section.querySelector('[data-doc-input]');
    const dropzone = section.querySelector('[data-doc-dropzone]');
    const openButton = section.querySelector('[data-doc-open]');
    const uploadDialog = section.querySelector('[data-doc-upload-dialog]');
    const uploadForm = section.querySelector('[data-doc-upload-form]');
    const deleteDialog = section.querySelector('[data-doc-delete-dialog]');
    const confirmForm = section.querySelector('[data-doc-delete-confirm]');
    const selected = section.querySelector('[data-doc-selected]');
    const selectedName = section.querySelector('[data-doc-selected-name]');
    const linkInput = section.querySelector('[data-doc-link]');
    const displayNameInput = section.querySelector('[data-doc-display-name]');
    const typeSelect = section.querySelector('[data-doc-type]');
    const customTypeWrap = section.querySelector('[data-doc-custom-type-wrap]');
    const customTypeInput = section.querySelector('[data-doc-custom-type]');
    const submitUpload = section.querySelector('[data-doc-submit]');
    let selectedFile = null;

    const toggleCustomType = () => {
        const isOther = typeSelect instanceof HTMLSelectElement && typeSelect.value === 'outro';

        if (customTypeWrap instanceof HTMLElement) {
            customTypeWrap.hidden = !isOther;
        }

        if (!isOther && customTypeInput instanceof HTMLInputElement) {
            customTypeInput.value = '';
        }

        if (isOther && customTypeInput instanceof HTMLInputElement) {
            customTypeInput.focus();
        }
    };

    const renderSelected = (file) => {
        if (selectedName instanceof HTMLElement && file instanceof File) {
            selectedName.textContent = `${file.name} · ${sizeLabel(file.size)}`;
        }

        if (selected instanceof HTMLElement) {
            selected.hidden = !(file instanceof File);
        }
    };

    const chooseFile = (file) => {
        const error = validateFile(file);

        if (error !== '') {
            selectedFile = null;
            renderSelected(null);
            feedback(section, error);
            return;
        }

        selectedFile = file;
        renderSelected(file);
        feedback(section, '');
        hideProgress(section);
    };

    const clearFile = () => {
        selectedFile = null;

        if (input instanceof HTMLInputElement) {
            input.value = '';
        }

        renderSelected(null);
        feedback(section, '');
        hideProgress(section);
    };

    const clearMetadata = () => {
        if (linkInput instanceof HTMLInputElement) {
            linkInput.value = '';
        }

        if (displayNameInput instanceof HTMLInputElement) {
            displayNameInput.value = '';
        }

        if (typeSelect instanceof HTMLSelectElement) {
            typeSelect.selectedIndex = 0;
        }

        if (customTypeInput instanceof HTMLInputElement) {
            customTypeInput.value = '';
        }

        if (customTypeWrap instanceof HTMLElement) {
            customTypeWrap.hidden = true;
        }
    };

    const closeUpload = () => {
        clearFile();
        clearMetadata();

        if (submitUpload instanceof HTMLButtonElement) {
            submitUpload.disabled = false;
        }

        hideDialog(uploadDialog);
    };

    if (input instanceof HTMLInputElement) {
        input.addEventListener('change', () => {
            const file = input.files instanceof FileList ? input.files[0] : null;

            if (file instanceof File) {
                chooseFile(file);
            }

            input.value = '';
        });
    }

    if (dropzone instanceof HTMLElement) {
        ['dragenter', 'dragover'].forEach((type) => {
            dropzone.addEventListener(type, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'dragend'].forEach((type) => {
            dropzone.addEventListener(type, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            dropzone.classList.remove('is-dragging');

            const file = event.dataTransfer?.files instanceof FileList
                ? event.dataTransfer.files[0]
                : null;

            if (file instanceof File) {
                chooseFile(file);
            }
        });
    }

    if (typeSelect instanceof HTMLSelectElement) {
        typeSelect.addEventListener('change', toggleCustomType);
    }

    if (openButton instanceof HTMLElement) {
        openButton.addEventListener('click', () => {
            showDialog(uploadDialog, openButton, input);
        });
    }

    const clearButton = section.querySelector('[data-doc-clear]');

    if (clearButton instanceof HTMLElement) {
        clearButton.addEventListener('click', clearFile);
    }

    if (uploadDialog instanceof HTMLDialogElement) {
        uploadDialog.querySelectorAll('[data-doc-upload-close]').forEach((button) => {
            button.addEventListener('click', closeUpload);
        });

        uploadDialog.addEventListener('click', (event) => {
            if (event.target === uploadDialog) {
                closeUpload();
            }
        });

        uploadDialog.addEventListener('close', () => {
            clearFile();
            clearMetadata();

            if (submitUpload instanceof HTMLButtonElement) {
                submitUpload.disabled = false;
            }

            const trigger = uploadDialog.__docTrigger;

            if (trigger instanceof HTMLElement && document.contains(trigger)) {
                trigger.focus();
            }
        });
    }

    if (uploadForm instanceof HTMLFormElement) {
        uploadForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const linkValue = linkInput instanceof HTMLInputElement ? linkInput.value.trim() : '';

            if (!(selectedFile instanceof File) && linkValue === '') {
                feedback(section, MSG_NO_FILE);
                return;
            }

            uploadFile(section, selectedFile, uploadForm, submitUpload);
        });
    }

    section.querySelectorAll('[data-doc-delete-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        form.addEventListener('submit', (event) => {
            if (!(deleteDialog instanceof HTMLDialogElement)) {
                return;
            }

            event.preventDefault();
            openDeleteDialog(deleteDialog, form, form.querySelector('[data-doc-delete]'));
        });
    });

    if (deleteDialog instanceof HTMLDialogElement) {
        deleteDialog.querySelectorAll('[data-doc-delete-close]').forEach((button) => {
            button.addEventListener('click', () => hideDialog(deleteDialog));
        });

        deleteDialog.addEventListener('click', (event) => {
            if (event.target === deleteDialog) {
                hideDialog(deleteDialog);
            }
        });

        deleteDialog.addEventListener('close', () => {
            const trigger = deleteDialog.__docTrigger;

            if (trigger instanceof HTMLElement && document.contains(trigger)) {
                trigger.focus();
            }
        });
    }

    if (confirmForm instanceof HTMLFormElement) {
        confirmForm.addEventListener('submit', (event) => {
            event.preventDefault();

            if (!(deleteDialog instanceof HTMLDialogElement)) {
                return;
            }

            const action = deleteDialog.getAttribute('data-doc-action') || '';
            const token = deleteDialog.getAttribute('data-doc-csrf') || '';

            if (action !== '') {
                confirmForm.action = action;
            }

            const csrf = confirmForm.querySelector('input[name="_csrf"]');

            if (csrf instanceof HTMLInputElement && token !== '') {
                csrf.value = token;
            }

            submitDelete(section, deleteDialog, confirmForm);
        });
    }
}

export function initUpload() {
    document.querySelectorAll('[data-documents]').forEach((section) => {
        initDocuments(section);
    });

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (!(node instanceof Element)) {
                    return;
                }

                if (node.matches('[data-documents]')) {
                    initDocuments(node);
                    return;
                }

                node.querySelectorAll('[data-documents]').forEach((section) => {
                    initDocuments(section);
                });
            });
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });
}
