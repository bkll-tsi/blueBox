import { initSidebar } from './modules/sidebar.js';
import { initFunnel } from './modules/funnel.js';
import { initDealTabs } from './modules/deal-tabs.js';
import { initDealTasks } from './modules/deal-tasks.js';
import { initUpload } from './modules/upload.js';
import { initProposalForm } from './modules/proposal.js';
import { initProposalApproval } from './modules/proposal-approval.js';
import { initInteractions } from './modules/interactions.js';
import { initDealPersons } from './modules/deal-persons.js';
import { initDealHistory } from './modules/deal-history.js';
import { initDealOutcome } from './modules/deal-outcome.js';
import { initDealStage } from './modules/deal-stage.js';
import { initReports } from './modules/reports.js';
import { initCityUf } from './modules/city-uf.js';
import { initNotifications } from './modules/notifications.js';

/**
 * Bootstrap do app shell autenticado.
 */
initSidebar();
initFunnel();
initDealTabs();
initDealTasks();
initUpload();
initProposalForm();
initProposalApproval();
initInteractions();
initDealPersons();
initDealHistory();
initDealOutcome();
initDealStage();
initReports();
initCityUf();
initNotifications();

// Fecha o menu do usuário ao clicar fora dele.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details.app-user[open]').forEach((details) => {
        if (!details.contains(event.target)) {
            details.removeAttribute('open');
        }
    });
});
