import { initSidebar } from './modules/sidebar.js';
import { initFunnel } from './modules/funnel.js';

/**
 * Bootstrap do app shell autenticado.
 */
initSidebar();
initFunnel();

// Fecha o menu do usuário ao clicar fora dele.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details.app-user[open]').forEach((details) => {
        if (!details.contains(event.target)) {
            details.removeAttribute('open');
        }
    });
});
