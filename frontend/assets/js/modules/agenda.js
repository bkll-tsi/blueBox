/**
 * Agenda — aprimoramento progressivo (TASK-22).
 *
 * A página funciona sem JavaScript: a navegação de mês é feita por links GET e
 * o detalhe do dia é renderizado pelo servidor. Este módulo troca o mês, o
 * filtro de responsável e o detalhe do dia via `fetch` em `/agenda/dados`,
 * sem recarregar a página.
 *
 * Segurança: todos os textos vindos da API são inseridos com `textContent` ou
 * `document.createElement`; nunca há `innerHTML` com dados de usuário.
 */

const MESES = [
    'janeiro',
    'fevereiro',
    'março',
    'abril',
    'maio',
    'junho',
    'julho',
    'agosto',
    'setembro',
    'outubro',
    'novembro',
    'dezembro',
];

const TIPOS = {
    tarefa: 'Tarefa',
    previsao: 'Previsão de fechamento',
    execucao: 'Execução',
};

const STATUS_EXECUCAO = {
    planejado: 'Planejado',
    em_execucao: 'Em execução',
    pausado: 'Pausado',
    concluido: 'Concluído',
    cancelado: 'Cancelado',
};

function criar(tag, className = '', texto = '') {
    const elemento = document.createElement(tag);

    if (className !== '') {
        elemento.className = className;
    }

    if (texto !== '') {
        elemento.textContent = texto;
    }

    return elemento;
}

function capitalizar(texto) {
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

function pad2(valor) {
    return String(valor).padStart(2, '0');
}

function dataISO(data) {
    return `${data.getUTCFullYear()}-${pad2(data.getUTCMonth() + 1)}-${pad2(data.getUTCDate())}`;
}

function parseISO(valor) {
    const [ano, mes, dia] = valor.split('-').map(Number);

    return new Date(Date.UTC(ano, mes - 1, dia));
}

function somarDias(valor, dias) {
    const data = parseISO(valor);
    data.setUTCDate(data.getUTCDate() + dias);

    return dataISO(data);
}

function somarMeses(mes, delta) {
    const [ano, numero] = mes.split('-').map(Number);
    const data = new Date(Date.UTC(ano, numero - 1 + delta, 1));

    return `${data.getUTCFullYear()}-${pad2(data.getUTCMonth() + 1)}`;
}

function rotuloMes(mes) {
    const [ano, numero] = mes.split('-').map(Number);

    return `${capitalizar(MESES[numero - 1])} de ${ano}`;
}

function rotuloDia(valor) {
    const data = parseISO(valor);

    return `${data.getUTCDate()} de ${MESES[data.getUTCMonth()]} de ${data.getUTCFullYear()}`;
}

function rotuloSemana(inicio, fim) {
    const primeiro = parseISO(inicio);
    const ultimo = parseISO(fim);

    return `Semana de ${pad2(primeiro.getUTCDate())}/${pad2(primeiro.getUTCMonth() + 1)} a ${pad2(ultimo.getUTCDate())}/${pad2(ultimo.getUTCMonth() + 1)}`;
}

function rotuloStatus(evento) {
    if (evento.tipo === 'tarefa') {
        return evento.status === 'pendente' ? 'Pendente' : capitalizar(String(evento.status || ''));
    }

    if (evento.tipo === 'previsao') {
        return 'Aberto';
    }

    return STATUS_EXECUCAO[evento.status] || capitalizar(String(evento.status || ''));
}

function rotuloTipo(evento) {
    return TIPOS[evento.tipo] || 'Compromisso';
}

export function initAgenda() {
    const root = document.querySelector('[data-agenda]');

    if (root === null || root.dataset.agendaReady === '1') {
        return;
    }

    root.dataset.agendaReady = '1';

    const grid = root.querySelector('[data-agenda-grid]');
    const loading = root.querySelector('[data-agenda-loading]');
    const erro = root.querySelector('[data-agenda-error]');
    const erroMensagem = root.querySelector('[data-agenda-error-message]');
    const retry = root.querySelector('[data-agenda-retry]');
    const vazio = root.querySelector('[data-agenda-empty]');
    const truncado = root.querySelector('[data-agenda-truncado]');
    const subtitulo = root.querySelector('[data-agenda-subtitle]');
    const feedback = root.querySelector('[data-agenda-feedback]');
    const painel = root.querySelector('[data-agenda-panel]');
    const painelData = root.querySelector('[data-agenda-panel-date]');
    const painelContagem = root.querySelector('[data-agenda-panel-count]');
    const painelEventos = root.querySelector('[data-agenda-panel-events]');
    const painelFechar = root.querySelector('[data-agenda-panel-close]');
    const formFiltro = root.querySelector('[data-agenda-filter]');
    const selectResponsavel = formFiltro !== null
        ? formFiltro.querySelector('select[name="responsavel"]')
        : null;
    const base = root.dataset.base || '/agenda';
    const api = root.dataset.api || '/agenda/dados';
    const baseApp = base.replace(/\/agenda\/?$/, '');

    if (grid === null) {
        return;
    }

    const state = {
        mes: root.dataset.mes || '',
        hoje: root.dataset.hoje || '',
        responsavel: root.dataset.responsavel || '',
        dia: root.dataset.dia || '',
        eventos: [],
        truncado: false,
        carregado: false,
        painelAberto: painel !== null && !painel.hidden,
    };

    let controller = null;

    const urlApp = (caminho) => {
        if (/^https?:\/\//i.test(caminho)) {
            return caminho;
        }

        return baseApp + (caminho.startsWith('/') ? caminho : `/${caminho}`);
    };

    const urlComParams = (params) => {
        const query = new URLSearchParams();

        Object.entries(params).forEach(([chave, valor]) => {
            if (valor !== null && valor !== undefined && valor !== '') {
                query.set(chave, String(valor));
            }
        });

        const texto = query.toString();

        return texto === '' ? base : `${base}?${texto}`;
    };

    const urlDoDia = (dia) => urlComParams({
        mes: dia.slice(0, 7),
        dia,
        responsavel: state.responsavel,
    });

    const urlDoMes = (mes) => urlComParams({
        mes,
        responsavel: state.responsavel,
    });

    const mesPermitido = (mes) => {
        const ano = Number(mes.slice(0, 4));
        const maxAno = Number(state.hoje.slice(0, 4)) + 1;

        return ano >= 2000 && ano <= maxAno;
    };

    const atualizarUrl = (incluirDia) => {
        const url = urlComParams({
            mes: state.mes,
            responsavel: state.responsavel,
            dia: incluirDia ? state.dia : '',
        });

        if (window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', url);
        }
    };

    const anunciar = (texto) => {
        if (feedback !== null) {
            feedback.textContent = texto;
        }
    };

    const definirCarregando = (ativo, silencioso = false) => {
        grid.setAttribute('aria-busy', ativo ? 'true' : 'false');
        root.classList.toggle('is-loading', ativo);

        if (loading !== null) {
            loading.hidden = !ativo || silencioso;
        }
    };

    const mostrarErro = (mensagem) => {
        if (erroMensagem !== null) {
            erroMensagem.textContent = mensagem;
        }

        if (erro !== null) {
            erro.hidden = false;
        }
    };

    const esconderErro = () => {
        if (erro !== null) {
            erro.hidden = true;
        }
    };

    const mapaPorDia = () => {
        const mapa = new Map();

        state.eventos.forEach((evento) => {
            if (!mapa.has(evento.data)) {
                mapa.set(evento.data, []);
            }

            mapa.get(evento.data).push(evento);
        });

        return mapa;
    };

    const diaPadrao = () => {
        const mesAtual = state.hoje.slice(0, 7);

        if (state.mes === mesAtual) {
            return state.hoje;
        }

        const primeiroEvento = state.eventos.find((evento) => evento.data.startsWith(state.mes));

        return primeiroEvento !== undefined ? primeiroEvento.data : `${state.mes}-01`;
    };

    const rotuloCelula = (dia, total, foraMes) => {
        const data = parseISO(dia);
        const prefixo = dia === state.hoje ? 'Hoje, ' : '';

        return `${prefixo}${data.getUTCDate()} de ${MESES[data.getUTCMonth()]}${foraMes ? ' (fora do mês)' : ''}, ${total} ${total === 1 ? 'compromisso' : 'compromissos'}`;
    };

    const marcarSelecionado = () => {
        grid.querySelectorAll('[role="gridcell"]').forEach((celula) => {
            celula.setAttribute(
                'aria-selected',
                celula.dataset.date === state.dia ? 'true' : 'false'
            );
        });
    };

    const renderizarCelula = (dia, foraMes, eventosDoDia) => {
        const celula = criar('div', 'agenda-day');
        celula.setAttribute('role', 'gridcell');
        celula.setAttribute('aria-selected', dia === state.dia ? 'true' : 'false');
        celula.dataset.date = dia;

        if (foraMes) {
            celula.classList.add('agenda-day--fora');

            const conteudo = criar('div', 'agenda-day__link agenda-day__link--fora');
            conteudo.append(criar('span', 'agenda-day__number', String(parseISO(dia).getUTCDate())));
            celula.append(conteudo);

            return celula;
        }

        if (dia === state.hoje) {
            celula.classList.add('agenda-day--hoje');
        }

        const link = criar('a', 'agenda-day__link');
        link.href = urlDoDia(dia);
        link.dataset.agendaDay = dia;
        link.dataset.date = dia;
        link.setAttribute('aria-label', rotuloCelula(dia, eventosDoDia.length, false));

        if (dia === state.hoje) {
            link.setAttribute('aria-current', 'date');
        }

        link.append(criar('span', 'agenda-day__number', String(parseISO(dia).getUTCDate())));

        if (eventosDoDia.length > 0) {
            const lista = criar('ul', 'agenda-day__events');

            eventosDoDia.slice(0, 3).forEach((evento) => {
                const item = criar('li', 'agenda-day__event');
                item.classList.toggle('is-late', Boolean(evento.atrasado));

                const ponto = criar('span', `agenda-dot agenda-dot--${evento.tipo}`);
                ponto.setAttribute('aria-hidden', 'true');
                item.append(ponto);
                item.append(criar('span', 'sr-only', `${rotuloTipo(evento)}: `));

                if (evento.atrasado) {
                    item.append(criar('span', 'sr-only', 'Atrasado. '));
                }

                if (evento.hora) {
                    item.append(criar('span', 'agenda-day__hour', String(evento.hora)));
                }

                item.append(criar('span', 'agenda-day__event-title', String(evento.titulo)));
                lista.append(item);
            });

            link.append(lista);

            if (eventosDoDia.length > 3) {
                link.append(criar('span', 'agenda-day__more', `+${eventosDoDia.length - 3}`));
            }
        }

        celula.append(link);

        return celula;
    };

    const renderizarGrade = () => {
        const mapa = mapaPorDia();
        const [ano, numero] = state.mes.split('-').map(Number);
        const primeiro = new Date(Date.UTC(ano, numero - 1, 1));
        const ultimo = new Date(Date.UTC(ano, numero, 0));
        const deslocamentoInicio = (primeiro.getUTCDay() + 6) % 7;
        const deslocamentoFim = 6 - ((ultimo.getUTCDay() + 6) % 7);
        const inicioGrade = new Date(primeiro);
        const fimGrade = new Date(ultimo);
        inicioGrade.setUTCDate(inicioGrade.getUTCDate() - deslocamentoInicio);
        fimGrade.setUTCDate(fimGrade.getUTCDate() + deslocamentoFim);

        const fragmento = document.createDocumentFragment();
        const cursor = new Date(inicioGrade);

        while (cursor <= fimGrade) {
            const semana = criar('div', 'agenda-week');
            semana.setAttribute('role', 'row');
            const inicioSemana = dataISO(cursor);
            const dias = [];

            for (let indice = 0; indice < 7; indice += 1) {
                const dia = dataISO(cursor);
                const foraMes = dia.slice(0, 7) !== state.mes;
                const eventosDoDia = foraMes ? [] : (mapa.get(dia) || []);

                dias.push({ dia, foraMes, eventosDoDia });
                cursor.setUTCDate(cursor.getUTCDate() + 1);
            }

            const rotulo = criar('span', 'agenda-week__label', rotuloSemana(inicioSemana, dias[6].dia));
            rotulo.setAttribute('role', 'presentation');
            rotulo.setAttribute('aria-hidden', 'true');
            semana.append(rotulo);

            dias.forEach(({ dia, foraMes, eventosDoDia }) => {
                semana.append(renderizarCelula(dia, foraMes, eventosDoDia));
            });

            fragmento.append(semana);
        }

        grid.replaceChildren(fragmento);
    };

    const renderizarPainel = (dia, abrir = true) => {
        if (painel === null) {
            return;
        }

        if (!abrir) {
            painel.hidden = true;
            state.painelAberto = false;

            if (painelFechar !== null) {
                painelFechar.hidden = true;
            }

            return;
        }

        const eventosDoDia = state.eventos.filter((evento) => evento.data === dia);
        state.painelAberto = true;
        painel.hidden = false;

        if (painelFechar !== null) {
            painelFechar.hidden = false;
        }

        if (painelData !== null) {
            painelData.textContent = rotuloDia(dia);
        }

        if (painelContagem !== null) {
            painelContagem.textContent = `${eventosDoDia.length} ${eventosDoDia.length === 1 ? 'compromisso' : 'compromissos'}`;
        }

        if (painelEventos === null) {
            return;
        }

        painelEventos.replaceChildren();

        if (eventosDoDia.length === 0) {
            painelEventos.append(criar('p', 'agenda-panel__empty', 'Nenhum compromisso neste dia.'));

            return;
        }

        eventosDoDia.forEach((evento) => {
            const artigo = criar('article', 'agenda-detail');
            const cabecalho = criar('div', 'agenda-detail__head');
            const tipo = criar('span', `agenda-detail__type agenda-detail__type--${evento.tipo}`);
            const ponto = criar('span', `agenda-dot agenda-dot--${evento.tipo}`);
            ponto.setAttribute('aria-hidden', 'true');
            tipo.append(ponto, document.createTextNode(rotuloTipo(evento)));
            cabecalho.append(tipo);
            cabecalho.append(criar('span', 'agenda-detail__time', evento.hora || 'Dia inteiro'));

            if (evento.atrasado) {
                cabecalho.append(criar('span', 'badge agenda-badge--late', 'Atrasado'));
            }

            artigo.append(cabecalho);
            artigo.append(criar('h3', 'agenda-detail__title', String(evento.titulo)));

            const fatos = criar('dl', 'agenda-detail__facts');
            const adicionarFato = (rotulo, valor) => {
                const linha = criar('div');
                linha.append(criar('dt', '', rotulo));
                linha.append(criar('dd', '', valor !== '' ? valor : '—'));
                fatos.append(linha);
            };

            adicionarFato('Cliente', String(evento.cliente || ''));
            adicionarFato('Responsável', String(evento.responsavel || ''));
            adicionarFato('Status', rotuloStatus(evento));
            artigo.append(fatos);

            const link = criar(
                'a',
                'agenda-detail__link',
                `${evento.tipo === 'execucao' ? 'Abrir execução' : 'Abrir negócio'} →`
            );
            link.href = urlApp(String(evento.url || '/'));
            artigo.append(link);

            painelEventos.append(artigo);
        });
    };

    const atualizarNavegacao = () => {
        const anterior = root.querySelector('[data-agenda-nav="anterior"]');
        const proximo = root.querySelector('[data-agenda-nav="proximo"]');
        const hoje = root.querySelector('[data-agenda-nav="hoje"]');
        const mesAnterior = somarMeses(state.mes, -1);
        const mesProximo = somarMeses(state.mes, 1);
        const mesAtual = state.hoje.slice(0, 7);

        if (anterior !== null) {
            const disponivel = mesPermitido(mesAnterior);
            anterior.hidden = !disponivel;
            anterior.dataset.mes = disponivel ? mesAnterior : '';
            anterior.href = disponivel ? urlDoMes(mesAnterior) : '#';
            anterior.setAttribute('aria-disabled', disponivel ? 'false' : 'true');
        }

        if (proximo !== null) {
            const disponivel = mesPermitido(mesProximo);
            proximo.hidden = !disponivel;
            proximo.dataset.mes = disponivel ? mesProximo : '';
            proximo.href = disponivel ? urlDoMes(mesProximo) : '#';
            proximo.setAttribute('aria-disabled', disponivel ? 'false' : 'true');
        }

        if (hoje !== null) {
            hoje.href = urlDoMes(mesAtual);
            hoje.dataset.mes = mesAtual;

            if (state.mes === mesAtual) {
                hoje.setAttribute('aria-current', 'date');
            } else {
                hoje.removeAttribute('aria-current');
            }
        }
    };

    const aplicarDados = (dados, opcoes = {}) => {
        const manterDia = Boolean(opcoes.manterDia);
        const diaAnterior = state.dia;

        state.mes = String(dados.mes || state.mes);
        state.hoje = String(dados.hoje || state.hoje);
        state.eventos = Array.isArray(dados.eventos) ? dados.eventos : [];
        state.truncado = Boolean(dados.truncado);
        state.dia = manterDia && diaAnterior.startsWith(state.mes)
            ? diaAnterior
            : diaPadrao();

        root.dataset.mes = state.mes;
        root.dataset.hoje = state.hoje;
        root.dataset.dia = state.dia;

        if (subtitulo !== null) {
            subtitulo.textContent = rotuloMes(state.mes);
        }

        if (truncado !== null) {
            truncado.hidden = !state.truncado;
        }

        if (vazio !== null) {
            vazio.hidden = state.eventos.length > 0;
        }

        const inputMes = formFiltro !== null
            ? formFiltro.querySelector('input[name="mes"]')
            : null;

        if (inputMes !== null) {
            inputMes.value = state.mes;
        }

        renderizarGrade();
        renderizarPainel(state.dia, state.painelAberto);
        marcarSelecionado();
        atualizarNavegacao();
        atualizarUrl(state.painelAberto);
        anunciar(`Agenda de ${rotuloMes(state.mes)} atualizada.`);
    };

    const carregar = async (mes, responsavel, opcoes = {}) => {
        if (controller !== null) {
            controller.abort();
        }

        const atual = new AbortController();
        controller = atual;
        state.carregado = false;
        definirCarregando(true, Boolean(opcoes.silencioso));

        try {
            const params = new URLSearchParams({ mes });
            const filtro = responsavel !== null && responsavel !== undefined
                ? String(responsavel)
                : '';

            if (filtro !== '') {
                params.set('responsavel', filtro);
            }

            const resposta = await fetch(`${api}?${params.toString()}`, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: atual.signal,
            });

            let payload = null;

            try {
                payload = await resposta.json();
            } catch (erroJson) {
                payload = null;
            }

            if (!resposta.ok || payload === null || payload.ok !== true) {
                const errors = payload !== null && payload.errors !== undefined
                    ? Object.values(payload.errors)
                    : [];
                const mensagem = payload !== null && typeof payload.message === 'string'
                    ? payload.message
                    : (errors.length > 0 ? String(errors[0]) : 'Não foi possível carregar a agenda.');

                throw new Error(mensagem);
            }

            esconderErro();
            aplicarDados(payload.data, { manterDia: Boolean(opcoes.manterDia) });
            state.carregado = true;
        } catch (falha) {
            if (falha.name === 'AbortError') {
                return;
            }

            mostrarErro(falha.message || 'Não foi possível carregar a agenda.');
        } finally {
            if (controller === atual) {
                definirCarregando(false);
                controller = null;
            }
        }
    };

    const selecionarDia = async (dia) => {
        if (!state.carregado) {
            await carregar(state.mes, state.responsavel, { manterDia: true });
        }

        if (!state.carregado) {
            return;
        }

        state.dia = dia;
        root.dataset.dia = dia;
        renderizarGrade();
        renderizarPainel(dia, true);
        marcarSelecionado();
        atualizarUrl(true);

        const link = grid.querySelector(`[data-agenda-day="${dia}"]`);

        if (link !== null) {
            link.focus({ preventScroll: true });
        }
    };

    const fecharPainel = () => {
        renderizarPainel(state.dia, false);
        marcarSelecionado();
        atualizarUrl(false);
        anunciar('Detalhe do dia fechado.');

        const link = grid.querySelector(`[data-agenda-day="${state.dia}"]`);

        if (link !== null) {
            link.focus({ preventScroll: true });
        }
    };

    grid.addEventListener('click', (evento) => {
        const link = evento.target.closest('[data-agenda-day]');

        if (link === null || !grid.contains(link)) {
            return;
        }

        evento.preventDefault();
        selecionarDia(link.dataset.date);
    });

    grid.addEventListener('keydown', (evento) => {
        const link = evento.target.closest('[data-agenda-day]');

        if (link === null) {
            return;
        }

        if (evento.key === 'Enter' || evento.key === ' ') {
            evento.preventDefault();
            selecionarDia(link.dataset.date);

            return;
        }

        const deslocamentos = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
        };

        if (deslocamentos[evento.key] === undefined) {
            return;
        }

        evento.preventDefault();
        const destino = somarDias(link.dataset.date, deslocamentos[evento.key]);
        const proximo = grid.querySelector(`[data-agenda-day="${destino}"]`);

        if (proximo !== null) {
            proximo.focus({ preventScroll: true });
            proximo.closest('[role="gridcell"]')?.scrollIntoView({ block: 'nearest' });
        }
    });

    root.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && state.painelAberto) {
            evento.preventDefault();
            fecharPainel();
        }
    });

    if (painelFechar !== null) {
        painelFechar.hidden = false;
        painelFechar.addEventListener('click', fecharPainel);
    }

    if (formFiltro !== null) {
        formFiltro.addEventListener('submit', (evento) => {
            evento.preventDefault();
            state.responsavel = selectResponsavel !== null ? selectResponsavel.value : '';
            root.dataset.responsavel = state.responsavel;
            carregar(state.mes, state.responsavel, { manterDia: true });
        });
    }

    root.querySelectorAll('[data-agenda-nav]').forEach((link) => {
        link.addEventListener('click', (evento) => {
            if (link.hidden || link.getAttribute('aria-disabled') === 'true') {
                evento.preventDefault();

                return;
            }

            evento.preventDefault();
            carregar(link.dataset.mes, state.responsavel, { manterDia: false });
        });
    });

    if (retry !== null) {
        retry.addEventListener('click', () => {
            carregar(state.mes, state.responsavel, { manterDia: true });
        });
    }

    carregar(state.mes, state.responsavel, { silencioso: true, manterDia: true });
}

// A tela carrega este módulo diretamente por uma tag `script` na página, sem
// alterar o bootstrap global (`app.js`). O guard em `initAgenda` evita dupla
// inicialização caso outro ponto importe o módulo.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAgenda, { once: true });
} else {
    initAgenda();
}
