/**
 * Notificações internas.
 *
 * Ao abrir o menu, marca as notificações como lidas em segundo plano. O botão
 * "Marcar todas como lidas" continua funcionando como fallback sem JavaScript.
 */

const markAsRead = async (root) => {
    const url = root.getAttribute('data-mark-url') || '';
    const token = root.getAttribute('data-csrf') || '';
    const unread = Number.parseInt(root.getAttribute('data-unread') || '0', 10);
    const button = root.querySelector('[data-notifications-mark]');

    if (url === '' || unread <= 0 || root.dataset.marking === '1') {
        return;
    }

    root.dataset.marking = '1';

    if (button instanceof HTMLButtonElement) {
        button.disabled = true;
    }

    const body = new FormData();
    body.set('_csrf', token);

    try {
        const response = await fetch(url, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': token,
            },
        });

        const payload = await response.json().catch(() => null);

        if (!response.ok || payload?.ok !== true) {
            throw new Error('mark_failed');
        }

        root.setAttribute('data-unread', '0');
        root.querySelector('[data-notifications-badge]')?.setAttribute('hidden', '');
        root.querySelector('[data-notifications-count]')?.remove();
        root.querySelectorAll('[data-notification-item]').forEach((item) => {
            item.classList.remove('is-unread');
        });
        root.querySelector('.app-notifications__mark')?.remove();
    } catch (error) {
        if (button instanceof HTMLButtonElement) {
            button.disabled = false;
        }
    } finally {
        root.dataset.marking = '0';
    }
};

export function initNotifications() {
    document.querySelectorAll('[data-notifications]').forEach((root) => {
        root.addEventListener('toggle', () => {
            if (root instanceof HTMLDetailsElement && root.open) {
                void markAsRead(root);
            }
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        document.querySelectorAll('[data-notifications][open]').forEach((root) => {
            if (target !== null && root.contains(target)) {
                return;
            }

            root.removeAttribute('open');
        });
    });
}
