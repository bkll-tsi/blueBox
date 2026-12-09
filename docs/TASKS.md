# Plano de Tarefas — Blue Box

> Desdobramento executável do `docs/TECH_SPEC.md` v2.0 (schema, rotas e regras) em **27 tarefas independentes**, uma por arquivo em `docs/tasks/` ou documentada no código/migrations.
> Cada tarefa pode ser iniciada, desenvolvida, validada, revisada e entregue **sem depender da conclusão de outra tarefa**. A base técnica comum é uma **pré-condição de ambiente** (Etapa 0), não uma tarefa do board.

| Campo | Valor |
| --- | --- |
| Produto | Blue Box — CRM para prestadores de serviço |
| Documento | Plano de tarefas (TASKS) |
| Versão | 2.0 (alinhada ao repositório remoto) |
| Data | 09/12/2026 |
| Fontes | `docs/TECH_SPEC.md` v2.0, `docs/PRD.md` v2.0, protótipos do Figma, `docs/tasks/00-CONTRATOS-DOMINIO.md` |
| Equipe | Bkll |
| Público | Desenvolvimento e avaliação da disciplina |

---

## 1. Para que serve

Este documento é o **índice de execução** do projeto. Ele responde:

- quais são as tarefas, o tamanho de cada uma e o que cada uma entrega;
- como as tarefas podem rodar em paralelo sem conflito de código;
- quais contratos são congelados e não podem ser alterados por uma tarefa isolada;
- como provar que uma tarefa está pronta (revisão, validação manual e aceite).

Cada arquivo em `docs/tasks/` contém **todo o contexto necessário** para executá-la: regras de negócio, modelo de dados usado, rotas, permissões, validações, telas e critérios de aceite. Nenhum arquivo manda “ver a TASK-XX” para entender o que fazer.

---

## 2. Como o plano garante independência

O projeto é uma aplicação em camadas, então independência não significa “não usar banco” nem “não registrar rota”. Significa que **nenhuma tarefa consome código produzido por outra**. Isso é garantido por seis regras:

| Regra | O que determina |
| --- | --- |
| **R1 — Contratos congelados** | Router, PDO, View, middlewares, helpers, componentes de UI, layout, `PermissionService`, `SeatService`, `History`, `ContaScope`, models/DTOs compartilhados e repositórios de domínio existem na Etapa 0/0.1 e têm assinatura fixa (Anexo A e catálogo `00-CONTRATOS-DOMINIO.md`). Toda tarefa conversa com eles, nunca com o código de outra tarefa. |
| **R2 — Rotas em arquivo próprio** | Cada tarefa registra suas rotas em `backend/routes/<slug>.php`. O carregador da base inclui todos os arquivos da pasta. Duas tarefas nunca editam o mesmo mapa de rotas. |
| **R3 — Propriedade exclusiva de arquivos** | Cada tarefa lista os arquivos que cria e pode alterar. É proibido editar arquivo de outra tarefa. Precisa de mudança em contrato compartilhado? Abre issue `contrato:` e o tech lead ajusta a base. |
| **R4 — Extensão por partial** | Pontos de composição (abas do negócio, seção de exclusão da conta, ações de ganho/perda) usam `is_file()` + include. A tarefa dona do encaixe não conhece a tarefa que o preenche; se o partial não existir, a tela mostra estado vazio. |
| **R5 — Dados próprios** | Cada tarefa usa dados criados por ela ou dados já existentes no banco. Nenhuma tarefa depende do seed de demonstração (TASK-23) ou de dados criados por outra tarefa. |
| **R6 — Contexto embutido** | O arquivo da tarefa reproduz as tabelas, enums, mensagens e regras que ela usa. O TECH_SPEC é a referência canônica, mas a tarefa é autoexplicativa. |

### 2.1 O que “independente” não significa

- **Não significa que a tela funciona sem banco.** Todas usam o schema único da Etapa 0.
- **Não significa entregar sem integração.** A tela de Funil mostra negócios criados por qualquer usuário; isso é dado, não código de outra tarefa.
- **Não significa ordem livre para a demonstração.** A ordem sugerida (§7) existe para a apresentação fazer sentido, mas nenhuma tarefa fica bloqueada esperando outra.

### 2.2 Verificação da regra

Se você apagar todas as tarefas do repositório e mantiver apenas a Etapa 0 + a sua tarefa, ela continua:

1. registrando rotas e subindo no XAMPP;
2. renderizando a tela com estado vazio;
3. funcionando com dados próprios, sem depender do seed ou de outra tarefa;
4. sem `require` de arquivo de outra tarefa.

Se algum item falhar, a tarefa está acoplada: corrija ou mova o contrato para a base.

---

## 3. Pré-requisito único — Etapa 0 (fora do board)

A Etapa 0 é o **esqueleto técnico** derivado do TECH_SPEC §5, §6.3, §8.5, §9.2–§9.8. É executada uma vez pelo tech lead com o front-end lead, antes ou em paralelo às tarefas, e **não é contada como tarefa** porque não entrega funcionalidade de negócio: ela entrega contratos.

| # | Entrega da Etapa 0 | Referência |
| --- | --- | --- |
| 1 | `index.php`, `.htaccess`, `backend/bootstrap.php`, autoload e tratamento global de erros | TECH_SPEC §5.5, §5.7, §9.7 |
| 2 | `Core/`: `Router`, `Request`, `Response`, `View`, `Database` (PDO singleton), `Container` | §5.2–§5.4 |
| 3 | `Config/`: `app.php`, `database.php`, `config.local.example.php` e `.gitignore` do `config.local.php` | §5.6 |
| 4 | `Support/`: `helpers.php` (`e`, `csrf_field`, `money`, `date_br`, `old`, `url`), `Enums`, `Money`, `Cnpj`, `Str`, `Logger`, `Flash`, `Chart`, `History`, `ContaScope`, `DealPresenter` | §7.9, §7.10, §9.2 |
| 5 | `Validation/`: `Validator`, `CnpjValidator`, `PasswordValidator`, `EmailValidator`, `UploadValidator` | §11 |
| 6 | `Middleware/`: `Session`, `Auth`, `Trial`, `Csrf`, `Permission`, `RateLimit` + aliases do router | §7.3, §9.3, §9.4, §9.6 |
| 7 | `Services/PermissionService`, `Services/SeatService` e exceções de domínio (`SeatLimitException`, `DomainException`, `NotFoundException`) | §7.5, §9.8, §9.10 |
| 8 | `Mail/MailService` com driver `log` e templates vazios | §7.7 |
| 9 | Layout (`head`, `header`, `sidebar`, `footer`, `flash`), **app shell autenticado** e componentes `ui/*` | §6.3, §6.4 |
| 10 | `frontend/assets/`: CSS próprio (`app.css` + CSS por página), fontes locais, 65 PNG + 3 SVGs, `app.js` + módulos base (`sidebar`, `modal-form`, `forms`, `toast`, `cnpj`, `charts`) | §4, §6.2, §6.7 |
| 11 | `database/database.sql` com schema completo (sem seed), importado no MySQL | §8.5 |

> O seed de demonstração **não** faz parte da Etapa 0 nem do `database.sql`: é a TASK-23, em `database/seeds/seed-demo.sql`.

**Critério de saída da Etapa 0:** `/login` responde 200 com layout, `/painel` sem sessão responde 302, e uma rota de exemplo grava e lê um registro com `conta_id` da sessão.

> Enquanto a Etapa 0 não estiver pronta, cada tarefa pode ser desenvolvida contra os contratos do Anexo A usando stubs locais. A entrega só é aceita quando roda sobre a base real.

### 3.1 Etapa 0.1 — Contratos de domínio

Executada pelo tech lead **antes das ondas 3–5** (e já aplicada para `Usuario`/`Conta`):

1. `backend/Models/` com entidades `readonly`, `fromRow()`/`toArray()` e enums (`Papel`, `StatusUsuario`, `StatusConta`);
2. `backend/DTO/` com `LoginResult` e os DTOs por papel (`SeatUsage`, `TeamMember`, `NegocioOperacional`, `DealDetail`, `DashboardData`, `ReportData`, `AgendaEvento`, `AccountDeletionSummary`);
3. `backend/Repositories/` como única porta SQL: `ContaRepository`, `UsuarioRepository` e os repositórios do catálogo;
4. `Auth::user(): ?Usuario`, `Auth::conta(): ?Conta`, `Auth::requireUser(): Usuario`;
5. catálogo [`docs/tasks/00-CONTRATOS-DOMINIO.md`](tasks/00-CONTRATOS-DOMINIO.md) como referência de assinaturas.

**Critério de saída da Etapa 0.1:** login e cadastro rodando com `Usuario`/`Conta` (sem array de linha fora dos repositórios) e nenhum `SELECT *` em consulta de domínio.

### 3.2 Etapa 0.2 — Shell autenticado e painel mínimo (concluída em 01/12/2026)

A Etapa 0 previa o layout, mas ele não existia além do layout público. Sem app shell, o login não tinha para onde ir e nenhuma tela de 09–19 podia ser usada por uma pessoa. Esta etapa fecha esse buraco e antecipa **apenas a casca** do painel — os KPIs continuam na TASK-20.

| # | Entrega | Arquivos |
| --- | --- | --- |
| 1 | Layout autenticado com header, sidebar, main e flash (menu e header conforme frames `01` e `01b` do Figma) | `frontend/components/layout/app.php`, `header.php`, `sidebar.php` |
| 2 | Componentes base de ícone, estado vazio e card de KPI | `frontend/components/ui/icon.php`, `empty-state.php`, `kpi-card.php` |
| 3 | Navegação com disponibilidade por módulo (item “em breve” até a tarefa registrar a rota) | `backend/Support/Navigation.php` |
| 4 | JS do shell: recolher/expandir, offcanvas e `localStorage` | `frontend/assets/js/app.js`, `modules/sidebar.js` |
| 5 | Estilos do shell (sidebar 220 px, recolhida oculta, header 65 px, responsivo) | `frontend/assets/css/app.css` |
| 6 | Painel mínimo: saudação, trial, atalhos, primeiros passos e estados vazios | `backend/routes/dashboard.php`, `frontend/pages/app/painel.php` |
| 7 | Rotas provisórias movidas para os arquivos das tarefas donas | `backend/routes/trial.php`; `backend/routes/app.php` sem rotas de domínio |

**Critério de saída:** login leva a `/painel` com o shell navegável; sidebar mostra os módulos como “em breve”; `/painel` sem sessão responde 302; o colaborador não vê configurações; a TASK-20 encontra a página e a rota prontas para evoluir.

> Roteiro de validação: [`docs/ROTEIRO_USO_REAL.md`](ROTEIRO_USO_REAL.md).

---

## 4. Painel de tarefas

### 4.1 Trilha A — Aquisição e acesso

| ID | Tarefa | Compl. | Est. | Rotas principais | Requisitos |
| --- | --- | --- | --- | --- | --- |
| [TASK-02](tasks/TASK-02-cadastro.md) | Cadastro em 3 etapas e confirmação de e-mail | G | 12 h | `/cadastro/*` | RF02, RF03, RF08, RF09 |
| [TASK-03](tasks/TASK-03-login-sessao.md) | Login, logout e proteção de sessão | M | 10 h | `/login`, `POST /logout` | RF05, RF06, RF44, RNF06 |
| [TASK-04](tasks/TASK-04-recuperacao-senha.md) | Recuperação e redefinição de senha | M | 8 h | `/recuperar-senha`, `/redefinir-senha` | RF07 |
| [TASK-05](tasks/TASK-05-convite-aceite.md) | Aceite de convite de colaborador | M | 10 h | `GET/POST /convite/{token}` | RF38, RF51 |
| [TASK-06](tasks/TASK-06-equipe-permissoes.md) | Equipe: convites, vagas e permissões | G | 14 h | `/configuracoes/equipe*` | RF39–RF43, RF45, RF51 |
| [TASK-07](tasks/TASK-07-conta-porte.md) | Conta: dados, status e alteração de porte | M | 10 h | `/configuracoes/conta*` | RF49, RF50, RF52 |
| [TASK-08](tasks/TASK-08-trial-planos.md) | Trial, planos e bloqueio de acesso | M | 8 h | `/trial-expirado`, scripts CLI | RF48, RF52, RNF15 |
| [TASK-24](tasks/TASK-24-exclusao-conta-lgpd.md) | Exclusão de conta e purga de dados | P | 6 h | `POST /configuracoes/conta/excluir` | RNF12, D-24, I18 (§8.4) |
| TASK-25 | Lembrar de mim com token persistente | P | 6 h | `POST /login`, `POST /logout` | RF57 |
| TASK-26 | Ajustes visuais do cadastro e ramo de atividade | P | 6 h | `/cadastro/*` | RF02 |

### 4.2 Trilha B — Operação comercial

| ID | Tarefa | Compl. | Est. | Rotas principais | Requisitos |
| --- | --- | --- | --- | --- | --- |
| [TASK-09](tasks/TASK-09-clientes.md) | Clientes: CRUD, busca e bloqueio de exclusão | M | 10 h | `/clientes*` | RF25–RF27 |
| [TASK-10](tasks/TASK-10-catalogo-servicos.md) | Catálogo de serviços | M | 8 h | `/servicos*` | RF28, RF30 |
| [TASK-11](tasks/TASK-11-funil.md) | Funil: kanban, filtros e CRUD do negócio | G | 16 h | `/funil`, `POST /funil/negocios*` | RF12–RF15, RF22–RF24 |
| [TASK-12](tasks/TASK-12-detalhe-negocio.md) | Detalhe do negócio: shell, Resumo e Histórico | G | 12 h | `GET /funil/negocios/{id}*` | RF16, RN13 |
| [TASK-13](tasks/TASK-13-tarefas.md) | Tarefas e prazos do negócio | M | 8 h | `.../tarefas*` | RF17 |
| [TASK-14](tasks/TASK-14-documentos.md) | Documentos: upload, download e exclusão | G | 12 h | `.../documentos*` | RF18 |
| [TASK-15](tasks/TASK-15-propostas.md) | Proposta e condição de pagamento | P | 6 h | `.../propostas*` | RF19 |
| [TASK-16](tasks/TASK-16-interacoes-whatsapp.md) | Interações de WhatsApp (histórico manual) | P | 6 h | `.../interacoes*` | RF20 |
| [TASK-17](tasks/TASK-17-pessoas.md) | Pessoas do negócio | P | 6 h | `.../pessoas*` | RF16 |
| [TASK-18](tasks/TASK-18-ganho-perda-execucao.md) | Ganho, perda e geração de execução | M | 10 h | `.../ganho`, `.../perdido` | RF21, RN22 |
| [TASK-19](tasks/TASK-19-servicos-execucao.md) | Serviços em execução | M | 8 h | `/servicos/execucao*` | RF29 |

### 4.3 Trilha C — Gestão e inteligência

| ID | Tarefa | Compl. | Est. | Rotas principais | Requisitos |
| --- | --- | --- | --- | --- | --- |
| [TASK-20](tasks/TASK-20-painel.md) | Painel de gestão e KPIs | G | 12 h | `GET /painel` | RF10, RF11 |
| [TASK-21](tasks/TASK-21-relatorios.md) | Relatórios, gráficos e ranking | G | 16 h | `/relatorios`, `/relatorios/dados` | RF31–RF37, RF53 |
| [TASK-22](tasks/TASK-22-agenda.md) | Agenda mensal derivada | M | 10 h | `/agenda`, `/agenda/dados` | RF55 |
| [TASK-23](tasks/TASK-23-seed-demonstracao.md) | Seed de demonstração e arquivos | P | 8 h | scripts SQL/PHP | A20 (aceite) |
| TASK-27 | Notificações de menção em comentários | M | 6 h | `/notificacoes/ler` | RF56 |
| TASK-28 | URL de notificações no funil | P | 2 h | `/funil/negocios/{id}?modal=1` | RF56 |

> **Total estimado:** 246 h de desenvolvimento, sem contar revisão, documentação e apresentação.
>
> **Status em 09/12/2026:** todas as tarefas 02–28 estão concluídas e integradas ao repositório remoto.

### 4.4 Critério de “complexidade”

| Sigla | Significado | Sinal |
| --- | --- | --- |
| **P** | Pequena | 1 tela, 1–3 rotas, sem transação |
| **M** | Média | 1 domínio, transação ou upload, 4–8 rotas |
| **G** | Grande | múltiplas regras/agregações, 2+ telas ou integração de arquivos |

---

## 5. Propriedade de arquivos

Nenhuma tarefa pode alterar arquivos de outra. Para isso valem as convenções abaixo.

| Tipo de arquivo | Convenção | Exemplo |
| --- | --- | --- |
| Rotas | um arquivo por tarefa em `backend/routes/` | `backend/routes/funnel.php` |
| Controllers/Services/Repositories | nome próprio do domínio, sem controller “genérico” | `DealWriteController`, `DealService` |
| Páginas | um arquivo por tela em `frontend/pages/` | `frontend/pages/app/funil.php` |
| Partials de aba | `frontend/components/deal/tabs/{aba}.php` | `tabs/documentos.php` |
| Partials de seção | `frontend/components/{area}/{secao}.php` | `settings/account-deletion.php` |
| JS | módulo próprio em `frontend/assets/js/modules/` importado **pela própria página** | `funnel.js` |
| Migração extra | `database/migrations/{task}-*.sql`, idempotente | `task-14-idx-documentos.sql` |
| Seed | `database/seeds/{nome}.sql`, só dados, nunca schema | `seed-demo.sql` |

**Arquivos compartilhados proibidos de edição por tarefa:** `index.php`, `.htaccess`, `backend/bootstrap.php`, `backend/routes.php`, `backend/Core/*`, `backend/Config/*`, `backend/Middleware/*`, `backend/Support/*`, `backend/Models/Conta.php`, `backend/Models/Usuario.php`, `backend/Models/Enums/*`, `backend/DTO/LoginResult.php`, `backend/Repositories/ContaRepository.php`, `backend/Repositories/UsuarioRepository.php`, `backend/Services/PermissionService.php`, `backend/Services/SeatService.php`, `backend/Mail/*`, `frontend/components/layout/*`, `frontend/components/ui/*`, `frontend/assets/css/app.css`, `frontend/assets/js/app.js`, `database/database.sql`.

> Models/DTOs/repositórios compartilhados são contratos da base. Se a task precisar de um campo/método novo neles, abre issue `contrato: <motivo>`. As demais entidades listadas no catálogo são criadas uma única vez pela task dona e passam a ser consumidas como contrato congelado.

> Precisa mudar um desses? Abra uma issue `contrato: <motivo>` e o tech lead aplica na base em uma branch separada. Isso evita que duas tarefas em paralelo quebrem uma à outra.

---

## 6. Convenções de trabalho

### 6.1 Branch, commit e PR

```text
feat/task-11-funil
fix/task-14-upload-mime
docs/task-20-painel
```

- Commit no padrão Conventional Commits (`feat:`, `fix:`, `docs:`), com o ID da tarefa na mensagem: `feat(task-11): mover card por drag and drop`.
- Um PR por tarefa, título `TASK-11 — Funil de vendas`.
- PR precisa de **1 revisor** que não seja o autor e da checklist do Anexo C preenchida.
- Não fazer merge com falha de validação, `var_dump`, credencial ou arquivo de outra tarefa alterado.

### 6.2 Rotas e middlewares

```php
// backend/routes/funnel.php
$router->get('/funil', [FunnelController::class, 'index'], ['session', 'auth', 'trial']);
$router->post('/funil/negocios', [DealWriteController::class, 'store'], ['session', 'auth', 'trial', 'csrf', 'perm:negocio.criar']);
```

- Aliases disponíveis: `session`, `auth`, `trial`, `csrf`, `perm:<acao>`, `rate:<chave>`.
- `GET` nunca altera estado; ação destrutiva é sempre `POST`.
- Resposta HTML segue PRG (`302` + flash). Resposta AJAX segue o envelope JSON do TECH_SPEC §7.2.

### 6.3 Documentação da tarefa

Ao concluir, atualize **apenas** o seu arquivo em `docs/tasks/` na seção “Status da execução” (checklist final, data, autor e desvios). O `TASKS.md` é atualizado pelo tech lead no fechamento da onda.

---

## 7. Ondas sugeridas (não são dependências)

As ondas servem para organizar a demo e o review, não para bloquear início. Qualquer tarefa pode começar antes se houver revisor disponível.

| Onda | Objetivo da demo | Tarefas |
| --- | --- | --- |
| 0 | App shell e destino pós-login utilizáveis | Etapa 0.2 (fora do board) |
| 1 | Acesso e conta criada | 02, 03, 04, 26 |
| 2 | Equipe, limites e configurações | 05, 06, 07, 08, 24, 25 |
| 3 | Base comercial | 09, 10, 11, 12 |
| 4 | Detalhe do negócio completo | 13, 14, 15, 16, 17, 18, 19, 27, 28 |
| 5 | Gestão, dados e entrega | 20, 21, 22, 23 |

**Sugestão de paralelização por pessoa (3 devs):**

- Dev A (back-end): 02, 04, 08, 18, 24;
- Dev B (full-stack): 03, 05, 06, 09, 10, 19;
- Dev C (front-end/full-stack): 11, 12, 13, 20, 21;
- Tech lead: Etapa 0, 07, 14, 15, 16, 17, 22, 23 + revisões.

---

## 8. Rastreabilidade

### 8.1 Requisitos funcionais → tarefas

| RF | Tarefa(s) | RF | Tarefa(s) |
| --- | --- | --- | --- |
| RF02 | 02 | RF27 | 09 |
| RF03 | 02 | RF28 | 10 |
| RF04 | Fora do MVP (Could) — validar formato apenas (02) | RF29 | 19 |
| RF05 | 03 | RF30 | 10 |
| RF06 | 03 | RF31 | 21 |
| RF07 | 04 | RF32 | 21 |
| RF08 | 02, 08 | RF33 | 21 |
| RF09 | 02 | RF34 | 21 |
| RF10 | 20 | RF35 | 21 |
| RF11 | 20 | RF36 | 21 |
| RF12 | 11 | RF37 | 21 |
| RF13 | 11 | RF38 | 05, 06 |
| RF14 | 11 | RF39 | 06 |
| RF15 | 11 | RF40 | 06 |
| RF16 | 12, 17 | RF41 | 06 |
| RF17 | 13 | RF42 | 06 |
| RF18 | 14 | RF43 | 06 |
| RF19 | 15 | RF44 | 03 (+ base) |
| RF20 | 16 | RF45 | 06 (+ base) |
| RF21 | 18 | RF46 | 02–24 (base + regras de cada tarefa) |
| RF22 | 11 | RF47 | 02, 03 |
| RF23 | 11 | RF48 | 08 |
| RF24 | 11, 12, 20, 21 | RF49 | 07 |
| RF25 | 09 | RF50 | 07 |
| RF26 | 09 | RF51 | 05, 06 |
|  |  | RF52 | 08 |
| RF54 | Landing page (implementação posterior ao board) | RF53 | 21 |
| RF55 | 22 | RF58 | 24 |
| RF56 | 27, 28 | RF59 | 06 |
| RF57 | 25 | RF60 | base + 03 |
| RF61 | 14 |  |  |

> TASK-23 (aceite A20) e TASK-24 (RNF12/D-24) não mapeiam um RF do PRD; a rastreabilidade delas está nas decisões e nos requisitos não funcionais citados no cabeçalho de cada arquivo. A landing page (RF54) foi implementada após o board original.

### 8.2 Regras de negócio → tarefas

| RN | Tarefa(s) | RN | Tarefa(s) |
| --- | --- | --- | --- |
| RN01 | 02, 07 | RN15 | 11 |
| RN02 | 06, 07 (base `SeatService`) | RN16 | 10 |
| RN03 | 06 | RN17 | 02, 08 |
| RN04 | 06 | RN18 | 02 |
| RN05 | 06 | RN19 | 11, 12, 20, 21 |
| RN06 | 06 | RN20 | Todas |
| RN07 | 06 (matriz) | RN21 | 05, 06 |
| RN08 | 11 | RN22 | 18 |
| RN09 | 06, 11 | RN23 | 07 |
| RN10 | 06 (base `PermissionService`) | RN24 | 09 |
| RN11 | 11 | RN25 | 08 |
| RN12 | 11 | RN26 | 02, 04 |
| RN13 | 11, 12, 13–18 | RN27 | 14 |
| RN14 | 21 | RN28 | 11 |

### 8.3 Histórias de usuário → tarefas

| US | Tarefa(s) | US | Tarefa(s) |
| --- | --- | --- | --- |
| US01 | 02 | US09 | 09, 10 |
| US02 | 03 | US10 | 20, 21 |
| US03 | 04 | US11 | Todas (isolamento por conta) |
| US04 | 05, 06 | US12 | 08 |
| US05 | 11 | US13 | 07 |
| US06 | 11, 12, 20, 21 | US14 | 09 |
| US07 | 06, 11, 18 | US15 | 21 |
| US08 | 11, 12 |  |  |

---

## 9. Definition of Done (por tarefa)

Uma tarefa só entra em “Done” quando **todos** os itens estiverem marcados no PR:

- [ ] rotas registradas no arquivo da tarefa e protegidas por `session`/`auth`/`trial`/`csrf`/`perm` conforme a tabela da tarefa;
- [ ] regras de negócio aplicadas no servidor (não apenas na tela);
- [ ] consultas filtram `conta_id` da sessão e ignoram `excluido_em` quando aplicável;
- [ ] nenhum valor financeiro é enviado ao colaborador (quando a tela trata valores);
- [ ] entradas validadas e mensagens por campo conforme a tabela da tarefa;
- [ ] saída escapada com `e()`; nenhum `innerHTML` com dado de usuário;
- [ ] estados de carregamento, vazio, erro e sucesso implementados;
- [ ] layout fiel aos tokens e componentes do TECH_SPEC §6.4;
- [ ] navegação por teclado, labels e foco visível;
- [ ] validação manual dos fluxos da tarefa concluída (rotas, permissões, erros e estados);
- [ ] etapa correspondente do [`ROTEIRO_USO_REAL.md`](ROTEIRO_USO_REAL.md) executada no navegador e registrada no diário de uso;
- [ ] nenhum arquivo de outra tarefa alterado;
- [ ] checklist de segurança do Anexo C preenchido no PR.

---

## 10. Aceite final do projeto

Executado **após** todas as tarefas, pelo tech lead, como verificação de integração (não é tarefa do board):

- [ ] cadastro → confirmação → trial → convite → negócio → funil → relatório executável no XAMPP;
- [ ] limites MEI 1, ME 9/19, EPP 49/99 validados por requisição direta;
- [ ] trial expirado bloqueia rotas administrativas no servidor;
- [ ] colaborador sem valores em HTML, JSON e relatórios (inspeção de resposta);
- [ ] toda rota `{id}` valida o `conta_id` da sessão (sem IDOR cross-account);
- [ ] CSRF, upload, headers e rate limit conforme TECH_SPEC §9;
- [ ] `database/database.sql` + 18 migrations + seeds executam do zero via `bin/init-db.php`;
- [ ] 22 páginas implementadas e navegáveis, com estados vazios e paginação;
- [ ] acessibilidade e desempenho (< 2 s por página administrativa no XAMPP);
- [ ] documentação atualizada (`README`, `PRD`, `TECH_SPEC`, `TASKS` e tarefas).

---

## Anexo A — Contratos da base (Etapa 0)

Assinaturas que **não podem ser alteradas** por uma tarefa. Se precisar de algo novo, abra issue de contrato.

### A.1 Núcleo

| Contrato | Assinatura / comportamento |
| --- | --- |
| `Core\Router` | `get/post/put/delete(string $path, array $handler, array $middleware = [])`, `dispatch(string $method, string $path)`; `{id}` numérico |
| `Core\Request` | `input(string $k, $default = null)`, `query(string $k, $default = null)`, `file(string $k)`, `all()`, `wantsJson(): bool`, `ip(): string` |
| `Core\Response` | `html(string $body, int $status = 200)`, `json(array $data, int $status = 200)`, `redirect(string $path, int $status = 302)`, `download(string $path, string $name, string $mime)` |
| `Core\View` | `render(string $page, array $data = [], string $layout = 'app')`; layouts `app`, `public`, `auth`, `error` |
| `Core\Database` | `pdo(): PDO`; conexão com `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`, `utf8mb4` |
| `Auth` | `user(): ?Usuario`, `requireUser(): Usuario`, `id(): int`, `contaId(): int`, `conta(): ?Conta`, `isAdmin(): bool` |
| `ContaScope` | `negocio(int $id): Negocio`, `cliente`, `servico`, `tarefa`, `documento`, `proposta`, `pessoa`, `execucao`; lança 404 se for de outra conta ou estiver excluído |
| `DealPresenter` | `forAdmin(Negocio $negocio): NegocioOperacional`, `forColaborador(Negocio $negocio): NegocioOperacional` — nunca inclui `valor` para colaborador |
| `History` | `log(int $negocioId, string $tipo, string $descricao, array $dados = []): void` — usa o `conta_id`/`usuario_id` da sessão e **não** abre transação (o chamador é dono da transação) |
| `Authorization` | `PermissionService::can(Usuario $usuario, string $acao): bool`, `authorize(string $acao): void` (403) |
| `SeatService` | `limite(int $contaId): int`, `uso(int $contaId): SeatUsage`, `assertDisponivel(int $contaId): void` (409/`SeatLimitException`) |
| `Validator` | `validate(array $dados, array $regras): array` (erros por campo); regras: `required, min, max, email, regex, in, date, int, money, upload` |
| `Money` | `toCents(string|int|null $v): ?int`, `fromCents(int $c): string`, `format(int|string|null $v): string` |
| `Cnpj` | `validate(string $cnpj): bool`, `onlyDigits(string $v): string`, `format(string $cnpj): string` |
| `MailService` | `send(string $to, string $subject, string $template, array $data): bool` (driver `log`) |
| `Flash` | `success(string $msg)`, `error(string $msg)`, `get(): ?array` |
| `Logger` | `app(string $msg, array $ctx = [])`, `security(string $msg, array $ctx = [])` |
| `Chart` | `bar(array $data, array $opts): string`, `line(...)`, `donut(...)` — retorna SVG server-side |
| Helpers | `e()`, `old()`, `csrf_field()`, `csrf_token()`, `money()`, `date_br()`, `datetime_br()`, `url()`, `asset()` |

### A.2 Middlewares

| Alias | Efeito |
| --- | --- |
| `session` | inicia sessão segura, valida idle (30 min) e absoluto (8 h) |
| `auth` | recarrega `Usuario`/`Conta` do banco (`Auth::set(Usuario)`), valida status, e-mail confirmado e `session_version` |
| `trial` | bloqueia conta `bloqueado`/trial vencido, exceto whitelist (`/trial-expirado`, `/logout`) |
| `csrf` | valida `_csrf`/`X-CSRF-Token` em POST; falha 419 |
| `perm:<acao>` | chama `PermissionService::authorize()`; falha 403 |
| `rate:<chave>` | aplica o limite da tabela TECH_SPEC §9.6; falha 429 |

### A.3 Composição de telas

| Contrato | Como funciona |
| --- | --- |
| Layout | a página define `$pageTitle`, `$breadcrumb` e o HTML; o layout injeta header, sidebar e flash |
| Componentes `ui/*` | recebem variáveis documentadas no TECH_SPEC §6.4; não consultam banco |
| Abas do negócio | shell renderiza as 6 abas; abas diferentes de Resumo/Histórico são carregadas por `GET` do próprio módulo. Se o partial não existir, exibe estado vazio com CTA |
| Encaixes do detalhe | `#deal-tasks` (tarefas) e `#deal-actions` (ganho/perda) são preenchidos por partials/rotas opcionais; o shell do Resumo mostra estado vazio quando o módulo não existe |
| Seções de configuração | `frontend/components/settings/{secao}.php` incluído com `is_file()` |
| Scripts de página | a própria página declara `<script type="module" src="...">`; não editar `app.js` |

### A.4 Enums congelados

| Enum | Valores |
| --- | --- |
| `Etapa` | `prospeccao`, `qualificacao`, `envio_proposta`, `reuniao_agendada`, `negociacao`, `fechamento` |
| `Origem` | `indicacao`, `instagram`, `whatsapp`, `site`, `outro` |
| `StatusNegocio` | `aberto`, `ganho`, `perdido` |
| `Porte` | `MEI`, `ME`, `EPP` |
| `Ramo` | `servicos`, `industria` |
| `Papel` | `administrador`, `colaborador` |
| `StatusConta` | `trial`, `ativo`, `bloqueado`, `excluido` |
| `StatusExecucao` | `planejado`, `em_execucao`, `pausado`, `concluido`, `cancelado` |

### A.5 Valores fixos

| Item | Valor |
| --- | --- |
| Limites de colaboradores | MEI 1; ME 9 (serviços) / 19 (indústria); EPP 49 / 99 |
| Trial | 14 dias corridos a partir da confirmação do e-mail |
| Senha | 12–128, maiúscula + minúscula + número + especial, proibidos `"'\<>` |
| Upload | 5 MB; PDF, PNG, JPG, DOCX |
| Código de e-mail | 6 dígitos, 30 min, 5 reenvios/dia |
| Código de reset | 6 dígitos, 10 min, uso único, 5 tentativas |
| Convite | token opaco, 48 h |
| Fuso | `America/Sao_Paulo` |
| Probabilidades | 10/25/40/60/80/90% |
| Paginação | 20 itens (30 no histórico) |

### A.6 Models, DTOs e Repositórios

O catálogo completo (regras, assinaturas e matriz task → contrato) está em [`docs/tasks/00-CONTRATOS-DOMINIO.md`](tasks/00-CONTRATOS-DOMINIO.md). Resumo:

| Contrato | Assinatura / comportamento |
| --- | --- |
| `App\Models\Conta` | entidade readonly; `fromRow(array, int): self`, `toArray(): array`, `trialExpirado()`, `restrita()`, `isAtiva()` |
| `App\Models\Usuario` | entidade readonly; `fromRow(array): self`, `toArray(): array` (sem `senha_hash`), `senhaHash()`, `isAdmin()`, `estaAtivo()`, `emailConfirmado()`, `emailPendente()`, `podeAutenticar()`, `sessaoValida(int)`, `pode(string)` |
| `App\Models\Enums\Papel`, `StatusUsuario`, `StatusConta` | enums backed string; use `from()` na borda do repositório |
| `App\DTO\LoginResult` | retorno de `AuthService::attempt()`: `ok`, `usuario`, `destino`, `erro`, `codigo`, `retryAfter` |
| Entidades compartilhadas | `Convite`, `Cliente`, `Servico`, `Negocio`, `Tarefa`, `Documento`, `Proposta`, `Interacao`, `Pessoa`, `ExecucaoServico`, `RecuperacaoSenha`, `PorteHistorico` — contrato definido no catálogo |
| DTOs compartilhados | `SeatUsage`, `TeamMember`, `NegocioOperacional`, `DealDetail`, `DashboardData`, `ReportData`, `AgendaEvento`, `AccountDeletionSummary` |
| `App\Repositories\UsuarioRepository` | `findByEmail(string): ?Usuario`, `findById(int): ?Usuario`, `findForUpdate(int): ?Usuario`, `create(...): int`, `confirmarEmail(int)`, `touchLastAccess(int)`, `updatePasswordHash(int, string)`, `alterarSenha(int, string)`, `desativar(int)`, `invalidarSessoesDaConta(int)`, `emailExists(string)` |
| `App\Repositories\ContaRepository` | `find(int): ?Conta`, `findForUpdate(int): ?Conta`, `create(...): int`, `iniciarTrial(int, int)`, `cnpjExists(string)` |

Regras de contrato:

- repositório devolve **Entity/DTO**, nunca array de linha;
- `fromRow()` é o único ponto de mapeamento;
- `SELECT *` é proibido; colunas explícitas;
- repositório não abre/commita transação;
- `toArray()` é usado só na fronteira (sessão, JSON, view) e nunca expõe `senha_hash` ou valores ao colaborador.

---

## Anexo B — Template de arquivo de tarefa

Todo arquivo em `docs/tasks/` segue esta estrutura:

1. cabeçalho (ID, trilha, complexidade, estimativa, requisitos, rotas, arquivos proprietários);
2. objetivo;
3. contexto e regras (autossuficiente);
4. escopo (inclui / não inclui);
5. contratos consumidos;
6. dados usados;
7. rotas, permissões e respostas;
8. passo a passo;
9. validações e mensagens;
10. interface e acessibilidade;
11. segurança específica;
12. critérios de aceite;
13. validação manual;
14. independência;
15. status da execução.

---

## Anexo C — Checklist de revisão de PR

- [ ] a tarefa tocou somente os arquivos listados nela;
- [ ] rotas novas aparecem no arquivo de rotas da tarefa e têm middleware correto;
- [ ] toda consulta com variável usa prepared statement e `conta_id`;
- [ ] toda saída de dado do usuário passa por `e()`;
- [ ] nenhum segredo, senha, token ou valor financeiro em log;
- [ ] erros 422/403/404/409/419/429 tratados em HTML e JSON;
- [ ] validação manual dos fluxos da tarefa concluída;
- [ ] telas revisadas em 1280 px e por teclado;
- [ ] documentação da tarefa atualizada (status e desvios).
