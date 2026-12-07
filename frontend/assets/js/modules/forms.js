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

const PASSWORD_RULES = {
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

function setupPasswordChecklist(root) {
    const input = root.querySelector('[data-password-input]');
    const checklist = root.querySelector('[data-password-checklist]');

    if (!input || !checklist) {
        return;
    }

    const update = () => {
        const value = input.value;
        const touched = value.length > 0;

        checklist.querySelectorAll('[data-rule]').forEach((item) => {
            const rule = item.getAttribute('data-rule');
            const check = PASSWORD_RULES[rule];
            if (typeof check !== 'function') {
                return;
            }

            const valid = check(value);
            item.classList.toggle('is-valid', touched && valid);
            item.classList.toggle('is-invalid', touched && !valid);

            const ruleIcon = item.querySelector('[data-rule-icon]');
            if (ruleIcon) {
                item.dataset.state = !touched ? 'empty' : (valid ? 'valid' : 'invalid');
                return;
            }

            const icon = item.querySelector('span');
            if (icon) {
                icon.textContent = !touched ? '○' : (valid ? '✓' : '✕');
            }
        });
    };

    input.addEventListener('input', update);
    update();
}

function setupPasswordStrength(root) {
    const input = root.querySelector('[data-password-input]');
    const strength = root.querySelector('[data-password-strength]');

    if (!input || !strength) {
        return;
    }

    const bars = Array.from(strength.querySelectorAll('[data-strength-bar]'));
    const label = strength.querySelector('[data-strength-label]');
    const hint = strength.querySelector('[data-strength-hint]');
    const error = root.querySelector('[data-password-error]');
    const emptyMessage = input.getAttribute('data-password-empty') || 'Informe a nova senha.';
    let interacted = false;
    let blurred = false;

    const update = () => {
        const value = input.value;
        const forbidden = PASSWORD_RULES.forbidden(value);
        let score = value === '' ? 0 : [
            PASSWORD_RULES.length(value),
            PASSWORD_RULES.upper(value) && PASSWORD_RULES.lower(value),
            PASSWORD_RULES.number(value),
            PASSWORD_RULES.special(value),
        ].filter(Boolean).length;

        if (!forbidden) {
            score = Math.min(score, 1);
        }

        const control = input.closest('.recovery-control');
        const allValid = value !== ''
            && PASSWORD_RULES.length(value)
            && PASSWORD_RULES.upper(value)
            && PASSWORD_RULES.lower(value)
            && PASSWORD_RULES.number(value)
            && PASSWORD_RULES.special(value)
            && PASSWORD_RULES.forbidden(value);
        const showEmptyError = interacted && blurred && value === '';
        const showInvalidError = interacted && blurred && value !== '' && !allValid;
        const showError = showEmptyError || showInvalidError;

        control?.classList.toggle('recovery-control--valid', allValid);
        control?.classList.toggle('recovery-control--error', showError);

        if (interacted) {
            input.setAttribute('aria-invalid', showError ? 'true' : 'false');
        }

        if (error && interacted) {
            if (showEmptyError) {
                error.hidden = false;
                error.textContent = emptyMessage;
            } else if (showInvalidError) {
                error.hidden = false;
                error.textContent = 'A senha informada não atende aos requisitos mínimos necessários';
            } else {
                error.hidden = true;
            }
        }

        bars.forEach((bar, index) => {
            bar.classList.remove('is-on', 'is-warning', 'is-danger');
            if (score > index) {
                bar.classList.add(score <= 1 ? 'is-danger' : (score === 2 ? 'is-warning' : 'is-on'));
            }
        });

        if (label) {
            label.classList.remove('is-weak', 'is-medium', 'is-strong');
        }

        if (value === '') {
            if (label) {
                label.textContent = 'Força da senha';
            }
            if (hint) {
                hint.textContent = 'Use 12+ caracteres com letras, números e símbolos.';
            }
            return;
        }

        if (!forbidden) {
            if (label) {
                label.textContent = 'Fraca';
                label.classList.add('is-weak');
            }
            if (hint) {
                hint.textContent = 'Remova os caracteres proibidos da senha.';
            }
            return;
        }

        if (score <= 1) {
            if (label) {
                label.textContent = 'Fraca';
                label.classList.add('is-weak');
            }
            if (hint) {
                hint.textContent = 'Use pelo menos 12 caracteres com letras, números e símbolos.';
            }
            return;
        }

        if (score === 2) {
            if (label) {
                label.textContent = 'Média';
                label.classList.add('is-medium');
            }
            if (hint) {
                hint.textContent = 'Inclua maiúsculas, números e símbolos.';
            }
            return;
        }

        if (score === 3) {
            if (label) {
                label.textContent = 'Boa';
                label.classList.add('is-strong');
            }
            if (hint) {
                hint.textContent = 'Quase lá! Sua senha atende à maioria dos requisitos.';
            }
            return;
        }

        if (label) {
            label.textContent = 'Forte';
            label.classList.add('is-strong');
        }
        if (hint) {
            hint.textContent = 'Sua senha atende aos requisitos de segurança.';
        }
    };

    input.addEventListener('input', () => {
        interacted = true;
        blurred = false;
        input.closest('.recovery-field--error')?.classList.remove('recovery-field--error');
        update();
    });
    input.addEventListener('focus', () => {
        blurred = false;
        input.closest('.recovery-field--error')?.classList.remove('recovery-field--error');
        update();
    });
    input.addEventListener('blur', () => {
        interacted = true;
        blurred = true;
        update();
    });
    update();
}

function setupPasswordMatch(root) {
    const input = root.querySelector('[data-password-input]');
    const confirm = root.querySelector('[data-password-confirm]');
    const match = root.querySelector('[data-password-match]');
    const serverError = root.querySelector('[data-confirm-server-error]');

    if (!input || !confirm) {
        return;
    }

    const label = match ? match.querySelector('[data-password-match-label]') : null;
    const confirmControl = confirm.closest('.recovery-control');
    const emptyMessage = confirm.getAttribute('data-password-confirm-empty') || 'Confirme a nova senha';
    let interacted = false;
    let blurred = false;

    const update = () => {
        const value = confirm.value;
        const isEmpty = value === '';
        const matches = !isEmpty && value === input.value;
        const showEmptyError = interacted && blurred && isEmpty;
        const showMismatch = !isEmpty && !matches && blurred;
        const showError = showEmptyError || showMismatch;

        confirmControl?.classList.toggle('recovery-control--valid', matches && !showError);
        confirmControl?.classList.toggle('recovery-control--error', showError);

        if (interacted) {
            confirm.setAttribute('aria-invalid', showError ? 'true' : 'false');
        }

        if (interacted && serverError) {
            serverError.hidden = true;
            confirm.setAttribute('aria-describedby', 'senha-match');
        }

        if (!match) {
            return;
        }

        if (interacted) {
            match.hidden = false;
        }

        match.classList.remove('recovery-match--neutral', 'recovery-match--invalid');

        if (showEmptyError) {
            match.classList.add('recovery-match--invalid');
            if (label) {
                label.textContent = emptyMessage;
            }
            return;
        }

        if (isEmpty) {
            match.classList.add('recovery-match--neutral');
            if (label) {
                label.textContent = 'As senhas precisam ser iguais';
            }
            return;
        }

        if (matches) {
            if (label) {
                label.textContent = 'As senhas coincidem';
            }
            return;
        }

        if (showMismatch) {
            match.classList.add('recovery-match--invalid');
            if (label) {
                label.textContent = 'As senhas não coincidem';
            }
            return;
        }

        match.classList.add('recovery-match--neutral');
        if (label) {
            label.textContent = 'As senhas precisam ser iguais';
        }
    };

    input.addEventListener('input', update);
    confirm.addEventListener('focus', () => {
        blurred = false;
        confirm.closest('.recovery-field--error')?.classList.remove('recovery-field--error');
        update();
    });
    confirm.addEventListener('input', () => {
        interacted = true;
        blurred = false;
        confirm.closest('.recovery-field--error')?.classList.remove('recovery-field--error');
        update();
    });
    confirm.addEventListener('blur', () => {
        interacted = true;
        blurred = true;
        update();
    });
    update();
}

function isValidCnpj(value) {
    const cnpj = onlyDigits(value);

    if (cnpj.length !== 14 || /^(\d)\1{13}$/.test(cnpj)) {
        return false;
    }

    const weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    const weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    let sum = 0;

    for (let i = 0; i < 12; i++) {
        sum += Number(cnpj[i]) * weights1[i];
    }

    let rest = sum % 11;
    const digit1 = rest < 2 ? 0 : 11 - rest;

    if (Number(cnpj[12]) !== digit1) {
        return false;
    }

    sum = 0;

    for (let i = 0; i < 13; i++) {
        sum += Number(cnpj[i]) * weights2[i];
    }

    rest = sum % 11;
    const digit2 = rest < 2 ? 0 : 11 - rest;

    return Number(cnpj[13]) === digit2;
}

function setupSignupFieldValidation(root) {
    const inputs = Array.from(root.querySelectorAll('[data-signup-validate]'));

    if (inputs.length === 0) {
        return;
    }

    const passwordInput = root.querySelector('[data-signup-validate="password"]');
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    const validate = (type, value) => {
        switch (type) {
            case 'name':
                return { valid: value.trim() !== '', message: 'Informe o nome.' };
            case 'surname':
                return { valid: value.trim() !== '', message: 'Informe o sobrenome.' };
            case 'email':
                return { valid: emailPattern.test(value.trim()), message: 'Informe um e-mail válido.' };
            case 'phone':
                return { valid: /^\d{10,11}$/.test(onlyDigits(value)), message: 'Informe um WhatsApp válido com DDD.' };
            case 'cnpj':
                return { valid: isValidCnpj(value), message: 'CNPJ inválido.' };
            case 'companyName': {
                const size = value.trim().length;
                return {
                    valid: size >= 2 && size <= 160,
                    message: 'Informe o nome da empresa.',
                };
            }
            case 'password': {
                const valid = value !== ''
                    && PASSWORD_RULES.length(value)
                    && PASSWORD_RULES.upper(value)
                    && PASSWORD_RULES.lower(value)
                    && PASSWORD_RULES.number(value)
                    && PASSWORD_RULES.special(value)
                    && PASSWORD_RULES.forbidden(value);

                return {
                    valid,
                    message: value === ''
                        ? 'Informe a senha.'
                        : 'A senha informada não atende aos requisitos mínimos necessários',
                };
            }
            case 'confirm': {
                const valid = value !== '' && passwordInput !== null && value === passwordInput.value;

                return {
                    valid,
                    message: value === '' ? 'Confirme a sua senha.' : 'As senhas não coincidem.',
                };
            }
            default:
                return { valid: true, message: '' };
        }
    };

    inputs.forEach((input) => {
        const field = input.closest('.signup-field');
        const error = field ? field.querySelector('[data-signup-error]') : null;
        const type = input.getAttribute('data-signup-validate') || '';
        const hadServerError = error !== null && !error.hidden;
        let dirty = false;
        let focused = false;
        let blurred = false;

        const update = () => {
            if (hadServerError && !dirty) {
                if (focused) {
                    field?.classList.remove('signup-field--error');
                } else if (blurred) {
                    field?.classList.add('signup-field--error');
                }
                return;
            }

            const { valid, message } = validate(type, input.value);
            const showGreen = valid && (dirty || blurred);

            field?.classList.toggle('signup-field--valid', showGreen);

            if (!blurred) {
                field?.classList.remove('signup-field--error');
                if (error) {
                    error.hidden = true;
                }
                return;
            }

            field?.classList.toggle('signup-field--error', !valid);

            if (error) {
                error.hidden = valid;
                error.textContent = message;
            }

            input.setAttribute('aria-invalid', valid ? 'false' : 'true');
        };

        input.addEventListener('focus', () => {
            focused = true;
            blurred = false;
            field?.classList.remove('signup-field--error');
            update();
        });

        input.addEventListener('input', () => {
            dirty = true;
            focused = true;
            blurred = false;
            field?.classList.remove('signup-field--error');
            if (error) {
                error.hidden = true;
            }
            update();
        });

        input.addEventListener('blur', () => {
            focused = false;
            blurred = true;
            update();
        });

        if (type === 'confirm' && passwordInput !== null) {
            passwordInput.addEventListener('input', update);
        }

        update();
    });
}

function setupSignupSelectValidation(root) {
    const selects = Array.from(root.querySelectorAll('[data-signup-select]'));

    if (selects.length === 0) {
        return;
    }

    const ufField = root.querySelector('[data-signup-uf]');
    const ufHidden = root.querySelector('[data-uf-hidden]');
    const ufError = ufField ? ufField.querySelector('[data-signup-error]') : null;
    const ufHadServerError = ufError !== null && !ufError.hidden;

    const validate = (type, value) => {
        const filled = value.trim() !== '';

        switch (type) {
            case 'segment':
                return { valid: filled, message: 'Selecione o segmento.' };
            case 'ramo':
                return { valid: filled, message: 'Selecione o ramo de atividade.' };
            case 'city':
                return { valid: filled, message: 'Informe a cidade.' };
            default:
                return { valid: true, message: '' };
        }
    };

    const updateUf = (interacted) => {
        if (!ufField) {
            return;
        }

        const value = (ufHidden?.value || '').trim();
        const valid = /^[A-Z]{2}$/.test(value);

        if (ufHadServerError && !interacted) {
            return;
        }

        ufField.classList.toggle('signup-field--valid', valid);

        if (valid) {
            ufField.classList.remove('signup-field--error');
            if (ufError) {
                ufError.hidden = true;
            }
            return;
        }

        const cityValue = (root.querySelector('[name="cidade"]')?.value || '').trim();

        if (interacted && cityValue !== '') {
            ufField.classList.add('signup-field--error');
            if (ufError) {
                ufError.hidden = false;
                ufError.textContent = 'Selecione a UF.';
            }
            return;
        }

        ufField.classList.remove('signup-field--error');
        if (ufError) {
            ufError.hidden = true;
        }
    };

    selects.forEach((dropdown) => {
        const type = dropdown.getAttribute('data-signup-select') || '';
        const field = dropdown.closest('.signup-field');
        const hidden = dropdown.querySelector('[data-dropdown-hidden]');
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');
        const error = field ? field.querySelector('[data-signup-error]') : null;
        const hadServerError = error !== null && !error.hidden;
        let engaged = false;
        let opened = false;

        const update = () => {
            if (hadServerError && !engaged) {
                if (opened) {
                    field?.classList.remove('signup-field--error');
                }
                return;
            }

            const value = hidden?.value || '';
            const { valid, message } = validate(type, value);

            if (!engaged) {
                field?.classList.remove('signup-field--valid');
                field?.classList.remove('signup-field--error');
                return;
            }

            field?.classList.toggle('signup-field--valid', valid);

            if (opened) {
                field?.classList.remove('signup-field--error');
                if (error) {
                    error.hidden = true;
                }
                toggle?.setAttribute('aria-invalid', 'false');
                return;
            }

            field?.classList.toggle('signup-field--error', !valid);

            if (error) {
                error.hidden = valid;
                error.textContent = message;
            }

            toggle?.setAttribute('aria-invalid', valid ? 'false' : 'true');
        };

        dropdown.addEventListener('signup:dropdown-open', () => {
            engaged = true;
            opened = true;
            field?.classList.remove('signup-field--error');
            if (error) {
                error.hidden = true;
            }
            update();
        });

        dropdown.addEventListener('signup:dropdown-close', () => {
            engaged = true;
            opened = false;
            update();
            if (type === 'city') {
                updateUf(true);
            }
        });

        update();
    });

    updateUf(false);
}

function setupSignupTermsLinks(root) {
    root.querySelectorAll('[data-signup-terms-link]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
        });
    });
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

function setupPorteHint(root) {
    const hint = root.querySelector('[data-porte-hint]');

    if (!hint) {
        return;
    }

    const inputs = Array.from(root.querySelectorAll('input[name="porte"]'));

    const update = () => {
        const selected = inputs.find((input) => input.checked);
        const text = selected?.getAttribute('data-hint') || '';

        if (text !== '') {
            hint.textContent = text;
        }
    };

    inputs.forEach((input) => input.addEventListener('change', update));
    update();
}

function setupResendCountdown(root) {
    const button = root.querySelector('[data-resend-button]');

    if (!button) {
        return;
    }

    let remaining = Math.max(0, Number.parseInt(button.getAttribute('data-resend-countdown') || '0', 10));

    const render = () => {
        if (remaining <= 0) {
            button.disabled = false;
            button.textContent = 'Reenviar código';
            return;
        }

        const minutes = String(Math.floor(remaining / 60)).padStart(2, '0');
        const seconds = String(remaining % 60).padStart(2, '0');
        button.disabled = true;
        button.textContent = `Reenviar código em ${minutes}:${seconds}`;
    };

    render();

    if (remaining > 0) {
        const timer = window.setInterval(() => {
            remaining -= 1;
            render();

            if (remaining <= 0) {
                window.clearInterval(timer);
            }
        }, 1000);
    }
}

function normalizeSearch(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

function setupDropdowns(root) {
    const dropdowns = Array.from(root.querySelectorAll('[data-dropdown]'));

    if (dropdowns.length === 0) {
        return;
    }

    const cityCache = new WeakMap();

    const closeDropdown = (dropdown) => {
        const wasOpen = dropdown.classList.contains('is-open');
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
        const panel = dropdown.querySelector('[data-dropdown-panel]');
        if (panel) {
            panel.hidden = true;
        }
        if (wasOpen) {
            dropdown.dispatchEvent(new CustomEvent('signup:dropdown-close', { bubbles: true }));
        }
    };

    const closeAll = (except = null) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown !== except) {
                closeDropdown(dropdown);
            }
        });
    };

    const setUf = (dropdown, uf) => {
        const form = dropdown.closest('form');
        const hidden = form?.querySelector('[data-uf-hidden]');
        const display = form?.querySelector('[data-uf-display]');

        if (hidden) {
            hidden.value = uf;
        }
        if (display) {
            display.value = uf;
        }
    };

    const selectOption = (dropdown, option) => {
        const hidden = dropdown.querySelector('[data-dropdown-hidden]');
        const visible = dropdown.querySelector('.signup-dropdown__value');
        const value = option.getAttribute('data-value') || '';
        const label = option.getAttribute('data-label') || option.textContent.trim();

        if (hidden) {
            hidden.value = value;
        }
        if (visible) {
            visible.value = label;
        }

        dropdown.querySelectorAll('[data-dropdown-option]').forEach((item) => {
            const selected = item === option;
            item.classList.toggle('is-selected', selected);
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
        });

        if (dropdown.hasAttribute('data-dropdown-city')) {
            setUf(dropdown, option.getAttribute('data-uf') || '');
        }

        closeDropdown(dropdown);
    };

    const bindOption = (dropdown, option) => {
        option.addEventListener('click', () => selectOption(dropdown, option));
    };

    const renderCityOptions = (dropdown, query = '') => {
        const list = dropdown.querySelector('[data-dropdown-list]');
        const cities = cityCache.get(dropdown);

        if (!list || !cities) {
            return;
        }

        const normalized = normalizeSearch(query);
        const matches = normalized === ''
            ? cities
            : cities.filter((city) => normalizeSearch(city.n + ' ' + city.u).includes(normalized));

        list.replaceChildren();

        if (matches.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'signup-dropdown__empty';
            empty.textContent = 'Nenhuma cidade encontrada.';
            list.appendChild(empty);
            return;
        }

        matches.slice(0, 200).forEach((city) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'signup-dropdown__option';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.setAttribute('data-dropdown-option', '');
            option.setAttribute('data-value', city.n);
            option.setAttribute('data-label', city.n);
            option.setAttribute('data-uf', city.u);
            option.textContent = city.n + ' — ' + city.u;
            bindOption(dropdown, option);
            list.appendChild(option);
        });
    };

    const loadCityOptions = async (dropdown) => {
        if (cityCache.has(dropdown) || dropdown.dataset.loading === '1') {
            return;
        }

        dropdown.dataset.loading = '1';
        const list = dropdown.querySelector('[data-dropdown-list]');
        const source = dropdown.getAttribute('data-source-url');

        if (list) {
            list.innerHTML = '<p class="signup-dropdown__empty">Carregando cidades...</p>';
        }

        try {
            const response = await fetch(source, { credentials: 'same-origin' });
            const data = await response.json();
            const cities = Array.isArray(data.municipios) ? data.municipios : [];
            cityCache.set(dropdown, cities);

            const hidden = dropdown.querySelector('[data-dropdown-hidden]');
            if (hidden && hidden.value !== '') {
                const match = cities.find((city) => city.n === hidden.value);
                if (match) {
                    setUf(dropdown, match.u);
                }
            }

            renderCityOptions(dropdown, dropdown.querySelector('[data-dropdown-search]')?.value || '');
        } catch (error) {
            if (list) {
                list.innerHTML = '<p class="signup-dropdown__empty">Não foi possível carregar as cidades.</p>';
            }
        } finally {
            dropdown.dataset.loading = '0';
        }
    };

    const openDropdown = (dropdown) => {
        closeAll(dropdown);
        dropdown.classList.add('is-open');
        dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'true');
        const panel = dropdown.querySelector('[data-dropdown-panel]');
        if (panel) {
            panel.hidden = false;
        }

        dropdown.dispatchEvent(new CustomEvent('signup:dropdown-open', { bubbles: true }));

        if (dropdown.hasAttribute('data-dropdown-city')) {
            const search = dropdown.querySelector('[data-dropdown-search]');
            if (search) {
                search.value = '';
                search.focus();
            }
            loadCityOptions(dropdown);
            renderCityOptions(dropdown, '');
        }
    };

    const toggleDropdown = (dropdown) => {
        if (dropdown.classList.contains('is-open')) {
            closeDropdown(dropdown);
            return;
        }

        openDropdown(dropdown);
    };

    dropdowns.forEach((dropdown) => {
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');

        if (!toggle) {
            return;
        }

        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            toggleDropdown(dropdown);
        });

        toggle.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleDropdown(dropdown);
            } else if (event.key === 'Escape') {
                closeDropdown(dropdown);
            }
        });

        dropdown.querySelector('[data-dropdown-panel]')?.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        dropdown.querySelectorAll('[data-dropdown-option]').forEach((option) => {
            bindOption(dropdown, option);
        });

        if (dropdown.hasAttribute('data-dropdown-city')) {
            const search = dropdown.querySelector('[data-dropdown-search]');
            search?.addEventListener('input', () => renderCityOptions(dropdown, search.value));
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}

function setupSubmitOnce(root) {
    root.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const buttons = Array.from(form.querySelectorAll('[data-submit-once]'));

            if (form.id) {
                buttons.push(...document.querySelectorAll(`[data-submit-once][form="${CSS.escape(form.id)}"]`));
            }

            buttons.forEach((button) => {
                if (button.dataset.submitting === '1') {
                    return;
                }

                button.dataset.submitting = '1';
                const label = button.getAttribute('data-label');
                if (label) {
                    button.textContent = label + '…';
                }
                button.disabled = true;
            });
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
    setupPasswordStrength(root);
    setupPasswordMatch(root);
    setupSignupFieldValidation(root);
    setupSignupSelectValidation(root);
    setupSignupTermsLinks(root);
    setupCodeInputs(root);
    setupPasswordToggles(root);
    setupPorteHint(root);
    setupResendCountdown(root);
    setupDropdowns(root);
    setupSubmitOnce(root);
    setupErrorSummary(root);
    focusFirstInvalid(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
