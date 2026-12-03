/**
 * Histórico manual de WhatsApp do negócio (TASK-16).
 *
 * Sem JavaScript, o formulário faz POST tradicional e a página recarrega; o
 * "Carregar mais" abre o fragmento da próxima página. Com JavaScript, o envio
 * usa JSON, a seção é atualizada sem sair do detalhe e a timeline pagina no
 * lugar. Não há chat, envio de mensagem nem integração com o WhatsApp.
 */

const DEFAULT_ERROR = 'Não foi possível registrar a interação. Tente novamente.';

const setBusy = (button, busy, label) => {
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    if (busy) {
        button.dataset.idleLabel = button.textContent || '';
        button.disabled = true;
        button.textContent = label || 'Registrando…';
        return;
    }

    button.disabled = false;
    button.textContent = button.dataset.idleLabel || 'Registrar interação';
};

const clearErrors = (form) => {
    form.querySelectorAll('[data-interaction-error]').forEach((error) => {
        error.textContent = '';
        error.hidden = true;
    });

    form.querySelectorAll('[data-interaction-field]').forEach((field) => {
        field.removeAttribute('aria-invalid');
    });

    const feedback = form.querySelector('[data-interaction-feedback]');

    if (feedback instanceof HTMLElement) {
        feedback.textContent = '';
        feedback.hidden = true;
    }
};

const showErrors = (form, fields, message) => {
    let first = null;

    Object.entries(fields || {}).forEach(([name, text]) => {
        const error = form.querySelector(`[data-interaction-error="${name}"]`);
        const field = form.querySelector(`[data-interaction-field="${name}"]`);

        if (error instanceof HTMLElement) {
            error.textContent = String(text ?? '');
            error.hidden = false;
        }

        if (field instanceof HTMLElement) {
            field.setAttribute('aria-invalid', 'true');
            first = first ?? field;
        }
    });

    const feedback = form.querySelector('[data-interaction-feedback]');

    if (feedback instanceof HTMLElement && message !== '') {
        feedback.textContent = message;
        feedback.hidden = false;
    }

    if (first instanceof HTMLElement) {
        first.focus();
    }
};

const showSuccess = (root, message) => {
    const success = root.querySelector('[data-interaction-success]');

    if (success instanceof HTMLElement) {
        success.textContent = message;
        success.hidden = false;
        success.classList.remove('is-error');
    }
};

const refreshSection = async (root, message) => {
    const url = root.getAttribute('data-whatsapp-url') || '';

    if (url === '') {
        window.location.reload();
        return;
    }

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html, application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        window.location.reload();
        return;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const next = doc.querySelector('[data-interaction-root]');

    if (!(next instanceof HTMLElement)) {
        window.location.reload();
        return;
    }

    root.replaceWith(next);

    if (message !== '') {
        showSuccess(next, message);
    }
};

const submitForm = async (event, form) => {
    event.preventDefault();

    const root = form.closest('[data-interaction-root]');

    if (!(root instanceof HTMLElement) || form.dataset.submitting === '1') {
        return;
    }

    if (root.getAttribute('data-whatsapp-blocked') === '1') {
        return;
    }

    clearErrors(form);
    form.dataset.submitting = '1';

    const submit = form.querySelector('[data-interaction-submit]');
    setBusy(submit, true);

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
            showErrors(
                form,
                error !== null && typeof error === 'object' ? error.fields : {},
                error !== null && typeof error === 'object'
                    ? String(error.message || DEFAULT_ERROR)
                    : DEFAULT_ERROR
            );
            return;
        }

        await refreshSection(root, String(payload.message || 'Interação registrada.'));
    } catch (error) {
        showErrors(form, {}, DEFAULT_ERROR);
    } finally {
        form.dataset.submitting = '0';
        setBusy(submit, false);
    }
};

const loadMore = async (event, link) => {
    event.preventDefault();

    const root = link.closest('[data-interaction-root]');
    const list = root instanceof HTMLElement ? root.querySelector('[data-interaction-list]') : null;
    const more = root instanceof HTMLElement ? root.querySelector('[data-interaction-more]') : null;

    if (!(root instanceof HTMLElement) || !(list instanceof HTMLElement) || link.dataset.loading === '1') {
        return;
    }

    if (root.getAttribute('data-whatsapp-blocked') === '1') {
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
        const items = [...doc.querySelectorAll('[data-interaction-item]')];
        const page = doc.querySelector('[data-interaction-page]');

        items.forEach((item) => {
            list.appendChild(document.importNode(item, true));
        });

        if (items.length === 0) {
            if (more instanceof HTMLElement) {
                more.hidden = true;
            }
            return;
        }

        const hasMore = page instanceof HTMLElement
            ? page.getAttribute('data-tem-mais') === '1'
            : items.length >= 30;
        const pagina = Number.parseInt(link.getAttribute('data-pagina') || '1', 10) + 1;
        const url = new URL(link.getAttribute('href') || '', window.location.href);
        url.searchParams.set('pagina', String(pagina));
        link.setAttribute('href', url.toString());
        link.setAttribute('data-pagina', String(pagina));

        if (!hasMore && more instanceof HTMLElement) {
            more.hidden = true;
        }
    } catch (error) {
        if (more instanceof HTMLElement) {
            more.hidden = true;
        }
    } finally {
        link.dataset.loading = '0';
        link.removeAttribute('aria-busy');
    }
};

const closest = (target) => (target instanceof Element ? target : null);

export function initInteractions() {
    document.addEventListener('submit', (event) => {
        const form = closest(event.target)?.closest('[data-interaction-form]');

        if (form instanceof HTMLFormElement) {
            void submitForm(event, form);
        }
    });

    document.addEventListener('click', (event) => {
        const link = closest(event.target)?.closest('[data-interaction-next]');

        if (link instanceof HTMLAnchorElement) {
            void loadMore(event, link);
        }
    });
}
