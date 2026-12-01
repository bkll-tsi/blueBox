/**
 * Equipe e permissões — confirmação de ações destrutivas e toggles com fetch.
 *
 * O formulário de permissões continua funcional sem JavaScript: os três
 * checkboxes e o botão "Salvar permissões" seguem o POST tradicional.
 */

const submitForm = (form) => {
    HTMLFormElement.prototype.submit.call(form);
};

const setStatus = (element, message, state) => {
    if (element === null) {
        return;
    }

    element.textContent = message;
    element.classList.remove('is-success', 'is-error');
    if (state === 'success') {
        element.classList.add('is-success');
    } else if (state === 'error') {
        element.classList.add('is-error');
    }
};

const syncAriaChecked = (checkbox) => {
    checkbox.setAttribute('aria-checked', checkbox.checked ? 'true' : 'false');
};

const initConfirm = (root) => {
    const dialog = root.querySelector('[data-team-dialog]');
    const title = root.querySelector('[data-dialog-title]');
    const message = root.querySelector('[data-dialog-message]');
    const confirmLabel = root.querySelector('[data-dialog-confirm]');
    let pendingForm = null;

    root.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (form === null) {
            return;
        }

        event.preventDefault();

        const dialogMessage = form.dataset.confirmMessage || 'Deseja continuar?';
        const dialogTitle = form.dataset.confirmTitle || 'Confirmar ação';
        const dialogLabel = form.dataset.confirmLabel || 'Confirmar';

        if (dialog === null || typeof dialog.showModal !== 'function') {
            if (window.confirm(dialogMessage)) {
                submitForm(form);
            }
            return;
        }

        pendingForm = form;
        if (title !== null) title.textContent = dialogTitle;
        if (message !== null) message.textContent = dialogMessage;
        if (confirmLabel !== null) confirmLabel.textContent = dialogLabel;

        dialog.returnValue = '';
        dialog.showModal();
    });

    if (dialog === null) {
        return;
    }

    dialog.addEventListener('close', () => {
        if (pendingForm === null) {
            return;
        }

        const form = pendingForm;
        pendingForm = null;

        if (dialog.returnValue === 'confirm') {
            submitForm(form);
        }
    });
};

const initPermissions = (root) => {
    root.querySelectorAll('[data-permissions-form]').forEach((form) => {
        const checkboxes = [...form.querySelectorAll('input[type="checkbox"][name]')];
        const status = form.querySelector('[data-permission-status]');
        const saveButton = form.querySelector('[data-permissions-save]');
        const csrfInput = form.querySelector('input[name="_csrf"]');
        let saved = checkboxes.map((checkbox) => checkbox.checked);
        let busy = false;

        if (saveButton !== null) {
            saveButton.hidden = true;
        }

        const restore = () => {
            checkboxes.forEach((checkbox, index) => {
                checkbox.checked = saved[index];
                syncAriaChecked(checkbox);
            });
        };

        const setBusy = (value) => {
            busy = value;
            form.setAttribute('aria-busy', value ? 'true' : 'false');
            checkboxes.forEach((checkbox) => {
                checkbox.disabled = value;
            });
        };

        const save = async () => {
            if (busy) {
                return;
            }

            setBusy(true);
            setStatus(status, 'Salvando…', '');

            const body = new URLSearchParams();
            body.set('_csrf', form.dataset.csrf || (csrfInput !== null ? csrfInput.value : ''));
            checkboxes.forEach((checkbox) => {
                body.set(checkbox.name, checkbox.checked ? '1' : '0');
            });

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                });

                const payload = await response.json().catch(() => null);

                if (!response.ok || payload === null || payload.ok !== true) {
                    const message = payload?.error?.message || 'Não foi possível salvar as permissões.';
                    throw new Error(message);
                }

                saved = checkboxes.map((checkbox) => checkbox.checked);
                checkboxes.forEach((checkbox) => {
                    checkbox.defaultChecked = checkbox.checked;
                    syncAriaChecked(checkbox);
                });

                if (typeof payload.csrf === 'string' && payload.csrf !== '') {
                    form.dataset.csrf = payload.csrf;
                    if (csrfInput !== null) {
                        csrfInput.value = payload.csrf;
                    }
                }

                setStatus(status, payload.message || 'Permissões atualizadas.', 'success');
            } catch (error) {
                restore();
                setStatus(status, error.message || 'Não foi possível salvar as permissões.', 'error');
            } finally {
                setBusy(false);
            }
        };

        checkboxes.forEach((checkbox) => {
            syncAriaChecked(checkbox);
            checkbox.addEventListener('change', () => {
                syncAriaChecked(checkbox);
                save();
            });
        });

        // Com JS ativo, o toggle salva na hora; o botão de fallback fica oculto.
        form.addEventListener('submit', (event) => {
            event.preventDefault();
        });
    });
};

export function initTeam() {
    const root = document.querySelector('[data-team]');
    if (root === null) {
        return;
    }

    initConfirm(root);
    initPermissions(root);
}

// A página carrega este módulo diretamente, sem depender do app.js do shell.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTeam, { once: true });
} else {
    initTeam();
}
