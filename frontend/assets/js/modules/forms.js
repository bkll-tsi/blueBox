const CNPJ_MAX = 14;

function onlyDigits(value) {
    return String(value ?? '').replace(/\D+/g, '');
}

function formatCnpj(value) {
    const digits = onlyDigits(value).slice(0, CNPJ_MAX);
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
}

function formatWhatsapp(value) {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length <= 2) {
        return digits.length === 2 ? `(${digits}) ` : digits;
    }

    if (digits.length <= 6) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    }

    if (digits.length <= 10) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`;
    }

    return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
}

function applyMasks(root) {
    root.querySelectorAll('[data-mask]').forEach((input) => {
        const type = input.getAttribute('data-mask');

        const update = () => {
            if (type === 'cnpj') {
                input.value = formatCnpj(input.value);
            } else if (type === 'whatsapp') {
                input.value = formatWhatsapp(input.value);
            }
        };

        input.addEventListener('input', update);
        update();
    });
}

function stripMasksOnSubmit(root) {
    root.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[data-mask]').forEach((input) => {
                input.value = onlyDigits(input.value);
            });
        });
    });
}

function setupPasswordChecklist(root) {
    const input = root.querySelector('[data-password-input]');
    const checklist = root.querySelector('[data-password-checklist]');

    if (!input || !checklist) {
        return;
    }

    const rules = {
        length: (value) => {
            const size = Array.from(value).length;
            return size >= 12 && size <= 128;
        },
        upper: (value) => /[A-Z]/.test(value),
        lower: (value) => /[a-z]/.test(value),
        number: (value) => /[0-9]/.test(value),
        special: (value) => /[^\p{L}\p{M}\p{N}\s]/u.test(value),
        forbidden: (value) => !/["'\\<>]/.test(value),
    };

    const update = () => {
        const value = input.value;
        const touched = value.length > 0;

        checklist.querySelectorAll('[data-rule]').forEach((item) => {
            const rule = item.getAttribute('data-rule');
            const check = rules[rule];
            if (typeof check !== 'function') {
                return;
            }

            const valid = check(value);
            item.classList.toggle('is-valid', touched && valid);
            item.classList.toggle('is-invalid', touched && !valid);

            const icon = item.querySelector('span');
            if (icon) {
                icon.textContent = !touched ? '○' : (valid ? '✓' : '✕');
            }
        });
    };

    input.addEventListener('input', update);
    update();
}

function setupCodeInputs(root) {
    const group = root.querySelector('[data-code-group]');
    if (!group) {
        return;
    }

    const inputs = Array.from(group.querySelectorAll('.code-input'));

    const focusAt = (index) => {
        const target = inputs[Math.max(0, Math.min(inputs.length - 1, index))];
        if (target) {
            target.focus();
            target.select();
        }
    };

    inputs.forEach((input, index) => {
        input.addEventListener('input', () => {
            const digit = onlyDigits(input.value).slice(-1);
            input.value = digit;
            if (digit) {
                focusAt(index + 1);
            }
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && input.value === '') {
                focusAt(index - 1);
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                focusAt(index - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                focusAt(index + 1);
            }
        });

        input.addEventListener('paste', (event) => {
            const text = onlyDigits(event.clipboardData?.getData('text') ?? '');
            if (text === '') {
                return;
            }

            event.preventDefault();
            const digits = text.slice(0, inputs.length).split('');
            digits.forEach((digit, offset) => {
                if (inputs[offset]) {
                    inputs[offset].value = digit;
                }
            });
            focusAt(digits.length);
        });

        input.addEventListener('focus', () => input.select());
    });
}

function setupPasswordToggles(root) {
    root.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const control = button.closest('.login-field__control') ?? button.parentElement;
        const input = control ? control.querySelector('input') : null;

        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-visible', show);
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
            input.focus({ preventScroll: true });
        });
    });
}

function setupSubmitOnce(root) {
    root.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-submit-once]');
            if (!button || button.dataset.submitting === '1') {
                return;
            }

            button.dataset.submitting = '1';
            const label = button.getAttribute('data-label');
            if (label) {
                button.textContent = label + '…';
            }
            button.disabled = true;
        }, { capture: false });
    });
}

function focusFirstInvalid(root) {
    const invalid = root.querySelector('[aria-invalid="true"]');
    if (invalid && typeof invalid.focus === 'function') {
        invalid.focus();
    }
}

function setupErrorSummary(root) {
    const summary = root.querySelector('[data-error-summary]');
    if (!summary) {
        return;
    }

    summary.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const id = link.getAttribute('href')?.slice(1);
            const field = id ? root.querySelector('#' + CSS.escape(id)) : null;
            if (field) {
                event.preventDefault();
                if (typeof field.focus === 'function') {
                    field.focus();
                }
                if (typeof field.scrollIntoView === 'function') {
                    field.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            }
        });
    });
}

function init() {
    const root = document.querySelector('.auth-shell') ?? document;

    applyMasks(root);
    stripMasksOnSubmit(root);
    setupPasswordChecklist(root);
    setupCodeInputs(root);
    setupPasswordToggles(root);
    setupSubmitOnce(root);
    setupErrorSummary(root);
    focusFirstInvalid(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
