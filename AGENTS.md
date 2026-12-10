# AGENTS.md — Blue Box

> Documento único de contexto do projeto, reunindo **PRD**, **TECH** e **TASKS**.
> Versão 1.0 · 09/12/2026 · Equipe Bkll · Senac — Sistemas para Internet — 2º semestre de 2026.
>
> **Repositório:** https://github.com/bkll-tsi/blueBox
> **Figma:** https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=712-2
> **Professor:** Eduardo Inocencio
> **Integrantes:** Luis Felipe, Kaique Ribeiro e Leonardo Oliveira

---

## Sumário

- [1. PRD — Produto](#1-prd--produto)
- [2. TECH — Especificação técnica](#2-tech--especificação-técnica)
- [3. TASKS — Plano de execução](#3-tasks--plano-de-execução)
- [4. Instruções para agentes](#4-instruções-para-agentes)
- [5. Referências](#5-referências)

---

## 1. PRD — Produto

### 1.1 Identificação

| Campo | Valor |
| --- | --- |
| Produto | **Blue Box** — CRM web para prestadores de serviço MEI, ME e EPP |
| Tipo | Aplicação web funcional + protótipo de alta fidelidade no Figma |
| Curso | Sistemas para Internet — Projeto Integrador |
| Instituição | Senac |
| Período | 2º semestre de 2026 |
| Professor | Eduardo Inocencio |
| Equipe | Luis Felipe (produto/design/gestão), Kaique Ribeiro (back-end/banco) e Leonardo Oliveira (front-end/interface) |
| Repositório | https://github.com/bkll-tsi/blueBox |
| Documento completo | `docs/PRD.md` (v2.0) |

### 1.2 Problema e proposta

O prestador de serviço de pequeno porte acumula vendas, execução e administração. Clientes, propostas, tarefas e faturamento ficam espalhados entre WhatsApp, planilhas, redes sociais e anotações. O resultado é follow-up esquecido, histórico perdido, pouca visão do funil e dificuldade de organizar a equipe.

O Blue Box centraliza a operação comercial em uma única aplicação: o painel responde “o que eu faço agora?”, o funil mostra onde cada negócio está travado e o detalhe concentra conversa, proposta, pessoas, documentos e histórico. A camada de inteligência transforma esse histórico em previsão, gargalo e motivos de perda.

**Proposta de valor:** transformar ferramentas soltas em um fluxo único e rastreável, no qual o prestador sabe, a qualquer momento, em que etapa está cada oportunidade, quanto ela vale, quem é o responsável e o que está pendente.

### 1.3 Público e personas

- **Público-alvo:** prestadores de serviço formalizados como MEI, ME ou EPP, com time comercial pequeno, ticket alto e ciclo de venda de semanas.
- **Persona principal — administrador/titular:** cria a conta, informa CNPJ, segmento, ramo e porte; tem acesso completo à conta.
- **Persona secundária — colaborador:** convidado pelo administrador; cria e move negócios, mas só edita, exclui ou fecha com permissão explícita. Não visualiza valores financeiros.
- O cliente do prestador **não acessa** a aplicação; o sistema é de uso interno.

### 1.4 Escopo entregue

| Módulo | Recursos implementados |
| --- | --- |
| **Landing page** | Apresentação, recursos, FAQ e CTA de cadastro/login |
| **Cadastro e acesso** | 3 etapas (responsável; CNPJ, razão social, segmento, ramo, porte e cidade/UF; código de 6 dígitos), login, logout, “lembrar de mim”, recuperação/redefinição de senha e aceite de convite |
| **Trial e conta** | Trial de 14 dias após confirmação do e-mail; status/plano; alteração de porte com três revalidações e histórico; solicitação de exclusão (LGPD) |
| **Painel** | Atividades do dia, serviços em execução, concluídos no mês, faturamento, novos leads, inteligência comercial, ranking, motivos de perda e aprovações |
| **Funil e negócio** | 6 etapas, drag & drop, filtros, detalhe em modal com abas Resumo, WhatsApp, Proposta, Pessoas, Documentos e Histórico; tarefas, comentários, notificações e marcação de ganho/perdido |
| **Propostas** | Itens, quantidade, valor unitário, desconto, custo estimado, margem e fluxo de solicitação/aprovação/recusa |
| **Clientes** | CRUD, busca, filtros, paginação e bloqueio de exclusão de cliente com negócios vinculados |
| **Serviços** | Catálogo com CRUD restrito ao administrador; execuções com cliente, responsável, início, prazo, status, negócio de origem e observações |
| **Agenda** | Calendário mensal derivado de tarefas, previsões de fechamento e execuções, com filtro por responsável e detalhe do dia |
| **Relatórios** | Faturamento, conversão, previsão ponderada, negócios por etapa, evolução do funil, perdas por motivo e ranking; recortes mensal, trimestral, semestral, anual e personalizado |
| **Equipe** | Convites, cancelamento/reenvio, remoção, reativação, consumo de vagas e permissões de editar, excluir e fechar negócios |
| **Segurança** | CSRF, rate limiting, hash de senha, sessões versionadas, prepared statements, CSP, uploads protegidos e isolamento por conta |
| **Operação** | Scripts CLI de banco, seed, trial, ativação de plano e purga LGPD |

**Números da entrega:** 22 páginas implementadas (10 de autenticação, 11 de produto/configurações e 1 landing); 21 tabelas de domínio + `schema_migrations`; 18 migrations.

### 1.5 Fora do escopo

- Acesso do cliente do prestador à aplicação;
- múltiplos administradores por conta;
- chat/mensagens internas e integração automática com WhatsApp;
- checkout, cobrança ou assinatura integrada (ativação de plano manual);
- consulta automática de CNPJ em serviços externos;
- geração automática de proposta a partir do catálogo;
- aplicativo mobile nativo;
- API pública para terceiros;
- framework back-end, Composer ou npm;
- integração com IA;
- páginas completas de Termos de uso e Política de privacidade (o cadastro registra o aceite; os links são placeholders).

### 1.6 Requisitos funcionais

| Grupo | Requisitos |
| --- | --- |
| Cadastro e acesso | RF02 (cadastro 3 etapas), RF03 (CNPJ/e-mail únicos), RF05 (login), RF06 (logout), RF07 (recuperação por código), RF08 (trial), RF09 (reenvio), RF48 (bloqueio do trial) |
| Painel | RF10 (KPIs e inteligência), RF11 (visão sem valores para colaborador) |
| Funil e negócio | RF12–RF24 (quadro, criação/edição/exclusão, filtros, detalhe em 6 abas, tarefas, documentos, propostas, WhatsApp manual, ganho/perda e ocultação de valores) |
| Clientes | RF25–RF27 (CRUD, busca/filtros e bloqueio de exclusão) |
| Serviços | RF28–RF30 (catálogo, execuções e leitura pelo colaborador) |
| Relatórios | RF31–RF37 e RF53 (faturamento, conversão, previsão, ranking, perdas, gráficos, períodos, comparativo mensal e visão operacional) |
| Equipe | RF38–RF43 e RF51 (convites, status, remoção, limite, permissões e reserva de vaga) |
| Segurança | RF44–RF47 (rotas autenticadas, autorização, isolamento e hash) |
| Conta | RF49, RF50 e RF52 (status/plano, alteração de porte e ativação) |
| Complementares | RF54 (landing), RF55 (agenda), RF56 (notificações), RF57 (“lembrar de mim”), RF58 (LGPD), RF59 (reativação), RF60 (CSRF/rate limit/sessões/CSP) e RF61 (uploads protegidos) |

> Lista completa, com critérios de aceite e histórias de usuário: `docs/PRD.md`, seções 9 a 13.

### 1.7 Requisitos não funcionais

| ID | Requisito |
| --- | --- |
| RNF01 | PHP 8.2+ puro; HTML5, CSS3 próprio e JavaScript modular; sem Tailwind, Bootstrap, Composer ou npm |
| RNF02 | MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4), com FKs e migrations |
| RNF03 | Execução local em XAMPP (Apache + MySQL) |
| RNF04 | `password_hash`, prepared statements e escape de saída |
| RNF05 | Limites de equipe e permissões validados no servidor |
| RNF06 | Sessões autenticadas, regeneração de ID, idle timeout de 30 min e limite absoluto de 8 h |
| RNF07 | Página administrativa em até 2 s no ambiente local |
| RNF08 | Chrome, Firefox e Edge atuais em desktop |
| RNF09 | Layout responsivo, com foco em desktop ≥1280 px |
| RNF10 | Interface consistente com o Manual de Identidade Visual |
| RNF11 | Contraste, foco visível, labels e navegação por teclado |
| RNF12 | Coleta mínima, consentimento no cadastro e exclusão de conta (LGPD) |
| RNF13 | Separação entre front-end, back-end e banco; Models/DTOs/Repositories tipados |
| RNF14 | Histórico de alterações por negócio |
| RNF15 | Trial/plano verificados no servidor antes das rotas administrativas |
| RNF16 | Senha com 12–128 caracteres, maiúscula, minúscula, número e caractere especial |

### 1.8 Regras de negócio essenciais

1. Cada conta pertence a uma empresa e é criada por um administrador titular.
2. O porte define o limite de colaboradores: MEI 1; ME 9 (19 indústria); EPP 49 (99 indústria). O administrador não ocupa vaga.
3. Convite pendente reserva a vaga por 48 horas; ao expirar ou ser cancelado, a vaga é liberada.
4. O colaborador pode criar e mover negócios, mas só edita, exclui ou fecha com permissão explícita.
5. O valor do negócio é restrito ao administrador; valores de proposta dependem da permissão de edição.
6. O funil segue Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento.
7. Ganho exige etapa Fechamento e valor; perda exige motivo.
8. Cliente com negócios vinculados não pode ser excluído.
9. Relatórios de faturamento consideram negócios ganhos, data de fechamento e valor.
10. Os dados são isolados por conta; nenhum usuário acessa dados de outra empresa.
11. O trial de 14 dias começa após a confirmação do e-mail e bloqueia as rotas administrativas ao vencer.
12. A alteração de porte exige três revalidações (dados, fiscal e faturamento) e é bloqueada se a equipe exceder o novo limite.

> As 28 regras completas estão em `docs/PRD.md`, seção 7.

### 1.9 Critérios de aceite

- Cadastro em 3 etapas, CNPJ validado, código de 6 dígitos e trial de 14 dias;
- Login de administrador e colaborador, “lembrar de mim” e recuperação de senha;
- Limite de colaboradores por porte e reserva de vaga por convite;
- Permissões de editar, excluir e fechar negócios por colaborador;
- Funil com 6 etapas, drag & drop e detalhe em 6 abas;
- Ganho restrito a Fechamento com valor; perda com motivo;
- Proposta com itens, desconto, custo, margem e aprovação;
- Upload de até 5 MB e download autenticado;
- Agenda, notificações de menção e relatórios por período;
- Clientes e serviços com CRUD e regras de bloqueio;
- Porte com histórico, dados isolados por conta e integridade referencial;
- 22 páginas navegáveis e interface consistente com a identidade visual.

---

## 2. TECH — Especificação técnica

### 2.1 Stack

| Camada | Tecnologia |
| --- | --- |
| Back-end | PHP 8.2+ puro, `strict_types=1`, PDO MySQL, autoloader próprio |
| Front-end | HTML5, CSS3 próprio, JavaScript ES Modules, sem build |
| Banco | MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4 |
| Servidor | Apache (XAMPP), `mod_rewrite` + `.htaccess` |
| E-mail | Driver `log`, `mail()` ou SMTP |
| Fontes | Poppins, Roboto e Inter (WOFF2 local) |
| Ícones | 65 PNG + 3 SVGs em `frontend/assets/icons/` |
| Dependências | Sem Composer, npm, Tailwind, Bootstrap, CDN ou vendor |

### 2.2 Arquitetura

MVC em PHP puro com front controller, roteador próprio, middlewares nomeados e separação entre Controller, Service, Repository, Model/DTO e View.

```text
Usuário
  → Apache + .htaccess
  → index.php
  → backend/bootstrap.php
  → Router + Middlewares (session, auth, trial, csrf, rate, perm)
  → Controller
  → Service
  → Repository
  → MySQL (PDO)
  → View PHP + componentes
```

| Camada | Diretório | Responsabilidade |
| --- | --- | --- |
| Entrada | `index.php`, `backend/bootstrap.php`, `backend/routes.php` | Front controller, configuração, autoload e rotas |
| Core | `backend/Core/` | Router, Request, Response, Database (PDO singleton) e View |
| Middleware | `backend/Middleware/` | Sessão, autenticação, trial, CSRF, rate limit e permissão |
| Controllers | `backend/Controllers/` | Entrada HTTP e resposta HTML/JSON/redirect/download |
| Services | `backend/Services/` | Regras de negócio, validações, autorização e transações |
| Repositories | `backend/Repositories/` | Única camada com SQL; prepared statements e Models/DTOs |
| Models/DTOs | `backend/Models/`, `backend/DTO/` | Entidades `final readonly`, enums, invariantes e leitura por caso de uso |
| Views | `frontend/pages/`, `frontend/components/` | Páginas e componentes server-rendered |
| Assets | `frontend/assets/` | CSS, JS, fontes, ícones e imagens |

**Multi-tenancy:** praticamente todas as entidades de negócio carregam `conta_id`; as consultas são escopadas pela conta da sessão.

### 2.3 Estrutura de diretórios

```text
blueBox/
├── index.php
├── .htaccess
├── README.md
├── AGENTS.md
├── backend/
│   ├── bootstrap.php
│   ├── routes.php
│   ├── Config/
│   ├── Core/
│   ├── Controllers/
│   ├── DTO/
│   ├── Exceptions/
│   ├── Mail/
│   ├── Middleware/
│   ├── Models/
│   ├── Repositories/
│   ├── routes/
│   ├── Services/
│   ├── Support/
│   └── Validation/
├── frontend/
│   ├── assets/ (css, data, fonts, icons, images, js)
│   ├── components/ (auth, deal, landing, layout, settings, ui)
│   └── pages/ (app, auth, public, settings, admin)
├── database/
│   ├── database.sql
│   ├── migrations/ (18 migrations)
│   ├── seeds/
│   └── README.md
├── bin/
│   ├── init-db.php
│   ├── seed-demo.php
│   ├── seed-files.php
│   ├── expirar_trials.php
│   ├── ativar_plano.php
│   └── purge-accounts.php
├── docs/
└── storage/
```

### 2.4 Fluxo de uma requisição

1. Apache recebe a requisição e o `.htaccess` encaminha para `index.php`.
2. `index.php` carrega `backend/bootstrap.php` (configuração, autoload, timezone, headers e handler de exceções).
3. O Router encontra a rota e executa os middlewares (`session`, `auth`, `trial`, `csrf`, `rate:*`, `perm:*`).
4. O Controller chama o Service do caso de uso.
5. O Service valida entrada, aplica permissões/transações e chama Repositories.
6. O Repository executa SQL via PDO e devolve Models/DTOs.
7. O Controller renderiza uma View PHP ou responde JSON.
8. A View usa layouts/componentes para montar o HTML.

### 2.5 Modelo de dados

**21 tabelas de domínio + `schema_migrations`:**

`contas`, `usuarios`, `convites`, `confirmacao_email`, `recuperacao_senha`, `rate_limits`, `clientes`, `servicos`, `negocios`, `negocio_historico`, `negocio_comentarios`, `tarefas`, `documentos`, `propostas`, `interacoes`, `negocio_pessoas`, `execucoes_servico`, `motivos_perda`, `notificacoes`, `remember_tokens`, `porte_historico`.

Relações principais:

```text
CONTAS (1) ─── (N) USUARIOS
CONTAS (1) ─── (N) CLIENTES
CONTAS (1) ─── (N) SERVICOS
CONTAS (1) ─── (N) NEGOCIOS
USUARIOS (1) ─ (N) NEGOCIOS        [responsável]
NEGOCIOS (1) ─ (N) TAREFAS
NEGOCIOS (1) ─ (N) DOCUMENTOS
NEGOCIOS (1) ─ (N) PROPOSTAS
NEGOCIOS (1) ─ (N) NEGOCIO_PESSOAS
NEGOCIOS (1) ─ (0..1) EXECUCOES_SERVICO
```

Convenções: `BIGINT UNSIGNED` para PK/FK, `DECIMAL(12,2)` para dinheiro, `excluido_em` para soft delete, `conta_id` nas entidades de negócio e histórico imutável em `negocio_historico`.

### 2.6 Segurança

- Senhas com `password_hash` (bcrypt), nunca em texto puro;
- Sessões com regeneração de ID, `session_version`, idle timeout de 30 min e limite absoluto de 8 h;
- Tokens de convite e “lembrar de mim” armazenados apenas como hash;
- CSRF em formulários e requisições de escrita;
- Rate limiting por rota (login, cadastro, recuperação, upload etc.);
- Prepared statements em todas as consultas e escape de saída com `e()`;
- Headers `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options` e `Referrer-Policy`;
- Uploads em `storage/uploads/`, protegidos por `.htaccess` e servidos apenas por rota autenticada;
- Exclusão de conta com encerramento de acesso e purga de dados por CLI (LGPD).

### 2.7 Front-end e design system

- **Paleta:** 15 tokens em `frontend/assets/css/app.css` (navy `#07113E`, primary `#4E55B9`, heading `#192168`, muted `#6B7099`, bg `#F7F8FC`, surface `#FFFFFF`, border `#E6E8F2`, sky `#CBE2FE`, amber `#FCAE0D`, purple `#4B0090`, success `#16855B`, danger `#C0392B`, warning `#B7791F`, info `#2F6FEB`).
- **Tipografia:** Poppins na interface, Roboto nos títulos e Inter na landing.
- **Raios/sombras:** 8 px e 16 px; dois níveis de sombra.
- **Layout:** sidebar recolhível, conteúdo fluido, landing com container de 1248 px.
- **Componentes:** botões, campos, selects, cards, KPIs, tabelas, badges, abas, modais, menus, toasts, estados vazios e gráficos SVG.
- **JavaScript:** módulos nativos em `frontend/assets/js/modules/` (sidebar, funil, deal, propostas, agenda, relatórios, clientes, equipe etc.), sem bibliotecas.

### 2.8 Relatórios e cálculos

- Faturamento: soma dos negócios ganhos no período, pela `data_fechamento`;
- Conversão: ganhos / (ganhos + perdidos);
- Previsão ponderada: valor × probabilidade da etapa (10/25/40/60/80/90%);
- Ticket médio: faturamento / ganhos;
- Ciclo médio: dias entre criação e fechamento;
- Tempo de resposta: horas até o primeiro evento de etapa/interação;
- Ranking: faturamento, ganhos, conversão e ticket por responsável;
- Períodos: mês, trimestre, semestre, ano e personalizado.

### 2.9 Operação e comandos

```powershell
# Instalar/configurar
Copy-Item backend\Config\config.local.example.php backend\Config\config.local.php

# Banco
C:\xampp\php\php.exe bin\init-db.php --dry-run
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-demo

# Rotinas
C:\xampp\php\php.exe bin\expirar_trials.php
C:\xampp\php\php.exe bin\ativar_plano.php --email=rafael@aurora.test --plano=me
C:\xampp\php\php.exe bin\purge-accounts.php --dry-run
```

Acesso local: `http://localhost/blueBox/`.
Seed: `rafael@aurora.test`, `ana@aurora.test` e `bruno@aurora.test`, senha `BlueBox@2026!`.

### 2.10 Limitações conhecidas

- Sem suíte automatizada de testes; validação manual + scripts `--dry-run`;
- Upload sem antivírus (whitelist de extensão/MIME e download autenticado);
- Consulta de CNPJ apenas local (formato + dígitos);
- WhatsApp sem integração automática;
- Ativação de plano manual;
- Páginas completas de termos/privacidade não implementadas;
- Sem aplicativo mobile nativo.

---

## 3. TASKS — Plano de execução

### 3.1 Visão geral

O plano original tinha 23 tarefas independentes; a entrega final possui **27 tarefas** (TASK-02 a TASK-28), todas concluídas. A Etapa 0 (esqueleto técnico e contratos de domínio) é pré-requisito e não entra no board.

- **Estimativa de desenvolvimento:** 246 h.
- **Execução:** 30/11 a 09/12/2026.
- **Apresentação final:** 04/12/2026.
- **Divulgação no LinkedIn:** 07/12/2026.

### 3.2 Tarefas

| ID | Tarefa | Responsável | Est. | Status |
| --- | --- | --- | --- | --- |
| TASK-02 | Cadastro em 3 etapas e confirmação de e-mail | Kaique / Leonardo | 12 h | Concluída |
| TASK-03 | Login, logout e proteção de sessão | Leonardo / Kaique | 10 h | Concluída |
| TASK-04 | Recuperação e redefinição de senha | Kaique / Leonardo | 8 h | Concluída |
| TASK-05 | Aceite de convite de colaborador | Kaique | 10 h | Concluída |
| TASK-06 | Equipe: convites, vagas e permissões | Kaique / Leonardo | 14 h | Concluída |
| TASK-07 | Conta: dados, status e alteração de porte | Kaique / Leonardo | 10 h | Concluída |
| TASK-08 | Trial, planos e bloqueio de acesso | Kaique | 8 h | Concluída |
| TASK-09 | Clientes: CRUD, busca e bloqueio de exclusão | Leonardo / Kaique | 10 h | Concluída |
| TASK-10 | Catálogo de serviços | Leonardo / Kaique | 8 h | Concluída |
| TASK-11 | Funil: kanban, filtros e CRUD do negócio | Kaique / Leonardo | 16 h | Concluída |
| TASK-12 | Detalhe do negócio: shell, Resumo e Histórico | Leonardo / Kaique | 12 h | Concluída |
| TASK-13 | Tarefas e prazos do negócio | Leonardo | 8 h | Concluída |
| TASK-14 | Documentos: upload, download e exclusão | Kaique / Leonardo | 12 h | Concluída |
| TASK-15 | Proposta e condição de pagamento | Kaique / Leonardo | 6 h | Concluída |
| TASK-16 | Interações de WhatsApp (histórico manual) | Leonardo | 6 h | Concluída |
| TASK-17 | Pessoas do negócio | Leonardo | 6 h | Concluída |
| TASK-18 | Ganho, perda e geração de execução | Kaique | 10 h | Concluída |
| TASK-19 | Serviços em execução | Kaique / Leonardo | 8 h | Concluída |
| TASK-20 | Painel de gestão e KPIs | Leonardo / Kaique | 12 h | Concluída |
| TASK-21 | Relatórios, gráficos e ranking | Kaique / Leonardo | 16 h | Concluída |
| TASK-22 | Agenda mensal derivada | Leonardo / Kaique | 10 h | Concluída |
| TASK-23 | Seed de demonstração e arquivos | Kaique | 8 h | Concluída |
| TASK-24 | Exclusão de conta e purga LGPD | Kaique | 6 h | Concluída |
| TASK-25 | Lembrar de mim com token persistente | Kaique | 6 h | Concluída |
| TASK-26 | Ajustes visuais do cadastro e ramo | Leonardo | 6 h | Concluída |
| TASK-27 | Notificações de menção | Kaique / Leonardo | 6 h | Concluída |
| TASK-28 | URL de notificações no funil | Kaique | 2 h | Concluída |

### 3.3 Fases e marcos

| Fase | Período | Entrega |
| --- | --- | --- |
| Fase 0 — Descoberta e setup | 13/08–15/09/2026 | Equipe, repositório, proposta e Project Exchange |
| Fase 1 — Planejamento, design e base | 15/09–01/12/2026 | PRD, Figma, modelagem, TECH_SPEC, TASKS e esqueleto MVC |
| Fase 2 — Sprint 1: acesso e equipe | 30/11–04/12/2026 | Cadastro, login, recuperação, convite, equipe, conta, trial, LGPD e “lembrar de mim” |
| Fase 3 — Sprint 2: operação comercial | 02/12–03/12/2026 | Clientes, serviços, funil, detalhe, tarefas, documentos, propostas, WhatsApp, pessoas e ganho/perda |
| Fase 4 — Sprint 3: gestão e inteligência | 03/12–04/12/2026 | Painel, relatórios, agenda, seed e notificações |
| Fase 5 — Landing e estabilização | 04/12–06/12/2026 | Landing page, correções de UI, banco e configuração |
| Fase 6 — Documentação e entrega | 04/12–09/12/2026 | Apresentação (04/12), LinkedIn (07/12), README, PRD v2.0, escopo, Design Guide e licença |

**Marcos concluídos:** M1 definição/escopo; M2 identidade visual; M3 37 telas no Figma; M4 modelagem; M5 autenticação/trial/equipe; M6 CRUDs/funil/permissões; M7 painéis/relatórios; M8 apresentação final (04/12); M9 LinkedIn (07/12).

### 3.4 Definition of Done

Uma tarefa é considerada concluída quando:

- rotas protegidas por `session`/`auth`/`trial`/`csrf`/`perm` conforme a tarefa;
- regras de negócio aplicadas no servidor, não apenas na interface;
- consultas filtram `conta_id` e ignoram `excluido_em` quando aplicável;
- nenhum valor financeiro é enviado ao colaborador;
- entradas validadas, mensagens por campo e saída escapada com `e()`;
- estados de carregamento, vazio, erro e sucesso implementados;
- layout fiel aos tokens/componentes do design system;
- navegação por teclado, labels e foco visível;
- validação manual dos fluxos concluída;
- nenhum arquivo de outra tarefa alterado;
- checklist de segurança e documentação atualizados.

---

## 4. Instruções para agentes

Ao atuar neste repositório:

1. **Leia** `docs/PRD.md`, `docs/TECH_SPEC.md`, `docs/TASKS.md` e este `AGENTS.md` antes de alterar código.
2. **Preserve a arquitetura:** Controller → Service → Repository → PDO. SQL fica apenas em `backend/Repositories/`.
3. **Não introduza** Composer, npm, Tailwind, Bootstrap, CDN, framework back-end ou biblioteca JS.
4. **Toda alteração de banco** deve ser uma nova migration idempotente em `database/migrations/`; nunca altere migration já aplicada.
5. **Toda consulta/gravação de negócio** deve filtrar `conta_id` e respeitar as permissões de `PermissionService`.
6. **Colaborador nunca recebe valores financeiros** em HTML, JSON, sessão ou relatórios.
7. **Segurança:** prepared statements, escape de saída, CSRF nos POSTs, rate limiting, hash de senha e upload validado.
8. **Valores monetários** em centavos no PHP e `DECIMAL(12,2)` no MySQL; nunca `float`.
9. **Novas telas** seguem os tokens/componentes de `frontend/assets/css/` e o layout existente.
10. **Documentação:** atualize README/PRD/TASKS/AGENTS quando a mudança afetar escopo, arquitetura ou operação.
11. **Git:** trabalhe em branch e abra PR; não faça push direto na `main` sem autorização.
12. **Nunca comite** `config.local.php`, credenciais, dumps com dados reais ou uploads de usuários.
13. **Validação:** não há suíte automatizada; execute os fluxos manualmente e use `--dry-run` nos scripts de banco.
14. **Comandos úteis:** `php bin/init-db.php --dry-run`, `php bin/init-db.php --fresh --force --with-demo`, `php bin/expirar_trials.php`.

---

## 5. Referências

| Documento | Caminho |
| --- | --- |
| README | `README.md` |
| PRD v2.0 | `docs/PRD.md` |
| TECH SPEC v2.0 | `docs/TECH_SPEC.md` |
| Plano de tarefas v2.0 | `docs/TASKS.md` |
| Arquitetura | `docs/ARQUITETURA.md` |
| Modelagem do banco | `docs/MODELAGEM_BANCO.md` |
| Identidade visual | `docs/IDENTIDADE_VISUAL.md` |
| Design Guide v2 | `docs/DESIGN_GUIDE_BLUEBOX_v2.pdf` |
| Escopo do projeto | `docs/ESCOPO_DO_PROJETO.pdf` |
| Cronograma | `docs/CRONOGRAMA_DO_PROJETO.xlsx` |
| Banco | `database/README.md` |
| Figma | https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=712-2 |

---

> **Última revisão:** 09/12/2026 · Documento alinhado ao repositório remoto (`main`).
