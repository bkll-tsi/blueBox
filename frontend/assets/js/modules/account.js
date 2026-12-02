/**
 * Dados da conta — máscara de CNPJ, confirmação de alteração e modal de porte.
 *
 * Sem JavaScript, o formulário de dados continua funcionando e o formulário de
 * porte fica disponível no bloco <noscript> da página.
 */

const onlyDigits = (value) => String(value ?? '').replace(/\D+/g, '');

const formatCnpj = (value) => {
    const digits = onlyDigits(value).slice(0, 14);
    let out = digits;

    if (digits.length > 2) {
        out = digits.slice(0, 2) + '.' + digits.slice(2);
    }
    if (digits.length > 5) {
        out = digits.slice(0, 2) + '.' + digits.slice(2, 5) + '.' + digits.slice(5);
    }
    if (digits.length > 8) {
        out = digits.slice(0, 2) + '.' + digits.slice(2, 5) + '.' + digits.slice(5, 8) + '/' + digits.slice(8);
    }
    if (digits.length > 12) {
        out = digits.slice(0, 2) + '.' + digits.slice(2, 5) + '.' + digits.slice(5, 8) + '/' + digits.slice(8, 12) + '-' + digits.slice(12);
    }

    return out;
};

const initAccountForm = (root) => {
    const form = root.querySelector('[data-account-form]');
    if (form === null) {
        return;
    }

    const cnpjInput = form.querySelector('[data-mask="cnpj"]');

    if (cnpjInput !== null) {
        cnpjInput.addEventListener('input', () => {
            cnpjInput.value = formatCnpj(cnpjInput.value);
        });

        if (cnpjInput.value !== '') {
            cnpjInput.value = formatCnpj(cnpjInput.value);
        }
    }

    form.addEventListener('submit', (event) => {
        if (cnpjInput === null) {
            return;
        }

        const original = onlyDigits(form.dataset.originalCnpj || '');
        const atual = onlyDigits(cnpjInput.value);

        if (atual !== original) {
            const confirmado = window.confirm(
                'O CNPJ da conta será alterado. Confirme que os dados cadastrais e fiscais estão corretos antes de salvar.'
            );

            if (!confirmado) {
                event.preventDefault();
                return;
            }
        }

        // O servidor salva sem máscara, mas o navegador envia o valor digitado.
        cnpjInput.value = atual;
    });
};

const initPorteDialog = (root) => {
    const dialog = root.querySelector('[data-porte-dialog]');
    if (dialog === null) {
        return;
    }

    const form = dialog.querySelector('[data-porte-form]');
    const openers = [...root.querySelectorAll('[data-porte-open]')];
    const closers = [...dialog.querySelectorAll('[data-porte-close]')];
    const checks = form !== null ? [...form.querySelectorAll('[data-porte-check]')] : [];
    const select = form !== null ? form.querySelector('[data-porte-select]') : null;
    const submit = form !== null ? form.querySelector('[data-porte-submit]') : null;
    const limitText = dialog.querySelector('[data-porte-limit]');
    const warning = dialog.querySelector('[data-porte-warning]');
    let lastTrigger = null;

    const supportsModal = typeof dialog.showModal === 'function';

    const sync = () => {
        if (form === null || select === null) {
            return;
        }

        const option = select.selectedOptions[0] ?? null;
        const limite = option !== null ? Number(option.dataset.limite || 0) : 0;
        const total = Number(form.dataset.usoTotal || 0);
        const todosMarcados = checks.every((checkbox) => checkbox.checked);
        const excede = limite > 0 && total > limite;

        if (limitText !== null) {
            limitText.textContent = limite > 0
                ? `Novo limite: ${limite} colaborador(es)`
                : 'Novo limite: — colaborador(es)';
        }

        if (warning !== null) {
            if (excede) {
                warning.textContent = `Remova ${total - limite} colaborador(es) antes de reduzir o porte.`;
                warning.hidden = false;
            } else {
                warning.textContent = '';
                warning.hidden = true;
            }
        }

        if (submit !== null) {
            submit.disabled = !todosMarcados || select.value === '' || excede;
        }
    };

    const open = (trigger) => {
        lastTrigger = trigger ?? null;

        if (supportsModal) {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        sync();
    };

    openers.forEach((button) => {
        button.addEventListener('click', () => open(button));
    });

    closers.forEach((button) => {
        button.addEventListener('click', () => {
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        });
    });

    dialog.addEventListener('close', () => {
        if (lastTrigger !== null && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
        lastTrigger = null;
    });

    checks.forEach((checkbox) => checkbox.addEventListener('change', sync));
    if (select !== null) {
        select.addEventListener('change', sync);
    }

    sync();

    if (root.dataset.porteOpenOnLoad === '1') {
        open(null);
    }
};

export function initAccount() {
    const root = document.querySelector('[data-account]');
    if (root === null) {
        return;
    }

    initAccountForm(root);
    initPorteDialog(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAccount, { once: true });
} else {
    initAccount();
}
