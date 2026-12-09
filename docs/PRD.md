# PRD — Blue Box

> Documento de Requisitos do Produto (Product Requirements Document).
> Este PRD detalha e organiza o que já está definido no `README.md`, servindo de referência única para desenvolvimento, testes e avaliação da disciplina.

## 1. Controle do documento

| Campo | Valor |
| --- | --- |
| Produto | Blue Box |
| Versão | 2.0 (alinhada ao repositório remoto) |
| Data | 09/12/2026 |
| Status | Alinhado ao repositório remoto `main` |
| Equipe | Bkll |
| Responsável | Luis Felipe (Project Management Lead) |
| Fontes | `README.md`, `docs/PROJECT_DEFINITION.md`, `docs/MODELAGEM_BANCO.md`, código implementado e protótipos no Figma |
| Repositório | https://github.com/bkll-tsi/blueBox |

### Histórico de revisões

| Versão | Data | Autor | Alteração |
| --- | --- | --- | --- |
| 0.1 | 14/11/2026 | Luis Felipe | Estrutura inicial do PRD a partir do README |
| 1.0 | 14/11/2026 | Equipe Bkll | Consolidação de escopo, requisitos e critérios de aceite |
| 1.1 | 14/11/2026 | Equipe Bkll | Fechamento das questões em aberto Q1–Q4 e Q6; definição da regra de convite pendente (Q5) |
| 1.2 | 14/11/2026 | Equipe Bkll | Confirmação da Q5 (reserva de vaga) e da exclusão de cobrança/checkout do escopo |
| 1.3 | 14/11/2026 | Equipe Bkll | Fechamento das pendências Q7–Q11: senha, upload, relatórios do colaborador, origem e validades |
| 1.4 | 30/11/2026 | Equipe Bkll | Remoção da página pública, termos e privacidade do escopo (TASK-01 cancelada); entrega restrita às telas dos protótipos do Figma |
| 1.5 | 30/11/2026 | Equipe Bkll | Padronização dos contratos de domínio: Models/entidades, DTOs e Repositórios compartilhados; atualização das entidades de dados e dos critérios de manutenibilidade |
| 2.0 | 09/12/2026 | Equipe Bkll | Alinhamento ao repositório remoto: landing page, agenda, notificações, LGPD, “lembrar de mim”, reativação de colaborador, 22 páginas, 21 tabelas, CSS puro e correções de requisitos |

> **Nota de alinhamento (v2.0):** a versão 1.4 havia retirado a página pública do escopo, mas a landing page foi implementada no repositório (commit #68). A v2.0 corrige essa defasagem, atualiza o número de telas/tabelas e ajusta requisitos que não correspondiam ao código entregue.

---

## 2. Resumo executivo

O **Blue Box** é um CRM web para prestadores de serviço formalizados como **MEI, ME ou EPP** que concentram sozinhos (ou com uma equipe pequena) todas as etapas do negócio: contato, prospecção, proposta, execução e administração.

O produto centraliza clientes, negócios, serviços e faturamento em um único lugar, com um funil de vendas visual, painéis de gestão e relatórios. O sistema é de **uso interno** do prestador e de sua equipe — o cliente final do prestador **não acessa** a aplicação.

**Proposta de valor:** transformar ferramentas soltas (WhatsApp, planilhas, redes sociais, cadernos) em um fluxo único e rastreável, no qual o prestador sabe, a qualquer momento, em que etapa está cada oportunidade, quanto ela vale, quem é o responsável e o que está pendente.

---

## 3. Contexto e problema

### 3.1 Cenário atual

O prestador de serviço de pequeno porte normalmente acumula os papéis de vendedor, executor e administrativo. As informações ficam dispersas:

- Conversas e acordos no WhatsApp;
- Propostas em documentos avulsos ou e-mails;
- Controle financeiro em planilhas;
- Tarefas e prazos na memória ou em anotações soltas.

### 3.2 Dores identificadas

| # | Dor | Consequência |
| --- | --- | --- |
| D1 | Não saber em que etapa cada oportunidade está | Follow-ups esquecidos e perda de vendas |
| D2 | Falta de histórico centralizado do cliente | Retrabalho e perda de contexto |
| D3 | Dificuldade em acompanhar tarefas, prazos e documentos | Atrasos na entrega e insatisfação do cliente |
| D4 | Falta de visão financeira consolidada | Decisões baseadas em percepção, não em dados |
| D5 | Trabalho em equipe sem controle de acesso | Exposição indevida de valores e alterações não autorizadas |
| D6 | Ferramentas soltas e sem integração | Tempo perdido alternando entre sistemas |

### 3.3 Por que um CRM resolve

Um CRM centraliza o relacionamento e o ciclo de vida da oportunidade. No Blue Box, isso se materializa em:

- **Card de negócio** com cliente, responsável, valor, origem e previsão de fechamento;
- **Pipeline visual** com seis etapas e movimentação manual;
- **Histórico** de etapas, tarefas, documentos e interações;
- **Painel e relatórios** de funil, conversão e faturamento;
- **Equipe** com papéis e limites definidos pelo porte da conta.

---

## 4. Objetivos e métricas de sucesso

### 4.1 Objetivos do produto

| ID | Objetivo | Como será medido |
| --- | --- | --- |
| O1 | Centralizar clientes, negócios e serviços em um único sistema | Fluxo ponta a ponta executável sem ferramentas externas |
| O2 | Dar visibilidade do funil e das etapas | Funil com as 6 etapas e movimentação funcionando |
| O3 | Apoiar decisões com dados | Painel e relatórios com contagem, conversão e faturamento por período |
| O4 | Permitir trabalho em equipe com controle | Convites, limite por porte e permissões aplicadas no servidor |
| O5 | Proteger informações sensíveis | Colaborador sem acesso a valores e dados isolados por conta |

### 4.2 Métricas de sucesso (critérios de validação da disciplina)

| Métrica | Meta | Origem |
| --- | --- | --- |
| Requisitos funcionais implementados e testados | 100% dos RF marcados como *Must* | README › Indicadores |
| Fluxo ponta a ponta | Cadastro → convite → negócio → relatório executável | README › Indicadores |
| Limite de colaboradores por porte | MEI 1, ME 9, EPP 49 (serviços) validados no servidor | README › Critérios de aceite |
| Visibilidade de valores | 0 telas expondo valor ao colaborador | README › Critérios de aceite |
| Acesso não autorizado à área administrativa | 0 ocorrências nos testes | README › Indicadores |
| Isolamento de dados por conta | 0 acessos cruzados nos testes | README › Critérios de aceite |
| Páginas implementadas | 22 páginas: 10 de autenticação, 11 de produto/configurações e 1 landing | Repositório remoto |
| Entrega | Dentro dos marcos 1–8 | README › Cronograma |

### 4.3 Não objetivos (métricas que não perseguimos nesta entrega)

- Receita, conversão de trial ou retenção (produto acadêmico, sem operação comercial);
- Performance em escala de milhares de contas;
- Cobertura mobile nativa.

---

## 5. Escopo

### 5.1 Dentro do escopo

- Landing page pública com apresentação, recursos, FAQ e chamadas para cadastro/login;
- Cadastro de conta em 3 etapas, com validação de CNPJ e confirmação de e-mail por código de 6 dígitos;
- Autenticação (login, logout, “lembrar de mim”, recuperação/redefinição de senha) e sessões protegidas;
- Trial de 14 dias iniciado após a confirmação do e-mail, com bloqueio de acesso ao final e exigência do plano pelo porte;
- Painel de gestão com KPIs, atividades do dia, inteligência comercial, ranking, motivos de perda e aprovações;
- Funil de vendas com 6 etapas, arrastar cards, filtros e detalhe do negócio em abas;
- CRUD de clientes, com bloqueio de exclusão de cliente com negócios vinculados;
- CRUD de serviços (catálogo), restrito ao administrador;
- Acompanhamento de serviços em execução, com status, prazo, responsável e observações;
- Agenda mensal derivada de tarefas, previsões de fechamento e execuções;
- Notificações internas de menção em comentários;
- Relatórios e dashboards, com recortes mensal, trimestral, semestral, anual e personalizado;
- Configurações › Equipe: convites, cancelamento/reenvio, remoção, reativação e permissões, com limite por porte;
- Configurações › Conta: dados cadastrais, status/plano, alteração de porte com histórico e solicitação de exclusão (LGPD);
- Controle de acesso por papel, isolamento de dados por conta, CSRF, rate limiting, CSP e uploads protegidos.

### 5.2 Fora do escopo

| Item | Motivo |
| --- | --- |
| Acesso do cliente do prestador à aplicação | Não existe usuário-cliente; sistema de uso interno |
| Páginas completas de Termos de uso e Política de privacidade | O cadastro registra o aceite, mas os links de termos/privacidade são placeholders; as páginas legais completas não foram implementadas |
| Colaboradores acima do limite do porte | Regra de produto vinculada ao porte |
| Múltiplos administradores por conta | Conta tem um único titular |
| Chat/mensagens internas e integração automática com WhatsApp | Aba serve apenas para registrar histórico; comunicação é externa |
| Checkout/assinatura automática com gateway de pagamento | **Não será implementado.** A cobrança fica fora do sistema; o bloqueio ao fim do trial e a exigência do plano por porte **fazem parte** do escopo, com ativação manual |
| Geração automática de orçamento/proposta | Valor definido manualmente |
| App mobile nativo | Possibilidade futura, não avaliada |
| Frameworks back-end (Laravel, Symfony etc.) | Stack definida: PHP puro |
| APIs próprias / integração com IA | Fora do escopo da disciplina |
| Consulta automática de CNPJ na Receita | Evolução futura; nesta entrega valida-se formato e dígitos |

---

## 6. Personas e papéis

### 6.1 Persona principal — o prestador titular

- **Perfil:** profissional formalizado (MEI, ME ou EPP), 25–50 anos, atua em serviços (consultoria, design, marketing, manutenção, saúde, educação, tecnologia).
- **Rotina:** prospecta, negocia, executa e administra ao mesmo tempo.
- **Necessidades:** saber o que está pendente, quanto vai faturar e o que está pronto para fechar.
- **Dores:** D1–D6 (seção 3.2).
- **Ferramentas atuais:** WhatsApp, planilhas, caderno, redes sociais.

### 6.2 Persona secundária — o colaborador

- **Perfil:** vendedor ou apoio operacional convidado pelo titular.
- **Necessidades:** registrar e movimentar negócios sem acessar informações financeiras sensíveis.
- **Restrição:** não vê valores; editar/excluir negócios apenas com permissão explícita.

### 6.3 Papéis no sistema

| Papel | Quem é | Escopo de acesso |
| --- | --- | --- |
| **Administrador (titular)** | Cria a conta, informa CNPJ e porte | Acesso completo à conta: CRUD de clientes e serviços, negócios, configurações, equipe, permissões, relatórios e dashboards |
| **Colaborador** | Convidado pelo administrador, vinculado à conta | Cria negócios e movimenta etapas; não vê valores; edita, exclui ou marca ganho/perdido apenas com a respectiva permissão liberada |

> O administrador **não ocupa vaga** de colaborador.

### 6.4 Limite de colaboradores por porte

| Porte | Faturamento anual de referência (protótipo) | Colaboradores (serviços/comércio) | Colaboradores (indústria) | Total de usuários (serviços) |
| --- | --- | --- | --- | --- |
| **MEI** | até R$ 81 mil/ano | 1 | 1 | 2 |
| **ME** | até R$ 360 mil/ano | 9 | 19 | 10 |
| **EPP** | acima de R$ 360 mil/ano (até R$ 4,8 milhões/ano) | 49 | 99 | 50 |

**Regra:** o limite é derivado do **porte** informado no cadastro e do **ramo de atividade** (indústria usa faixas próprias). O limite é validado no servidor, nunca apenas na interface.

---

## 7. Regras de negócio

| ID | Regra | Verificação |
| --- | --- | --- |
| RN01 | Cada conta pertence a uma empresa e é criada por um administrador (titular) com nome, CNPJ, segmento, porte, cidade e UF | Banco + cadastro |
| RN02 | O porte define o limite de colaboradores, além do administrador | MEI 1, ME 9, EPP 49 (indústria: ME 19, EPP 99) |
| RN03 | O administrador não ocupa vaga de colaborador | Contagem do limite |
| RN04 | O administrador convida, remove e gerencia colaboradores em Configurações › Equipe | Tela + servidor |
| RN05 | O sistema bloqueia novos convites ao atingir o limite e informa o motivo | Servidor |
| RN06 | Ao remover um colaborador, a vaga é liberada | Servidor |
| RN07 | O administrador é o único com acesso completo (serviços, clientes, configurações, permissões, relatórios financeiros) | Matriz de permissões |
| RN08 | O colaborador pode criar negócios e movimentar etapas | Funil |
| RN09 | Por padrão, o colaborador não edita nem exclui negócios | Permissão liberável por colaborador |
| RN10 | O administrador pode conceder/revogar permissões a qualquer momento, com efeito imediato | Sessão/consulta a cada requisição |
| RN11 | O negócio deve conter no mínimo cliente, responsável, etapa, origem e previsão de fechamento; o valor é informado pelo administrador e pode ficar pendente até ele preencher | Validação |
| RN12 | O fluxo do funil é Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento, com movimentação manual | Funil |
| RN13 | O sistema mantém histórico de mudanças de etapa, tarefas, documentos e interações | Tabela de histórico |
| RN14 | Relatórios de faturamento consideram negócios ganhos/fechados, data de fechamento e valor | Consultas |
| RN15 | O valor é definido pelo administrador e pode se basear em serviço do catálogo, sem valor fixo obrigatório | Negócio |
| RN16 | O CRUD de serviços é restrito ao administrador | Servidor |
| RN17 | O trial de 14 dias começa após a confirmação do e-mail, sem cartão; ao fim do período o acesso é bloqueado e passa a exigir a contratação do plano correspondente ao porte | Campo de validade + verificação de status |
| RN18 | O e-mail do administrador deve ser confirmado por código de 6 dígitos, válido por **30 minutos**, com **5 tentativas** de validação e **5 reenvios por dia**, antes do primeiro acesso | Fluxo de confirmação |
| RN19 | O colaborador não visualiza valores em nenhuma tela (funil, detalhe, relatórios) | Camada de apresentação + consulta |
| RN20 | Os dados são isolados por conta; nenhum usuário acessa dados de outra empresa | Filtro obrigatório por `conta_id` |
| RN21 | Um colaborador ativo ocupa uma vaga. Convite pendente **reserva** a vaga por **48 horas** (ou até ser aceito/cancelado); se expirar, a vaga é liberada, impedindo que convites simultâneos estourem o limite | Contagem de ativos + pendentes |
| RN22 | Marcar negócio como ganho ou perdido exige a permissão de **fechar negócio**; o administrador sempre pode, o colaborador somente se liberado | Permissão independente de editar/excluir |
| RN23 | O porte pode ser alterado, mas a mudança exige a atualização de dados cadastrais e fiscais, emissão de notas fiscais e parâmetros de faturamento; o novo limite é recalculado e a alteração é bloqueada se os colaboradores ativos excederem o novo teto | Fluxo de alteração de porte |
| RN24 | Cliente com negócios vinculados não pode ser excluído; o sistema bloqueia a ação e informa o motivo | Servidor + integridade |
| RN25 | O bloqueio por trial expirado é validado no servidor em todas as rotas administrativas, não apenas na interface | Middleware de sessão |
| RN26 | A senha deve ter no mínimo **12 caracteres**, com pelo menos 1 letra maiúscula, 1 minúscula, 1 número e 1 caractere especial (exceto os reservados pelo sistema: `"`, `'`, `\`, `<`, `>`) | Validação no cadastro e na troca |
| RN27 | Upload de documentos limitado a **5 MB por arquivo**, aceitando apenas **PDF, PNG, JPG e DOCX** | Validação no servidor |
| RN28 | A origem do negócio é escolhida em lista fixa: **indicação, Instagram, WhatsApp, site e outro** | Formulário + banco |

---

## 8. Jornadas principais

### 8.1 Jornada de onboarding (administrador)

1. Conhece a proposta na landing page e inicia o cadastro pela tela de login/cadastro.
2. Inicia o cadastro em 3 etapas (responsável → empresa → confirmação de e-mail).
3. Informa CNPJ; o sistema valida formato e dígitos verificadores (não há consulta externa automática nesta entrega).
4. Escolhe o porte (MEI/ME/EPP), que define o limite de equipe, e o ramo de atividade.
5. Recebe código de 6 dígitos, confirma o e-mail e acessa o painel com trial de 14 dias ativo.

### 8.2 Jornada de operação (negócio)

1. Administrador cadastra clientes e serviços.
2. Cria um negócio com cliente, responsável, valor, origem e previsão.
3. Move o card entre as etapas conforme o avanço.
4. Registra tarefas, documentos, proposta, pessoas e histórico no detalhe.
5. Marca como ganho ou perdido ao final do funil.
6. O resultado aparece no painel e nos relatórios.

### 8.3 Jornada de equipe

1. Administrador abre Configurações › Equipe.
2. Convida colaborador (respeitando o limite do porte).
3. Define permissões de editar/excluir (bloqueadas por padrão).
4. Colaborador aceita o convite, cria e move negócios, sem ver valores.
5. Administrador acompanha o ranking e o faturamento nos relatórios.
6. Ao remover o colaborador, a vaga é liberada.

### 8.4 Jornada do colaborador (fluxo feliz)

1. Recebe convite e define senha.
2. Faz login e vê o painel sem KPIs financeiros.
3. Cria um negócio (sem campo de valor).
4. Move o card no funil.
5. Registra tarefas e histórico.
6. Solicita ao administrador a definição do valor e o fechamento.

---

## 9. Requisitos funcionais

**Prioridade:** M = Must (MVP), S = Should, C = Could.

> **Nota (v2.0):** o RF01 original (página pública) voltou ao escopo e está detalhado em 9.10 (RF54); a numeração dos demais requisitos foi preservada para manter a rastreabilidade com as tarefas já publicadas.

### 9.1 Cadastro e acesso

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF02 | Cadastro em 3 etapas: (1) responsável — nome, sobrenome, e-mail corporativo, WhatsApp, senha, aceite dos termos; (2) empresa — CNPJ, razão social, segmento, ramo de atividade, porte, cidade, UF; (3) confirmação de e-mail com código de 6 dígitos | M |
| RF03 | Validar CNPJ (formato e dígitos verificadores) e impedir duplicidade de CNPJ/e-mail | M |
| RF04 | Consultar automaticamente razão social, endereço e CNAE a partir do CNPJ | C — **não implementado** (fora do escopo; validação local de formato/dígitos) |
| RF05 | Login de administrador e colaborador com autenticação contra o MySQL | M |
| RF06 | Logout com invalidação de sessão | M |
| RF07 | Recuperação de senha por e-mail com código de 6 dígitos de uso único, validade de 10 minutos e limite de tentativas | M |
| RF08 | Iniciar trial de 14 dias após a confirmação do e-mail, sem cartão de crédito | M |
| RF09 | Reenviar código de confirmação de e-mail, com validade de 30 minutos e limite diário de tentativas (5 por dia) | S |
| RF48 | Ao fim do trial, bloquear o acesso à área administrativa e exigir a contratação do plano correspondente ao porte | M |

### 9.2 Painel de gestão

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF10 | Exibir atalhos, serviços em execução, concluídos no mês, faturamento do mês, atividades do dia, inteligência comercial, ranking por vendedor, motivos de perda, aprovações e KPIs do mês | M |
| RF11 | Exibir versão do painel sem informações financeiras para o colaborador | M |

### 9.3 Funil de vendas

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF12 | Exibir quadro com as 6 etapas e cards de negócio | M |
| RF13 | Criar negócio com cliente, responsável, etapa, origem (lista fixa: indicação, Instagram, WhatsApp, site, outro), previsão de fechamento e valor (valor somente para administrador) | M |
| RF14 | Mover cards entre etapas por arrastar ou seleção, registrando histórico | M |
| RF15 | Filtrar negócios por responsável, cliente, período, origem e “só prioridades” | S |
| RF16 | Abrir detalhe do negócio com abas Resumo, WhatsApp, Proposta, Pessoas, Documentos e Histórico | M |
| RF17 | Registrar tarefas e prazos no negócio | M |
| RF18 | Registrar documentos no negócio (máx. 5 MB por arquivo; PDF, PNG, JPG e DOCX) | M |
| RF19 | Registrar proposta com itens, quantidade, valor unitário, desconto, custo estimado, margem e fluxo de solicitação/aprovação/recusa | S |
| RF20 | Registrar interações de WhatsApp manualmente (histórico, sem integração) | S |
| RF21 | Marcar negócio como ganho ou perdido, com motivo de perda, mediante permissão de fechar negócio | M |
| RF22 | Editar negócio (administrador sempre; colaborador apenas com permissão) | M |
| RF23 | Excluir negócio (administrador sempre; colaborador apenas com permissão) | M |
| RF24 | Ocultar totalmente o valor do negócio para o colaborador | M |

### 9.4 Clientes

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF25 | CRUD de clientes (criar, listar, editar, excluir) | M |
| RF26 | Buscar e filtrar clientes por nome, e-mail, telefone e cidade | S |
| RF27 | Bloquear a exclusão de cliente com negócios vinculados, informando o motivo | M |

### 9.5 Serviços

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF28 | CRUD de serviços (catálogo), restrito ao administrador | M |
| RF29 | Acompanhar serviços em execução (serviço, cliente, responsável, início, prazo, status, negócio de origem e observações), com destaque de prazo atrasado; status: planejado, em execução, pausado, concluído e cancelado | M |
| RF30 | Permitir que o colaborador consulte o catálogo em modo somente leitura | S |

### 9.6 Relatórios e dashboards

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF31 | Relatório de faturamento mensal, trimestral, semestral, anual e personalizado | M |
| RF32 | Relatório de conversão e previsão ponderada | M |
| RF33 | Ranking por vendedor | M |
| RF34 | Relatório de motivos de perda | S |
| RF35 | Gráficos de negócios por etapa e evolução do funil | M |
| RF36 | Comparativo de faturamento mês a mês no ano selecionado | S |
| RF37 | Filtrar relatórios por período e responsável | S |
| RF53 | Exibir para o colaborador apenas os relatórios operacionais: negócios abertos, ganhos, novos leads, tempo de resposta e serviços ativos, além de negócios por etapa — sem valores nem totais financeiros | M |

> **Definição de tempo de resposta:** intervalo médio entre a criação do negócio e o primeiro registro de interação (ou primeira mudança de etapa).
> **Relatórios do administrador:** todos os relatórios de RF31–RF37, incluindo valores e totais financeiros.

### 9.7 Configurações › Equipe

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF38 | Convidar colaborador por e-mail, com convite válido por 48 horas | M |
| RF39 | Listar colaboradores com status (pendente/ativo/inativo) | M |
| RF40 | Remover colaborador e liberar vaga | M |
| RF41 | Bloquear convite acima do limite do porte, informando o motivo, contando colaboradores ativos e convites pendentes | M |
| RF42 | Liberar/revogar permissões de editar, excluir e fechar negócio por colaborador | M |
| RF43 | Exibir consumo de vagas (ex.: 3 de 9), incluindo pendentes | S |
| RF51 | Reservar a vaga enquanto o convite estiver pendente e liberá-la em caso de expiração ou cancelamento | M |

### 9.8 Segurança e conta

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF44 | Proteger todas as rotas administrativas por sessão autenticada | M |
| RF45 | Aplicar controle de acesso por papel em cada ação (servidor) | M |
| RF46 | Isolar todos os dados por conta em consultas e gravações | M |
| RF47 | Aplicar hash de senha (nunca texto puro) | M |

### 9.9 Conta, plano e porte

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF49 | Exibir o status da conta (trial, ativo, bloqueado) e a data de fim do trial | M |
| RF50 | Permitir a alteração do porte com etapa de revalidação de dados cadastrais e fiscais, emissão de notas fiscais e parâmetros de faturamento, recalculando o limite de colaboradores | M |
| RF52 | Registrar o plano contratado e a data de ativação após o trial | S |

### 9.10 Funcionalidades complementares entregues

| ID | Requisito | Prioridade |
| --- | --- | --- |
| RF54 | Landing page pública com apresentação, recursos, FAQ e chamadas para cadastro/login | M |
| RF55 | Agenda mensal derivada de tarefas, previsões de fechamento e execuções, com filtro por responsável e detalhe do dia | M |
| RF56 | Notificações internas de menção em comentários de negócio, com marcação de leitura | S |
| RF57 | “Lembrar de mim” com token persistente revogável e invalidação no logout | S |
| RF58 | Solicitação de exclusão de conta (LGPD), com encerramento de acesso e purga por CLI | M |
| RF59 | Reativação de colaborador removido, reutilizando o mesmo registro e liberando/ocupando a vaga corretamente | S |
| RF60 | CSRF em formulários, rate limiting por rota, sessões versionadas e cabeçalhos de segurança (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) | M |
| RF61 | Uploads armazenados em `storage/uploads/`, protegidos por `.htaccess` e servidos apenas por rota autenticada | M |

---

## 10. Requisitos não funcionais

| ID | Categoria | Requisito |
| --- | --- | --- |
| RNF01 | Stack | PHP 8.2+ puro no back-end; HTML5, CSS3 próprio e JavaScript (ES Modules) no front-end, sem Tailwind, Bootstrap, Composer ou npm |
| RNF02 | Banco | MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4), administrado via phpMyAdmin ou CLI (`bin/init-db.php`); integridade referencial com FKs |
| RNF03 | Ambiente | Execução local em XAMPP (Apache + MySQL) |
| RNF04 | Segurança | Senhas com `password_hash()`; proteção contra SQL injection (prepared statements) e XSS (escape de saída) |
| RNF05 | Segurança | Limite de colaboradores e permissões validados no servidor |
| RNF06 | Sessão | Sessões autenticadas, regeneração de ID no login, idle timeout de 30 minutos e limite absoluto de 8 horas |
| RNF07 | Desempenho | Página administrativa carregando em até 2 s no ambiente local |
| RNF08 | Compatibilidade | Chrome, Firefox e Edge (versões atuais), desktop |
| RNF09 | Responsividade | Mínima adequada para desktop (≥ 1280 px) |
| RNF10 | Usabilidade | Interface consistente com o Manual de Identidade Visual |
| RNF11 | Acessibilidade | Contraste adequado, navegação por teclado nos formulários e labels associados |
| RNF12 | Privacidade | Coleta mínima de dados pessoais, consentimento registrado no cadastro e possibilidade de exclusão da conta |
| RNF13 | Manutenibilidade | Separação entre interface (`frontend/`), regra de negócio (`backend/`) e SQL (`database/`), com Models/DTOs tipados e Repositories como única porta de acesso ao banco |
| RNF14 | Rastreabilidade | Histórico de alterações relevantes por negócio |
| RNF15 | Segurança | Status do trial/plano verificado no servidor antes de liberar rotas administrativas |
| RNF16 | Segurança | Senhas com mínimo de 12 caracteres, incluindo maiúscula, minúscula, número e caractere especial (exceto `"`, `'`, `\`, `<`, `>`) |

---

## 11. Modelo de dados (alto nível)

### 11.1 Entidades

| Entidade | Descrição | Campos-chave |
| --- | --- | --- |
| `contas` | Empresa/titular da assinatura | `id`, `nome_empresa`, `cnpj`, `segmento`, `porte`, `ramo_atividade`, `cidade`, `uf`, `status_conta` (trial/ativo/bloqueado/excluido), `plano_codigo`, `trial_inicio`, `trial_fim`, `ativo_desde`, `excluido_em`, `criado_em` |
| `usuarios` | Administrador e colaboradores | `id`, `conta_id`, `nome`, `sobrenome`, `email`, `whatsapp`, `senha_hash`, `papel`, `status`, `pode_editar_negocio`, `pode_excluir_negocio`, `pode_fechar_negocio`, `email_confirmado_em`, `session_version`, `ultimo_acesso_em`, `excluido_em`, `criado_em` |
| `convites` | Convites pendentes de colaboradores | `id`, `conta_id`, `email`, `token`, `status`, `expira_em`, `vaga_reservada` |
| `clientes` | Clientes do prestador | `id`, `conta_id`, `nome`, `email`, `telefone`, `documento`, `cidade`, `uf` |
| `servicos` | Catálogo de serviços | `id`, `conta_id`, `nome`, `descricao`, `valor_referencia`, `ativo` |
| `negocios` | Oportunidades do funil | `id`, `conta_id`, `cliente_id`, `responsavel_id`, `servico_id`, `valor`, `etapa`, `origem`, `previsao_fechamento`, `status` (aberto/ganho/perdido), `motivo_perda`, `concorrente`, `condicao_pagamento`, `data_fechamento`, `fechado_por` |
| `negocio_historico` | Log de mudanças e interações | `id`, `negocio_id`, `usuario_id`, `tipo`, `descricao`, `criado_em` |
| `tarefas` | Tarefas vinculadas ao negócio | `id`, `negocio_id`, `titulo`, `prazo`, `status`, `responsavel_id` |
| `documentos` | Arquivos/metadados do negócio | `id`, `negocio_id`, `nome`, `caminho`, `tipo`, `tamanho` |
| `propostas` | Proposta comercial registrada | `id`, `negocio_id`, `descricao`, `condicao_pagamento`, `criado_em` |
| `interacoes` | Histórico manual de WhatsApp | `id`, `negocio_id`, `canal`, `resumo`, `criado_em` |
| `recuperacao_senha` | Tokens de redefinição | `id`, `usuario_id`, `codigo_hash`, `expira_em`, `usado_em`, `tentativas` |
| `confirmacao_email` | Códigos de 6 dígitos | `id`, `usuario_id`, `codigo_hash`, `expira_em`, `tentativas` |
| `porte_historico` | Registro das alterações de porte e revalidações | `id`, `conta_id`, `porte_anterior`, `porte_novo`, `usuario_id`, `dados_revalidados_em`, `criado_em` |
| `negocio_comentarios` | Comentários e menções no negócio | `id`, `conta_id`, `negocio_id`, `usuario_id`, `conteudo`, `criado_em`, `atualizado_em` |
| `negocio_pessoas` | Pessoas de contato do negócio | `id`, `negocio_id`, `nome`, `cargo`, `email`, `telefone`, `principal`, `criado_por` |
| `execucoes_servico` | Execução dos serviços ganhos | `id`, `conta_id`, `negocio_id`, `servico_id`, `cliente_id`, `responsavel_id`, `status`, `iniciado_em`, `prazo`, `concluido_em`, `observacoes` |
| `motivos_perda` | Motivos de perda personalizados | `id`, `conta_id`, `nome`, `criado_por`, `criado_em` |
| `notificacoes` | Notificações internas de menção | `id`, `conta_id`, `usuario_id`, `negocio_id`, `comentario_id`, `tipo`, `titulo`, `mensagem`, `url`, `lida_em`, `criado_em` |
| `remember_tokens` | Tokens de “lembrar de mim” | `id`, `usuario_id`, `selector`, `token_hash`, `session_version`, `expira_em`, `ultimo_uso_em`, `ip`, `user_agent`, `criado_em` |
| `rate_limits` | Controle de tentativas por janela | `id`, `chave`, `janela_inicio`, `contador`, `bloqueado_ate` |

> O modelo completo tem **21 tabelas de domínio** mais a tabela de controle `schema_migrations`.

### 11.2 Relacionamentos

```text
contas (1) ─── (N) usuarios
contas (1) ─── (N) convites
contas (1) ─── (N) clientes
contas (1) ─── (N) servicos
contas (1) ─── (N) negocios
contas (1) ─── (N) porte_historico
clientes (1) ─── (N) negocios
usuarios (1) ─── (N) negocios            [responsável]
servicos (1) ─── (N) negocios            [opcional]
negocios (1) ─── (N) tarefas
negocios (1) ─── (N) documentos
negocios (1) ─── (N) propostas
negocios (1) ─── (N) interacoes
negocios (1) ─── (N) negocio_historico
negocios (1) ─── (N) negocio_comentarios
negocios (1) ─── (N) negocio_pessoas
negocios (1) ─── (0..1) execucoes_servico
motivos_perda (1) ─── (N) negocios
usuarios (1) ─── (N) notificacoes
usuarios (1) ─── (N) remember_tokens
```

### 11.3 Regras de integridade

- Todas as entidades de negócio carregam `conta_id` (isolamento por conta).
- Exclusão de conta deve ser lógica (soft delete) ou bloqueada se houver dados vinculados.
- Exclusão de cliente com negócios: **proibida** enquanto existir negócio vinculado (RN24).
- `negocios.status` ∈ {aberto, ganho, perdido}; `etapa` é um enum das 6 etapas.
- `usuarios.papel` ∈ {administrador, colaborador}; permissões só se aplicam a colaboradores.

### 11.4 Contratos de domínio (models, DTOs e repositórios)

O modelo de dados é representado no código por **entidades tipadas** e **DTOs de leitura**, nunca por arrays de linha espalhados pelas services/views. O catálogo está implementado em `backend/Models`, `backend/DTO` e `backend/Repositories`.

| Camada | Responsabilidade | Exemplos |
| --- | --- | --- |
| **Entity/Model** | Identidade, invariantes e comportamento do agregado; sem SQL | `Conta`, `Usuario`, `Cliente`, `Servico`, `Negocio`, `Tarefa` |
| **DTO** | Transporte e leitura por caso de uso/papel; sem acesso a banco | `LoginResult`, `SeatUsage`, `NegocioOperacional`, `DashboardData`, `ReportData` |
| **Enum** | Valores fechados do domínio | `Papel`, `StatusUsuario`, `StatusConta` |
| **Repository** | Única porta de SQL; devolve Entity/DTO e obedece à transação do service | `UsuarioRepository`, `ContaRepository`, `NegocioRepository` |
| **Service** | Caso de uso, transação e regra de negócio | `AuthService`, `SignupService`, `DealService` |

Regras transversais:

- `Entity::fromRow()` é o único ponto que conhece o formato da linha do banco;
- `Entity::toArray()`/DTO são usados somente na fronteira com sessão, JSON e views;
- `SELECT *` é proibido; as colunas são explícitas;
- `senha_hash` nunca é exposto em `toArray()`, log, sessão ou HTML;
- colaborador recebe DTO sem chaves financeiras (`NegocioOperacional`, `DashboardData`, `ReportData`);
- repositório não abre nem confirma transação: o service é o dono.

---

## 12. Matriz de permissões

| Ação | Administrador | Colaborador (padrão) | Colaborador (com permissão) |
| --- | --- | --- | --- |
| Cadastrar conta | ✅ | — | — |
| Login/logout | ✅ | ✅ | ✅ |
| Ver painel | ✅ (completo) | ✅ (sem valores) | ✅ (sem valores) |
| Ver funil | ✅ | ✅ | ✅ |
| Criar negócio | ✅ | ✅ | ✅ |
| Mover etapa | ✅ | ✅ | ✅ |
| Ver valor do negócio | ✅ | ❌ | ❌ |
| Editar negócio | ✅ | ❌ | ✅ |
| Excluir negócio | ✅ | ❌ | ✅ |
| Marcar ganho/perdido | ✅ | ❌ | ✅ (permissão de fechar) |
| Ver clientes | ✅ | ✅ (leitura) | ✅ (leitura) |
| Criar/editar/excluir cliente | ✅ | ❌ | ❌ |
| Excluir cliente com negócio vinculado | ❌ | ❌ | ❌ |
| Ver catálogo de serviços | ✅ | ✅ (leitura) | ✅ (leitura) |
| Criar/editar/excluir serviço | ✅ | ❌ | ❌ |
| Ver relatórios | ✅ (todos, com valores) | ✅ (negócios abertos, ganhos, novos leads, tempo de resposta, serviços ativos e negócios por etapa) | ✅ (negócios abertos, ganhos, novos leads, tempo de resposta, serviços ativos e negócios por etapa) |
| Configurações da conta | ✅ | ❌ | ❌ |
| Alterar porte da conta | ✅ | ❌ | ❌ |
| Gerenciar equipe e permissões | ✅ | ❌ | ❌ |

> A permissão de editar/excluir/fechar **não** concede visibilidade de valores. As regras são independentes.
> **Exclusão de cliente com negócios vinculados é bloqueada para todos os papéis** (RN24).

---

## 13. Histórias de usuário e critérios de aceite

### US01 — Cadastro da conta (Administrador)

**Como** prestador de serviço, **quero** criar minha conta em 3 etapas **para** começar a organizar meus negócios.

**Critérios de aceite**
- [ ] Etapa 1 salva nome, sobrenome, e-mail, WhatsApp, senha e aceite dos termos;
- [ ] A senha atende à política mínima (12 caracteres, com maiúscula, minúscula, número e caractere especial);
- [ ] Etapa 2 salva nome da empresa, CNPJ, segmento, porte, cidade e UF;
- [ ] Etapa 3 confirma o e-mail com código de 6 dígitos;
- [ ] CNPJ inválido (formato ou dígitos) impede o avanço com mensagem clara;
- [ ] E-mail ou CNPJ já cadastrado impede duplicidade;
- [ ] Ao concluir, o trial de 14 dias está ativo.

### US02 — Login e proteção de rotas

**Como** usuário cadastrado, **quero** acessar a área administrativa com segurança **para** que ninguém veja meus dados sem autorização.

**Critérios de aceite**
- [ ] Login válido autentica contra o MySQL e inicia sessão;
- [ ] Credenciais inválidas retornam erro genérico sem revelar qual campo está errado;
- [ ] Acesso direto a URL administrativa sem sessão redireciona para o login;
- [ ] Logout invalida a sessão;
- [ ] Senha é armazenada com hash.

### US03 — Recuperação de senha

**Como** usuário, **quero** redefinir minha senha **para** voltar a acessar a conta.

**Critérios de aceite**
- [ ] Solicitação envia código de 6 dígitos com validade de 10 minutos;
- [ ] Código expirado ou reutilizado é rejeitado;
- [ ] Nova senha atende à política mínima (12 caracteres, com maiúscula, minúscula, número e especial);
- [ ] A senha antiga deixa de funcionar após a troca.

### US04 — Convite de colaborador dentro do limite

**Como** administrador, **quero** convidar colaboradores **para** trabalhar em equipe sem ultrapassar o limite do meu porte.

**Critérios de aceite**
- [ ] MEI permite 1 colaborador ativo; o 2º convite é bloqueado com mensagem;
- [ ] ME permite até 9 colaboradores ativos; o 10º é bloqueado;
- [ ] EPP permite até 49 colaboradores ativos (serviços); o 50º é bloqueado;
- [ ] O administrador não é contado;
- [ ] Remover um colaborador libera a vaga;
- [ ] Convite pendente reserva a vaga: em MEI, convidar A e depois B antes de A aceitar é bloqueado no 2º convite;
- [ ] O convite expira em 48 horas e, ao expirar, a vaga reservada é liberada;
- [ ] Convite expirado ou cancelado libera a vaga reservada;
- [ ] A validação ocorre no servidor, mesmo com requisição forjada.

### US05 — Colaborador cria e move negócio

**Como** colaborador, **quero** criar e movimentar negócios **para** acompanhar minhas oportunidades.

**Critérios de aceite**
- [ ] Cria negócio sem campo de valor;
- [ ] Move o card entre as 6 etapas;
- [ ] A mudança fica registrada no histórico;
- [ ] A etapa não pode ser alterada por requisição direta fora das etapas válidas.

### US06 — Valor invisível ao colaborador

**Como** administrador, **quero** que o colaborador não veja valores **para** proteger informações financeiras.

**Critérios de aceite**
- [ ] Valor não aparece no card, no detalhe, nos relatórios nem em nenhuma resposta HTML/JSON;
- [ ] Tentativa de acessar recurso com valor retorna erro de permissão;
- [ ] Relatórios do colaborador omitem valores e totais financeiros.

### US07 — Permissões de editar/excluir/fechar

**Como** administrador, **quero** liberar ou revogar edição, exclusão e fechamento por colaborador **para** controlar o risco de alterações indevidas.

**Critérios de aceite**
- [ ] Por padrão, editar/excluir/fechar retornam permissão negada para o colaborador;
- [ ] Após liberação, a ação é permitida;
- [ ] Após revogação, o bloqueio vale imediatamente (sem novo login);
- [ ] As permissões são independentes entre si;
- [ ] Marcar ganho/perdido só é permitido com a permissão de fechar negócio.

### US08 — Funil e detalhe do negócio

**Como** administrador, **quero** visualizar e detalhar cada negócio **para** conduzir a negociação.

**Critérios de aceite**
- [ ] Quadro exibe as 6 etapas com os cards correspondentes;
- [ ] Arrastar card atualiza etapa e grava histórico;
- [ ] Detalhe tem as abas Resumo, WhatsApp, Proposta, Pessoas, Documentos e Histórico;
- [ ] Marcar ganho/perdido atualiza o status e alimenta os relatórios.

### US09 — CRUD de clientes e serviços

**Como** administrador, **quero** gerenciar clientes e serviços **para** manter a base organizada.

**Critérios de aceite**
- [ ] Criar, listar, editar e excluir clientes (exceto com negócios vinculados);
- [ ] Criar, listar, editar e excluir serviços;
- [ ] Colaborador recebe negação ao tentar alterar serviços ou clientes;
- [ ] Registros excluídos deixam de aparecer nas listagens e seleções.

### US10 — Painel e relatórios

**Como** administrador, **quero** ver indicadores e relatórios **para** decidir com base em dados.

**Critérios de aceite**
- [ ] Contagem de negócios por etapa correta;
- [ ] Conversão calculada sobre negócios encerrados no período;
- [ ] Faturamento considera apenas negócios ganhos, pela data de fechamento;
- [ ] Filtros de período (mês, trimestre, semestre, ano e personalizado) funcionam;
- [ ] Comparativo de faturamento mês a mês no ano selecionado exibe dados corretos.

### US11 — Isolamento por conta

**Como** administrador, **quero** que meus dados fiquem isolados **para** que outra empresa não os acesse.

**Critérios de aceite**
- [ ] Nenhuma consulta retorna registros de outra conta;
- [ ] Manipular IDs na URL não permite leitura ou alteração de dados alheios;
- [ ] Relatórios e listagens respeitam o `conta_id` da sessão.

### US12 — Trial de 14 dias e bloqueio

**Como** novo administrador, **quero** testar o produto por 14 dias **para** avaliar antes de decidir.

**Critérios de aceite**
- [ ] O cadastro registra a data de fim do trial;
- [ ] Não há solicitação de cartão;
- [ ] Durante o trial, o acesso é liberado;
- [ ] Ao fim do trial, o acesso à área administrativa é bloqueado;
- [ ] O sistema informa o plano correspondente ao porte e orienta a contratação;
- [ ] O bloqueio é validado no servidor em qualquer rota administrativa.

### US13 — Alteração de porte

**Como** administrador, **quero** alterar o porte da minha empresa **para** que o plano e o limite de equipe acompanhem o crescimento do negócio.

**Critérios de aceite**
- [ ] A alteração exige revalidação de dados cadastrais e fiscais, emissão de notas fiscais e parâmetros de faturamento;
- [ ] O novo limite de colaboradores é recalculado pelo porte e segmento;
- [ ] A alteração é bloqueada se os colaboradores ativos excederem o novo limite, com orientação para ajustar a equipe;
- [ ] A alteração fica registrada no histórico (`porte_historico`);
- [ ] O colaborador não acessa a funcionalidade.

### US14 — Bloqueio de exclusão de cliente

**Como** administrador, **quero** que o sistema impeça excluir clientes com negócios **para** preservar o histórico.

**Critérios de aceite**
- [ ] Excluir cliente sem negócios funciona;
- [ ] Excluir cliente com negócios retorna bloqueio com mensagem explicando o motivo;
- [ ] O bloqueio vale também para requisições diretas ao servidor.

### US15 — Relatórios operacionais do colaborador

**Como** colaborador, **quero** acompanhar meus indicadores operacionais **para** organizar meu trabalho sem acessar informações financeiras.

**Critérios de aceite**
- [ ] O colaborador vê negócios abertos, ganhos, novos leads, tempo de resposta, serviços ativos e negócios por etapa;
- [ ] Nenhum valor, total financeiro ou previsão ponderada é exibido;
- [ ] O administrador continua vendo todos os relatórios, inclusive financeiros;
- [ ] Requisição direta a relatório financeiro por colaborador retorna permissão negada.

---

## 14. Telas e navegação

| # | Página | Acesso | Escopo |
| --- | --- | --- | --- |
| 1 | Landing page | Público | Apresentação, recursos, FAQ e CTA de cadastro/login |
| 2 | Login | Público | E-mail/senha, “lembrar de mim” e recuperação |
| 3 | Cadastro 1/3 | Público | Responsável, e-mail, WhatsApp, senha e termos |
| 4 | Cadastro 2/3 | Público | CNPJ, razão social, segmento, ramo, porte, cidade/UF |
| 5 | Cadastro 3/3 | Público | Confirmação por código de 6 dígitos |
| 6 | Conta criada | Público | Sucesso e atalho para a área administrativa |
| 7 | Recuperar senha | Público | Identificação pelo e-mail |
| 8 | Redefinir senha | Público | Código de 6 dígitos + nova senha |
| 9 | Senha redefinida | Público | Confirmação |
| 10 | Convite | Público | Aceite do convite e criação de acesso |
| 11 | Painel de gestão | Autenticado | Atalhos, KPIs, atividades, inteligência, ranking |
| 12 | Funil de vendas | Autenticado | Quadro por etapa, filtros e novo negócio |
| 13 | Detalhe do negócio | Autenticado | Modal com 6 abas |
| 14 | Clientes | Autenticado | Listagem, filtros e CRUD (escrita do administrador) |
| 15 | Catálogo de serviços | Administrador | CRUD; colaborador em leitura |
| 16 | Serviços em execução | Autenticado | Acompanhamento e atualização de status |
| 17 | Agenda | Autenticado | Calendário mensal, filtro por responsável e detalhe do dia |
| 18 | Relatórios | Autenticado (admin com valores) | Faturamento, conversão, funil, perdas e ranking |
| 19 | Configurações › Conta | Administrador | Dados, status/plano, porte e LGPD |
| 20 | Configurações › Equipe | Administrador | Convites, permissões, vagas e reativação |
| 21 | Trial expirado | Autenticado (trial vencido) | Aviso de expiração e planos por porte |
| 22 | Conta excluída (LGPD) | Público | Confirmação da solicitação de exclusão |

**Navegação:** landing pública; autenticação em 9 páginas; área administrativa com menu lateral (Painel, Funil, Clientes, Serviços, Relatórios, Agenda) e configurações no menu do usuário. Total: **22 páginas implementadas**. As notificações de menção aparecem no sino do cabeçalho, sem página dedicada.

---

## 15. Dependências, riscos e mitigação

### 15.1 Dependências

| Dependência | Impacto se falhar |
| --- | --- |
| MySQL ativo no XAMPP | Nenhuma funcionalidade opera |
| Servidor de e-mail (confirmação/recuperação) | Cadastro e reset ficam bloqueados; necessário fallback de log em ambiente local |
| Protótipos do Figma | Retrabalho de UI e divergência de escopo |
| Manual de Identidade Visual | Inconsistência visual |
| Disponibilidade da equipe | Atraso nos marcos |

### 15.2 Riscos

| Risco | Prob. | Impacto | Mitigação |
| --- | --- | --- | --- |
| Subestimar autenticação/segurança e permissões em PHP puro | Alta | Alto | Reservar tempo no cronograma; checklist de segurança por requisito |
| Escopo crescer (chat, gateway de pagamento, IA) | Alta | Alto | Este PRD como referência de "fora do escopo"; mudanças passam por revisão |
| Modelagem do banco mal planejada (contas, portes, permissões) | Média | Alto | Fechar o DER antes do desenvolvimento (Marco 4) |
| Limite por porte aplicado só na interface | Média | Alto | Validar no back-end e testar MEI/ME/EPP com requisições diretas |
| Consulta de CNPJ depender de serviço externo | Média | Médio | Validar localmente; consulta automática como evolução |
| Redução de porte deixar colaboradores acima do limite | Média | Médio | Bloquear a alteração e orientar o administrador a ajustar a equipe antes (RN23) |
| Cobrança fora do sistema gerar contas bloqueadas indevidamente | Média | Alto | Registrar plano/ativação manualmente e permitir ajuste pelo administrador do sistema |
| Vazamento de valores em respostas/relatórios | Média | Alto | Revisar todas as consultas e templates por perfil; teste dedicado |
| Dados de teste insuficientes | Média | Médio | Seed com contas 1–3 (demonstração) e 9001–9006 (painel), com negócios em todas as etapas |

---

## 16. Decisões tomadas

### 16.1 Decisões fechadas (revisões 1.1–1.3)

| ID | Questão | Decisão | Onde impacta |
| --- | --- | --- | --- |
| Q1 | O que acontece ao fim do trial de 14 dias? | O acesso à plataforma é **bloqueado** e passa a exigir a contratação do plano correspondente ao porte da empresa. | RN17, RF48, US12 |
| Q2 | Colaborador pode marcar negócio como ganho/perdido? | **Pode**, desde que o administrador libere a permissão específica de fechar negócio. | RN22, RF21, RF42, matriz §12, US07 |
| Q3 | O porte pode ser alterado após o cadastro? | **Sim.** A alteração exige atualização de dados cadastrais e fiscais, emissão de notas fiscais e parâmetros de faturamento; o limite é recalculado e a mudança é bloqueada se houver colaboradores acima do novo teto. | RN23, RF50, `porte_historico`, US13 |
| Q4 | Exclusão de cliente com negócios vinculados | **Não é permitida.** O sistema bloqueia e informa o motivo. | RN24, RF27, US14 |
| Q5 | Convite pendente ocupa vaga? | **Sim, reserva a vaga.** A vaga é liberada se o convite expirar ou for cancelado. | RN21, RF41, RF51, US04 |
| Q6 | Colaborador vê a lista de clientes? | **Sim, somente leitura.** | Matriz §12, RF25 |
| Q7 | Política mínima de senha? | Mínimo **12 caracteres**, com pelo menos 1 maiúscula, 1 minúscula, 1 número e 1 caractere especial (exceto `"`, `'`, `\`, `<`, `>`). | RN26, RNF16, US01, US03 |
| Q8 | Limite de upload de documentos? | **5 MB por arquivo**; PDF, PNG, JPG e DOCX. | RN27, RF18 |
| Q9 | Colaborador vê relatórios? | **Somente operacionais:** negócios por etapa, tempo de resposta, novos leads e serviços. Sem valores nem totais financeiros. | RF53, matriz §12, US15 |
| Q10 | Como registrar a origem do negócio? | Lista fixa: **indicação, Instagram, WhatsApp, site, outro**. | RN28, RF13 |
| Q11 | Validade do convite e do código de e-mail? | **Convite: 48 horas** (vagas liberadas ao expirar); **código de e-mail: 30 minutos**, com limite diário de tentativas. | RN18, RN21, RF09, RF38, US04 |

> **Observação sobre Q1:** a contratação do plano após o trial existe como regra de negócio, mas o **checkout/cobrança/gateway de pagamento permanece fora do escopo** e **não será implementado** nesta entrega. A ativação do plano é registrada manualmente e o sistema apenas aplica o bloqueio.

### 16.2 Q5 — Convite pendente ocupa vaga? (confirmado)

**Decisão confirmada pelo grupo:** o convite pendente **reserva a vaga**; se o convite não for aceito e expirar (ou for cancelado), a vaga é liberada novamente.

**Cenário:** a conta é MEI (limite de 1 colaborador). O administrador convida a pessoa A, mas A ainda não aceitou o convite.

- Se o convite pendente **não** contar, o administrador consegue convidar B também. Se A e B aceitarem, a conta fica com 2 colaboradores e estoura o limite.
- Por isso a decisão adotada é: **o convite pendente reserva a vaga** enquanto estiver válido (48 horas). Ele deixa de reservar quando é aceito (vira colaborador ativo), expira ou é cancelado.

**Regra final:** o limite é verificado sobre `colaboradores ativos + convites pendentes válidos`. Assim o teto nunca é ultrapassado, mesmo com convites simultâneos.

---

## 17. Cronograma e marcos

| Marco | Entrega | Critério de conclusão |
| --- | --- | --- |
| 1 | Definição do projeto, persona e escopo | `PROJECT_DEFINITION.md` preenchido e PRD aprovado |
| 2 | Nome, identidade visual e Manual de Identidade Visual | Manual publicado no Figma |
| 3 | Protótipos das telas | 37 telas de alta fidelidade no Figma |
| 4 | Modelagem do banco e criação no MySQL | DER fechado + schema base e 18 migrations executáveis (21 tabelas + `schema_migrations`) |
| 5 | Autenticação, cadastro, confirmação, recuperação, trial e gestão de equipe | US01–US04, US12 e US13 aprovadas |
| 6 | CRUDs, funil e permissões | US05–US09 e US14 aprovadas |
| 7 | Painéis, relatórios, integração e testes | US10, US11 e US15 aprovadas |
| 8 | Entrega final e apresentação | Checklist de aceite completo |

---

## 18. Critérios de aceite globais (Definition of Done)

- [ ] Todos os RF marcados como **M** implementados;
- [ ] Cadastro em 3 etapas salvando responsável, empresa e porte;
- [ ] CNPJ validado (formato + dígitos verificadores);
- [ ] Confirmação de e-mail por código de 6 dígitos;
- [ ] Login funcional para administrador e colaborador;
- [ ] Recuperação de senha funcional;
- [ ] Senhas seguem a política de 12 caracteres (maiúscula, minúscula, número e especial);
- [ ] Área administrativa inacessível sem autenticação;
- [ ] Limite por porte funcionando (MEI 1, ME 9, EPP 49 em serviços);
- [ ] Administrador convida, remove e lista colaboradores;
- [ ] Convite pendente reserva vaga e impede estouro do limite;
- [ ] Colaborador cria e move negócios, sem ver valores;
- [ ] Edição, exclusão e fechamento bloqueados por padrão e liberáveis por colaborador;
- [ ] Funil com 6 etapas e movimentação de cards;
- [ ] Detalhe do negócio com as 6 abas;
- [ ] Upload limitado a 5 MB e aos formatos PDF, PNG, JPG e DOCX;
- [ ] CRUD de clientes e serviços (serviços restritos ao administrador);
- [ ] Exclusão de cliente com negócios vinculados bloqueada;
- [ ] Trial de 14 dias com bloqueio de acesso ao final e exigência de plano por porte;
- [ ] Alteração de porte com revalidação de dados e recálculo do limite;
- [ ] Landing page pública com apresentação, recursos, FAQ e CTA de cadastro/login;
- [ ] Painel e relatórios com contagem, conversão e faturamento por período;
- [ ] Agenda mensal derivada de tarefas, previsões de fechamento e execuções;
- [ ] Notificações de menção com marcação de leitura;
- [ ] “Lembrar de mim” com token revogável;
- [ ] Exclusão de conta (LGPD) com encerramento de acesso e purga por CLI;
- [ ] Relatórios do colaborador restritos a negócios abertos, ganhos, novos leads, tempo de resposta, serviços ativos e negócios por etapa;
- [ ] Convite válido por 48 horas e código de e-mail por 30 minutos;
- [ ] Dados isolados por conta;
- [ ] Models/DTOs/Enums tipados e Repositories como única porta de SQL (sem `SELECT *`, sem array de linha fora da borda);
- [ ] `Auth::user()` entrega `Usuario` e o colaborador recebe DTO sem chaves financeiras;
- [ ] Banco com integridade referencial;
- [ ] 22 páginas implementadas e navegáveis (10 de autenticação, 11 de produto/configurações e 1 landing);
- [ ] Interface consistente com o Manual de Identidade Visual.

---

## 19. Entregáveis

1. Sistema CRM web em PHP puro + MySQL, executável no XAMPP;
2. Banco versionado: `database/database.sql` (schema base), 18 migrations, seeds de demonstração e `database/README.md`;
3. Documentação: README, PRD, arquitetura, modelagem do banco, identidade visual e Design Guide (PDF);
4. Models, DTOs, Enums e Repositories implementados em `backend/Models`, `backend/DTO` e `backend/Repositories`;
5. Scripts de CLI em `bin/` (init-db, seed-demo, seed-files, expirar_trials, ativar_plano, purge-accounts);
6. Board (Trello) com marcos e issues rastreáveis;
7. Apresentação final.

---

## 20. Aprovação

| Papel | Nome | Assinatura |
| --- | --- | --- |
| Project Management Lead | Luis Felipe | |
| Back-end Lead | Kaique Ribeiro | |
| Front-end Lead | Leonardo Oliveira | |
| Design Lead | Luis Felipe / Kaique Ribeiro / Leonardo Oliveira | |
