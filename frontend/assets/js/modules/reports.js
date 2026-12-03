/**
 * Relatórios — aprimoramento progressivo dos filtros (TASK-21).
 *
 * A página funciona sem JavaScript: o formulário é GET e os gráficos são
 * gerados no servidor. Este módulo revela os campos de recorte (mês,
 * trimestre ou semestre) e o intervalo de datas do período personalizado.
 */

const PERIODO_PERSONALIZADO = 'personalizado';

export function initReports() {
    const root = document.querySelector('[data-reports]');

    if (root === null || root.dataset.reportsReady === '1') {
        return;
    }

    root.dataset.reportsReady = '1';

    const form = root.querySelector('[data-report-form]');
    const select = form !== null ? form.querySelector('select[name="periodo"]') : null;
    const custom = root.querySelector('[data-report-custom]');
    const recortes = root.querySelectorAll('[data-report-recorte]');

    if (form === null || select === null || custom === null) {
        return;
    }

    const inputs = custom.querySelectorAll('input');

    const sync = () => {
        const periodo = select.value;
        const personalizado = periodo === PERIODO_PERSONALIZADO;
        custom.hidden = !personalizado;

        inputs.forEach((input) => {
            input.disabled = !personalizado;
        });

        recortes.forEach((recorte) => {
            const ativo = recorte.getAttribute('data-report-recorte') === periodo;
            recorte.hidden = !ativo;
            recorte.querySelectorAll('select').forEach((campo) => {
                campo.disabled = !ativo;
            });
        });
    };

    select.addEventListener('change', sync);
    sync();
}
