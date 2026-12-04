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
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
        const panel = dropdown.querySelector('[data-dropdown-panel]');
        if (panel) {
            panel.hidden = true;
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
