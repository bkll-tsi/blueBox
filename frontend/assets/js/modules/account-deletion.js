/**
 * Zona de risco — confirmação em duas etapas da exclusão de conta.
 *
 * O envio real continua sendo o formulário HTML. Sem JavaScript ele funciona
 * direto; com JavaScript, o submit abre o <dialog> de resumo e o botão de
 * confirmação reenviar o mesmo formulário.
 */

const initAccountDeletion = () => {
    const root = document.querySelector('[data-account-deletion]');
    if (root === null) {
        return;
    }

    const form = root.querySelector('[data-deletion-form]');
    const dialog = root.querySelector('[data-deletion-dialog]');
    const submit = root.querySelector('[data-deletion-submit]');

    if (form === null || dialog === null) {
        return;
    }

    const confirmButton = dialog.querySelector('[data-deletion-confirm]');
    const cancelButtons = [...dialog.querySelectorAll('[data-deletion-cancel]')];
    const supportsModal = typeof dialog.showModal === 'function';

    let allowSubmit = false;
    let lastTrigger = null;

    const openDialog = () => {
        lastTrigger = submit;

        if (supportsModal) {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        if (confirmButton !== null && typeof confirmButton.focus === 'function') {
            confirmButton.focus();
        }
    };

    const closeDialog = () => {
        allowSubmit = false;

        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
            if (lastTrigger !== null && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }
    };

    form.addEventListener('submit', (event) => {
        if (allowSubmit) {
            return;
        }

        event.preventDefault();
        openDialog();
    });

    if (confirmButton !== null) {
        confirmButton.addEventListener('click', () => {
            allowSubmit = true;

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }

    cancelButtons.forEach((button) => {
        button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('close', () => {
        allowSubmit = false;

        if (lastTrigger !== null && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAccountDeletion, { once: true });
} else {
    initAccountDeletion();
}
