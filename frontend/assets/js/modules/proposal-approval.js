/**
 * Aprovação de proposta no painel (TASK-15).
 *
 * Abre o modal com os dados da proposta, mostra o motivo ao recusar e envia a
 * decisão via fetch. Depois do sucesso recarrega o painel para atualizar as
 * atividades e os valores.
 */

const closeDialog = (dialog) => {
    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }
};

const clearErrors = (form) => {
    form.querySelectorAll('[data-approval-error]').forEach((error) => {
        error.textContent = '';
        error.hidden = true;
    });
};

const showErrors = (form, fields, message) => {
    Object.entries(fields || {}).forEach(([name, text]) => {
        const error = form.querySelector(`[data-approval-error="${name}"]`);

        if (error !== null) {
            error.textContent = String(text ?? '');
            error.hidden = false;
        }
    });

    if (message !== '') {
        const general = form.querySelector('[data-approval-error="geral"]');

        if (general !== null) {
            general.textContent = message;
            general.hidden = false;
        }
    }
};

const submitDecision = async (event, form, dialog) => {
    event.preventDefault();

    if (form.dataset.submitting === '1') {
        return;
    }

    clearErrors(form);
    form.dataset.submitting = '1';

    const submit = event.submitter instanceof HTMLElement ? event.submitter : null;
    if (submit !== null) {
        submit.disabled = true;
    }

    try {
        const formData = new FormData(form);

        if (submit !== null && submit.hasAttribute('name')) {
            formData.set(submit.getAttribute('name') || '', submit.getAttribute('value') || '');
        }

        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData,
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
                    ? String(error.message || 'Não foi possível concluir a aprovação.')
                    : 'Não foi possível concluir a aprovação.'
            );

            const reason = form.querySelector('[data-approval-reason]');
            if (reason instanceof HTMLElement) {
                reason.focus();
            }

            return;
        }

        closeDialog(dialog);
        window.location.reload();
    } catch (error) {
        showErrors(form, {}, 'Não foi possível concluir a aprovação. Tente novamente.');
    } finally {
        form.dataset.submitting = '0';

        if (submit !== null) {
            submit.disabled = false;
        }
    }
};

export function initProposalApproval() {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const open = event.target.closest('[data-approval-open]');

        if (open instanceof HTMLElement) {
            const target = open.getAttribute('data-approval-target') || '';
            const dialog = target !== '' ? document.getElementById(target) : null;

            if (dialog instanceof HTMLDialogElement) {
                if (!dialog.open && typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else if (!dialog.open) {
                    dialog.setAttribute('open', '');
                }

                const form = dialog.querySelector('[data-approval-form]');
                const wrap = dialog.querySelector('[data-approval-reason-wrap]');
                const confirm = dialog.querySelector('[data-approval-reject-confirm]');
                const rejectButton = dialog.querySelector('[data-approval-reject]');
                const reason = dialog.querySelector('[data-approval-reason]');
                const action = dialog.querySelector('[data-approval-action]');

                if (form instanceof HTMLFormElement) {
                    clearErrors(form);
                    form.dataset.submitting = '0';
                }

                if (action instanceof HTMLInputElement) {
                    action.value = '';
                }

                if (wrap instanceof HTMLElement) {
                    wrap.hidden = true;
                }

                if (confirm instanceof HTMLElement) {
                    confirm.hidden = true;
                }

                if (rejectButton instanceof HTMLElement) {
                    rejectButton.removeAttribute('hidden');
                }

                if (reason instanceof HTMLTextAreaElement) {
                    reason.value = '';
                }

                const heading = dialog.querySelector('.clients-dialog__title, .approval-dialog__title');
                if (heading instanceof HTMLElement) {
                    heading.setAttribute('tabindex', '-1');
                    heading.focus({ preventScroll: true });
                }
            }

            return;
        }

        const close = event.target.closest('[data-approval-close]');

        if (close !== null) {
            const dialog = close.closest('[data-approval-dialog]');

            if (dialog instanceof HTMLDialogElement) {
                closeDialog(dialog);
            }

            return;
        }

        const choice = event.target.closest('[data-approval-approve], [data-approval-reject-confirm]');

        if (choice !== null) {
            const dialog = choice.closest('[data-approval-dialog]');
            const action = dialog !== null ? dialog.querySelector('[data-approval-action]') : null;

            if (action instanceof HTMLInputElement) {
                action.value = choice.hasAttribute('data-approval-approve') ? 'aprovar' : 'recusar';
            }
        }

        const reject = event.target.closest('[data-approval-reject]');

        if (reject !== null) {
            const dialog = reject.closest('[data-approval-dialog]');

            if (dialog === null) {
                return;
            }

            const wrap = dialog.querySelector('[data-approval-reason-wrap]');
            const confirm = dialog.querySelector('[data-approval-reject-confirm]');
            const reason = dialog.querySelector('[data-approval-reason]');

            if (wrap instanceof HTMLElement) {
                wrap.hidden = false;
            }

            if (confirm instanceof HTMLElement) {
                confirm.hidden = false;
            }

            reject.setAttribute('hidden', '');

            if (reason instanceof HTMLElement) {
                reason.focus();
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const dialog = event.target.closest('[data-approval-dialog]');

        if (dialog instanceof HTMLDialogElement && event.target === dialog) {
            closeDialog(dialog);
        }
    });

    document.addEventListener('submit', (event) => {
        if (!(event.target instanceof HTMLFormElement) || !event.target.matches('[data-approval-form]')) {
            return;
        }

        const dialog = event.target.closest('[data-approval-dialog]');

        if (dialog instanceof HTMLDialogElement) {
            void submitDecision(event, event.target, dialog);
        }
    });
}
