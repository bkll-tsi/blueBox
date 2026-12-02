import { initSidebar } from './modules/sidebar.js';
import { initFunnel } from './modules/funnel.js';
import { initDealTabs } from './modules/deal-tabs.js';
import { initDealTasks } from './modules/deal-tasks.js';
import { initUpload } from './modules/upload.js';

/**
 * Bootstrap do app shell autenticado.
 */
initSidebar();
initFunnel();
initDealTabs();
initDealTasks();
initUpload();

// Fecha o menu do usuário ao clicar fora dele.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details.app-user[open]').forEach((details) => {
        if (!details.contains(event.target)) {
            details.removeAttribute('open');
        }
    });
});
