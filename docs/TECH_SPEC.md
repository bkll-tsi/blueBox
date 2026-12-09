# TECH SPEC — Blue Box

> Especificação técnica do CRM **Blue Box**, derivada do `docs/PRD.md`, do `README.md` e dos protótipos do Figma.
> Este documento traduz requisitos de produto em arquitetura, modelo de dados, rotas, componentes, regras de segurança e cálculos.
> **Stack entregue:** HTML5, PHP 8.2+ puro, CSS próprio, JavaScript modular e MySQL, em XAMPP, sem Tailwind, Bootstrap, Composer, npm ou frameworks.
>
> **Nota de alinhamento v2.0 (09/12/2026):** este documento foi revisado contra o repositório remoto. Onde houver referência histórica a Tailwind/Bootstrap, 12 telas ou `database.sql` como schema completo, prevalecem as seções 3.3, 4, 6.2, 6.3, 8.5 e 13/15 atualizadas.

---

## 1. Controle do documento

| Campo | Valor |
| --- | --- |
| Produto | Blue Box |
| Documento | TECH SPEC (especificação técnica) |
| Versão | 2.0 (alinhada ao repositório remoto) |
| Data | 09/12/2026 |
| Status | Alinhado ao código entregue |
| Equipe | Bkll |
| Responsável técnico | Kaique Ribeiro (Back-end Lead) |
| Revisores | Luis Felipe (PM/Design), Leonardo Oliveira (Front-end) |
| Fontes | `docs/PRD.md` v2.0, `README.md`, código implementado e protótipos do Figma |
| Repositório | https://github.com/bkll-tsi/blueBox |
| Ambiente-alvo | XAMPP (Apache + MySQL) em Windows, execução local |
| Público do documento | Equipe de desenvolvimento e avaliação da disciplina |

### 1.1 Histórico de revisões

| Versão | Data | Autor | Alteração |
| --- | --- | --- | --- |
| 1.0 | 14/11/2026 | Equipe Bkll | Criação da especificação técnica a partir do PRD v1.3 e do Figma |
| 1.1 | 30/11/2026 | Equipe Bkll | Remoção da página pública e das páginas de termos/privacidade; escopo restrito às telas dos protótipos do Figma |
| 1.2 | 30/11/2026 | Equipe Bkll | Padronização de Models/entidades, DTOs, Enums e Repositories; catálogo de contratos compartilhados |
| 2.0 | 09/12/2026 | Equipe Bkll | Alinhamento ao repositório remoto: CSS próprio (sem Tailwind/Bootstrap), 22 páginas, 21 tabelas, migrations e landing page |

### 1.2 Escopo deste documento

**Inclui:**

- arquitetura e organização de pastas;
- stack, versões e restrições;
- design system extraído do Figma;
- modelo de dados completo e DDL de referência;
- rotas, controladores, serviços e middlewares;
- regras de negócio, permissões e isolamento por conta;
- segurança, uploads, e-mails e sessões;
- cálculos de painel e relatórios;
- validações, marcos e critérios de conclusão.

**Não inclui:**

- implementação de código nesta entrega;
- checkout, cobrança ou gateway de pagamento (fora do escopo do PRD);
- integração com WhatsApp, IA, Receita Federal ou login social;
- aplicativo mobile nativo;
- telas além das 22 páginas implementadas (10 de autenticação, 11 de produto/configurações e 1 landing).

### 1.3 Glossário

| Termo | Significado |
| --- | --- |
| **Conta** | Empresa/titular do CRM. Toda entidade de negócio carrega `conta_id`. |
| **Titular / Administrador** | Usuário que cria a conta e possui acesso completo. Não ocupa vaga de colaborador. |
| **Colaborador** | Usuário convidado, vinculado à conta, sem acesso a valores financeiros. |
| **Negócio** | Oportunidade do funil, com cliente, responsável, etapa, origem, previsão e valor (restrito ao administrador). |
| **Etapa** | Uma das seis colunas do funil: Prospecção, Qualificação, Envio de proposta, Reunião agendada, Negociação e Fechamento. |
| **Execução de serviço** | Registro criado quando um negócio é ganho; representa o serviço contratado em andamento. |
| **Trial** | Período de 14 dias sem cartão, iniciado na confirmação do e-mail do administrador. |
| **Vaga** | Capacidade de colaboradores definida pelo porte. Convite pendente válido reserva uma vaga. |
| **Soft delete** | Exclusão lógica (`excluido_em`), preservando histórico e integridade referencial. |

---

## 2. Referências e cobertura do Figma

### 2.1 Links de referência

| Referência | Link / nó | Uso |
| --- | --- | --- |
| PRD | `docs/PRD.md` | Fonte de verdade de escopo, regras e critérios de aceite |
| README | `README.md` | Visão de produto, stack e indicadores |
| Figma — protótipo principal | `https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=188-2300` | Painel, funil, detalhe do negócio e variações |
| Figma — agenda | `https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=273-5313` | Referência visual da Agenda (tela opcional) |
| Figma — login/cadastro | Página `0:1` do mesmo arquivo | Login, cadastro em 3 etapas, recuperação de senha, style guide |
| Manual de identidade | Nó `1:392` (styleGuide) | Cores, tipografia, botões e componentes visuais |

### 2.2 Nós do Figma usados na implementação

| Tela / componente | Nó(s) Figma | Observação |
| --- | --- | --- |
| Style guide / identidade | `1:392` | Cores, Poppins, botões e inputs |
| Login | `62:596` | Remover login social (fora do escopo) |
| Cadastro — etapa 1 | `24:272` | Ajustar senha mínima de 8 para 12 |
| Cadastro — etapa 2 | `347:346` | CNPJ, segmento, porte, cidade/UF |
| Cadastro — etapa 3 | `348:291` | Código de 6 dígitos, validade 30 min |
| Cadastro — sucesso | `350:234` | Confirmação de conta e trial |
| Recuperação — e-mail | `16:251` | Código de 6 dígitos |
| Recuperação — código | `16:294` | Validade 10 min (decisão técnica) |
| Recuperação — nova senha | `16:327` | Ajustar checklist para 12 caracteres |
| Recuperação — sucesso | `348:333` | Feedback de conclusão |
| Painel de gestão | `532:98` | KPIs, atividades, inteligência comercial |
| Painel — menu recolhido | `317:432` | Estado da sidebar |
| Funil de vendas | `313:810` | 6 etapas, cards, KPIs, filtros |
| Funil — menu recolhido | `317:817` | Estado da sidebar |
| Funil — só prioridades | `317:1304` | Filtro de risco/atraso |
| Funil — novo negócio | `317:1791` | Formulário/modal de criação |
| Funil — ganho | `318:2203` | Card/estado ganho |
| Funil — perdido | `318:2692` | Card/estado perdido |
| Funil — filtros abertos | `420:711` | Dropdown de filtros |
| Detalhe do negócio | `315:432` | Modal com 6 abas |
| Detalhe — WhatsApp | `318:588` | **Adaptar** para histórico manual, sem chat |
| Detalhe — Proposta | `318:744` | **Simplificar** conforme RF19 |
| Detalhe — Pessoas | `318:933` | CRUD de pessoas do negócio |
| Detalhe — Documentos | `318:1101` | Upload e listagem |
| Detalhe — Histórico | `318:1252` | Timeline de eventos |
| Detalhe — perdido | `318:1450` | Motivo de perda |
| Detalhe — motivo selecionado | `318:1578` | Confirmação de perda |
| Detalhe — anexar documento | `394:608` | Modal de upload |
| Detalhe — gerenciar motivos | `394:770` | Cadastro de motivos de perda |
| Detalhe — ganhar negócio | `395:233` | Regra: somente na etapa Fechamento |
| Detalhe — editar tarefa | `395:373` | Modal de tarefa |
| Detalhe — etapas (5 variações) | `318:3188`, `318:3309`, `318:3430`, `318:3551`, `318:3672` | Estado das etapas |
| Agenda | `273:5313` | Tela opcional (Could), sem valores |

### 2.3 Cobertura do Figma x telas do PRD

| # | Tela do PRD | Existe no Figma? | Estratégia |
| --- | --- | --- | --- |
| 1 | Login | Sim (`62:596`) | Adaptar; remover login social |
| 2 | Cadastro (3 etapas) | Sim (`24:272`, `347:346`, `348:291`) | Adaptar política de senha |
| 3 | Painel de gestão | Sim (`532:98`) | Implementar com dados reais |
| 4 | Funil de vendas | Sim (`313:810`) | Implementar DnD + seleção |
| 5 | Detalhe do negócio | Sim (`315:432` + abas) | Implementar 6 abas |
| 6 | Clientes | Sim (referência) | Adaptar para tabela com filtros e CRUD |
| 7 | Serviços em execução | Sim (referência) | Adaptar para tabela com status e prazos |
| 8 | Catálogo de serviços | Sim (referência) | Adaptar com CRUD restrito ao administrador |
| 9 | Relatórios | Sim (referência) | Adaptar com KPIs + gráficos SVG nativos |
| 10 | Configurações › Equipe | Sim (referência) | Adaptar com tabela + permissões |
| 11 | Configurações › Conta | Sim (referência) | Adaptar com formulário + card de plano |
| 12 | Bloqueio de trial | Sim (referência) | Adaptar card centralizado com plano por porte |
| 13 | Agenda (opcional) | Sim, referência conceitual (`273:5313`) | Implementar como tela **Could** derivada de tarefas/prazos |

> **Decisão de design:** as telas sem frame no Figma devem ser construídas exclusivamente com os tokens e componentes deste documento. A aprovação visual deve ocorrer antes da implementação para evitar retrabalho.

### 2.4 Limitações identificadas no Figma

1. As telas de Clientes, Serviços, Relatórios, Equipe e Conta existem como referência no Figma e foram implementadas com adaptações de escopo.
2. O Figma mostra **login social** (Google, LinkedIn, Facebook). Está **fora do escopo**; os botões devem ser removidos.
3. O Figma mostra **chat de WhatsApp** com envio de mensagens. O PRD determina **apenas histórico manual**. A aba deve ser uma timeline, sem campo de chat e sem integração.
4. O Figma mostra **proposta itemizada com custo/margem e aprovação**. A implementação entrega itens, quantidade, valor unitário, desconto, custo estimado, margem e fluxo de solicitação/aprovação/recusa.
5. O Figma exibe **status de documento** (“visualizada”, “aguardando assinatura”). O PRD exige apenas upload e metadados (RF18). Não haverá fluxo de assinatura.
6. O Figma exibe **“Resumo inteligente”** e **saúde do negócio**. Não há IA no escopo. Serão implementados como **resumo determinístico por regras** e **score calculado**, sem serviço externo.
7. O Figma usa a origem **“Google Ads”**, mas o PRD fixa a lista `indicação, Instagram, WhatsApp, site, outro`. A lista do PRD prevalece; “Google Ads” deve ser registrado como **Outro**.
8. O Figma indica senha mínima de **8 caracteres**; o PRD exige **12**. O PRD prevalece.
9. A **Agenda** integra as 22 páginas implementadas, derivada de tarefas, previsões e execuções, sem valores financeiros.
10. A **landing page pública** foi implementada no repositório. As páginas completas de **termos/privacidade** continuam fora do escopo; o aceite é registrado no cadastro (RF02, RNF12).

---

## 3. Objetivos técnicos, premissas e restrições

### 3.1 Objetivos técnicos

| ID | Objetivo | Critério técnico |
| --- | --- | --- |
| OT01 | Entregar o fluxo ponta a ponta | Cadastro → confirmação → trial → convite → negócio → funil → relatório, executável no XAMPP |
| OT02 | Garantir isolamento por conta | Toda consulta/gravação de negócio filtra `conta_id` da sessão |
| OT03 | Aplicar regras no servidor | Limites, permissões e visibilidade de valores validados em PHP, nunca só na UI |
| OT04 | Proteger dados sensíveis | Hash de senha, prepared statements, escape de saída, CSRF, upload validado |
| OT05 | Manter simplicidade didática | PHP puro, sem Composer, sem framework, sem biblioteca JS de terceiros |
| OT06 | Ser visualmente fiel ao Figma | Tokens, tipografia, componentes e layout extraídos do style guide |
| OT07 | Ser verificável | Regras isoladas em services e seed com contas MEI/ME/EPP |

### 3.2 Premissas

- O sistema é **single-tenant por conta**: cada usuário pertence a exatamente uma conta.
- O **cliente do prestador não acessa** a aplicação; não há portal do cliente.
- O **administrador é único** por conta (o PRD não prevê múltiplos titulares).
- O **trial** começa na confirmação do e-mail e dura 14 dias corridos.
- A **ativação do plano** é manual (phpMyAdmin ou script CLI), pois checkout está fora do escopo.
- O **e-mail** em ambiente local usa driver `log` (arquivo), com possibilidade de `mail()` se configurado.
- O **fuso horário** oficial é `America/Sao_Paulo`.
- O **valor monetário** é tratado em centavos no PHP e persistido como `DECIMAL(12,2)`.
- O sistema funciona **sem internet**: CSS próprio, fontes locais (Poppins, Roboto e Inter) e ícones são servidos pelo próprio projeto.

### 3.3 Restrições obrigatórias

| Restrição | Implementação |
| --- | --- |
| PHP puro | Sem Laravel, Symfony, CodeIgniter, Slim ou Composer |
| Sem plugins | Sem jQuery, DataTables, Chart.js, Select2, SweetAlert, FullCalendar, Alpine etc. |
| CSS próprio | Tokens e componentes em `frontend/assets/css/`; sem Tailwind, Bootstrap ou build de CSS |
| Componentes próprios | Cards, modais, abas, dropdowns, tabelas e gráficos SVG implementados no projeto |
| JavaScript puro | ES2020+, módulos nativos, `fetch`, `XMLHttpRequest` para upload, HTML5 Drag and Drop |
| MySQL | InnoDB, `utf8mb4`, FKs, prepared statements |
| XAMPP | Apache + MySQL; sem Docker; sem serviços externos obrigatórios |
| Desktop-first | Layout mínimo adequado a 1280 px; responsividade funcional abaixo disso |
| Sem CDN | Todos os assets servidos localmente |

> **Interpretação de “sem plugins”:** nenhuma biblioteca de componentes, framework CSS/JS adicional ou dependência de runtime é permitida. A implementação usa CSS e JavaScript próprios, sem Tailwind, Bootstrap, Node/npm ou build de front-end.

### 3.4 Fora do escopo técnico

- Checkout, gateway de pagamento, assinatura automática e nota fiscal.
- Integração com WhatsApp Business, e-mail marketing ou IA.
- Consulta automática de CNPJ na Receita (RF04 é **Could**; o MVP valida formato e dígitos).
- Login social (Google, LinkedIn, Facebook).
- Aplicativo mobile nativo.
- Exportação de relatórios em PDF/Excel.
- Assinatura digital de documentos.
- Chat interno ou mensagens em tempo real.
- Multi-tenant com usuário em várias contas.

---

## 4. Stack e versões

| Camada | Tecnologia | Versão mínima | Observação |
| --- | --- | --- | --- |
| Servidor web | Apache (XAMPP) | 2.4 | `mod_rewrite` habilitado |
| Linguagem | PHP | 8.2 | `strict_types=1`, PDO MySQL |
| Banco | MySQL | 8.0 | MariaDB 10.4+ compatível |
| Admin do banco | phpMyAdmin | XAMPP | Importação do `database.sql` |
| Marcação | HTML5 | — | Semântica, labels e ARIA |
| Estilo | CSS próprio | — | Tokens e componentes em `frontend/assets/css/` |
| Componentes | CSS + PHP | — | Sem Bootstrap ou framework de UI |
| Scripts | JavaScript | ES2020 | Módulos nativos, sem bibliotecas |
| Tipografia | Poppins, Roboto e Inter | — | WOFF2 local |
| Ícones | PNG + SVG | — | 65 PNG + 3 SVGs em `frontend/assets/icons/` |
| Gráficos | SVG gerado em PHP | — | Sem Chart.js |
| E-mail local | Driver `log` | — | `storage/logs/mail.log` |
| Versionamento | Git + GitHub | — | Branches por issue |
| Editor | VS Code | — | Padrões do repositório |

### 4.1 Estrutura de dependências

```text
Runtime:
  PHP 8.2 + PDO + mbstring + fileinfo + openssl + json + intl + zip
  MySQL 8 (MariaDB 10.4+)
  Apache 2.4

Front-end (arquivos locais):
  app.css + CSS por página
  app.js + módulos
  poppins-*.woff2, roboto-*.woff2, inter-var.woff2
  icons/ (65 PNG + 3 SVGs)

Desenvolvimento (não vai para produção):
  php (CLI para scripts de banco e seed)
  extensão curl (integrações HTTP)
```

---

## 5. Arquitetura

### 5.1 Visão geral

```text
┌──────────────────────────────────────────────────────────────────┐
│ Navegador (HTML + CSS próprio + JS modular)                      │
└───────────────┬──────────────────────────────────────────────────┘
                │ HTTP (GET/POST, fetch JSON)
┌───────────────▼──────────────────────────────────────────────────┐
│ Apache + .htaccess (rewrite para index.php)                      │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ Front Controller — index.php                                     │
│  • bootstrap/config/autoload                                     │
│  • Router → Middleware → Controller                              │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ Middlewares                                                      │
│  Session → Auth → Trial → CSRF → Permission → RateLimit          │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ Controllers (HTTP)                                              │
│  validam entrada, chamam services, devolvem HTML ou JSON         │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ Services (regra de negócio + transações)                         │
│  AuthService, ContaService, EquipeService, NegocioService, ...   │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ Repositories (SQL preparado, filtro obrigatório por conta_id)    │
└───────────────┬──────────────────────────────────────────────────┘
                │
┌───────────────▼──────────────────────────────────────────────────┐
│ MySQL (InnoDB, FKs, índices, utf8mb4)                            │
└──────────────────────────────────────────────────────────────────┘
```

### 5.2 Camadas e responsabilidades

| Camada | Pasta | Responsabilidade | Não pode |
| --- | --- | --- | --- |
| Front Controller | `index.php` | Inicializar app, despachar rota, tratar erro global | Conter regra de negócio |
| Router | `backend/Core/Router.php` | Mapear método + caminho para controller/ação | Acessar banco |
| Middleware | `backend/Middleware/` | Sessão, autenticação, trial, CSRF, permissão, rate limit | Renderizar tela de negócio |
| Controller | `backend/Controllers/` | Validar request, chamar service, escolher resposta | Montar SQL manualmente |
| Service | `backend/Services/` | Regras, cálculos, transações, autorização de domínio | Ecoar HTML |
| Repository | `backend/Repositories/` | SQL preparado e mapeamento de linhas → Entity/DTO | Decidir permissão de UI |
| Model/Entity | `backend/Models/` | Estruturas de dados tipadas (`readonly`), invariantes e `fromRow()` | Acessar banco |
| DTO | `backend/DTO/` | Transporte/leitura por caso de uso e papel | Acessar banco |
| Enum | `backend/Models/Enums/` | Valores fechados do domínio | Conter regra de infraestrutura |
| Validator | `backend/Validation/` | Regras de campo reutilizáveis | Acessar banco |
| View | `frontend/pages/`, `frontend/components/` | HTML semântico e escape | Consultar banco diretamente |
| Helper | `backend/Support/` | `e()`, dinheiro, datas, CSRF, URL, log | Conter regra de negócio complexa |
| Config | `backend/Config/` | Conexão, constantes, caminhos | Expor segredos no repositório |

### 5.3 Estrutura de diretórios proposta

```text
blueBox/
├── index.php                         # Front controller (único ponto de entrada)
├── .htaccess                         # Rewrite + headers + proteção
├── backend/
│   ├── bootstrap.php                 # Autoload, config, sessão, erros
│   ├── Config/
│   │   ├── app.php                   # Nome, URL base, fuso, trial, uploads
│   │   ├── database.php              # Credenciais lidas de config.local.php
│   │   └── config.local.example.php  # Modelo de credenciais (não versionar o real)
│   ├── Core/
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── View.php
│   │   ├── Database.php              # PDO singleton
│   │   └── Container.php             # Injeção simples de dependências
│   ├── Middleware/
│   │   ├── SessionMiddleware.php
│   │   ├── AuthMiddleware.php
│   │   ├── TrialMiddleware.php
│   │   ├── CsrfMiddleware.php
│   │   ├── PermissionMiddleware.php
│   │   └── RateLimitMiddleware.php
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── SignupController.php
│   │   ├── PasswordController.php
│   │   ├── InviteController.php
│   │   ├── DashboardController.php
│   │   ├── FunnelController.php
│   │   ├── DealController.php
│   │   ├── ClientController.php
│   │   ├── ServiceController.php
│   │   ├── ReportController.php
│   │   ├── TeamController.php
│   │   ├── AccountController.php
│   │   └── AgendaController.php
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── SignupService.php
│   │   ├── PasswordResetService.php
│   │   ├── EmailConfirmationService.php
│   │   ├── InviteService.php
│   │   ├── SeatService.php
│   │   ├── PermissionService.php
│   │   ├── TrialService.php
│   │   ├── AccountService.php
│   │   ├── ClientService.php
│   │   ├── ServiceCatalogService.php
│   │   ├── DealService.php
│   │   ├── DealHistoryService.php
│   │   ├── TaskService.php
│   │   ├── DocumentService.php
│   │   ├── ProposalService.php
│   │   ├── InteractionService.php
│   │   ├── PersonService.php
│   │   ├── ExecutionService.php
│   │   ├── DashboardService.php
│   │   ├── ReportService.php
│   │   └── AgendaService.php
│   ├── Repositories/
│   │   ├── ContaRepository.php
│   │   ├── UsuarioRepository.php
│   │   ├── ConviteRepository.php
│   │   ├── ClienteRepository.php
│   │   ├── ServicoRepository.php
│   │   ├── NegocioRepository.php
│   │   ├── HistoricoRepository.php
│   │   ├── TarefaRepository.php
│   │   ├── DocumentoRepository.php
│   │   ├── PropostaRepository.php
│   │   ├── InteracaoRepository.php
│   │   ├── PessoaRepository.php
│   │   ├── ExecucaoRepository.php
│   │   ├── PlanoRepository.php
│   │   └── AuditoriaRepository.php
│   ├── Models/
│   │   ├── Conta.php
│   │   ├── Usuario.php
│   │   ├── Negocio.php
│   │   ├── Cliente.php
│   │   ├── Enums/
│   │   │   ├── Papel.php
│   │   │   ├── StatusUsuario.php
│   │   │   └── StatusConta.php
│   │   └── ...
│   ├── DTO/
│   │   ├── LoginResult.php
│   │   ├── SeatUsage.php
│   │   ├── NegocioOperacional.php
│   │   └── ...
│   ├── Validation/
│   │   ├── Validator.php
│   │   ├── CnpjValidator.php
│   │   ├── PasswordValidator.php
│   │   ├── EmailValidator.php
│   │   └── UploadValidator.php
│   ├── Support/
│   │   ├── helpers.php                # e(), csrf_field(), money(), date_br()
│   │   ├── Enums.php                 # Etapa, Origem, Status, Porte...
│   │   ├── Logger.php
│   │   ├── Flash.php
│   │   ├── Money.php
│   │   ├── Cnpj.php
│   │   ├── Chart.php                 # SVG de barra/linha/donut
│   │   └── Str.php
│   ├── Mail/
│   │   ├── MailService.php
│   │   └── Templates/
│   │       ├── confirmacao-email.php
│   │       ├── recuperacao-senha.php
│   │       └── convite-colaborador.php
│   └── scripts/
│       ├── expirar_trials.php
│       ├── expirar_convites.php
│       └── ativar_plano.php
├── frontend/
│   ├── pages/
│   │   ├── auth/login.php
│   │   ├── auth/cadastro-1.php
│   │   ├── auth/cadastro-2.php
│   │   ├── auth/cadastro-3.php
│   │   ├── auth/cadastro-sucesso.php
│   │   ├── auth/recuperar-senha.php
│   │   ├── auth/redefinir-senha.php
│   │   ├── auth/convite.php
│   │   ├── app/painel.php
│   │   ├── app/funil.php
│   │   ├── app/clientes.php
│   │   ├── app/servicos-execucao.php
│   │   ├── app/servicos-catalogo.php
│   │   ├── app/relatorios.php
│   │   ├── app/agenda.php
│   │   ├── settings/equipe.php
│   │   ├── settings/conta.php
│   │   ├── app/trial-expirado.php
│   │   └── errors/403.php, 404.php, 419.php, 429.php, 500.php
│   ├── components/
│   │   ├── layout/head.php
│   │   ├── layout/header.php
│   │   ├── layout/sidebar.php
│   │   ├── layout/footer.php
│   │   ├── layout/flash.php
│   │   ├── ui/button.php
│   │   ├── ui/input.php
│   │   ├── ui/select.php
│   │   ├── ui/modal.php
│   │   ├── ui/badge.php
│   │   ├── ui/kpi-card.php
│   │   ├── ui/deal-card.php
│   │   ├── ui/empty-state.php
│   │   ├── ui/pagination.php
│   │   └── ui/chart.php
│   └── assets/
│       ├── css/
│       │   ├── bootstrap.min.css
│       │   ├── tailwind.css          # gerado e versionado
│       │   └── app.css
│       ├── js/
│       │   ├── app.js
│       │   ├── modules/
│       │   │   ├── sidebar.js
│       │   │   ├── modal-form.js
│       │   │   ├── funnel.js
│       │   │   ├── forms.js
│       │   │   ├── cnpj.js
│       │   │   ├── upload.js
│       │   │   ├── charts.js
│       │   │   ├── agenda.js
│       │   │   ├── filters.js
│       │   │   └── toast.js
│       │   └── vendor/
│       │       └── bootstrap.bundle.min.js
│       ├── fonts/
│       │   └── poppins-*.woff2
│       ├── icons/
│       │   └── sprite.svg
│       └── img/
│           ├── logo-blue-box.svg
│           └── mascote-blue-box.png
├── database/
│   ├── database.sql                  # DDL + seed de demonstração (§8.5 + §12.4)
│   └── migrations/                   # Evoluções futuras
├── bin/
│   ├── seed-files.php                # Cria os arquivos de demonstração
│   └── purge-accounts.php            # Purga contas após 30 dias
├── storage/
│   ├── uploads/{conta_id}/{negocio_id}/  # Fora do docroot efetivo
│   └── logs/                         # app-YYYY-MM-DD.log, mail.log, security.log
└── docs/
    ├── PRD.md
    ├── TECH_SPEC.md
    └── ...
```

### 5.4 Ciclo de vida de uma requisição

```text
1. Apache recebe a URL e o .htaccess reescreve para index.php.
2. index.php carrega backend/bootstrap.php:
   - define constantes de caminho e ambiente;
   - registra autoload;
   - configura fuso, erros e sessão;
   - carrega helpers.
3. Router encontra a rota (método + caminho).
4. Middlewares são executados em ordem:
   Session → Auth → Trial → CSRF → Permission → RateLimit.
5. Controller valida a entrada e chama o Service.
6. Service aplica regra de negócio e transação; usa Repositories.
7. Controller escolhe:
   - HTML: View::render($page, $data, $layout);
   - JSON: Response::json($data, $status).
8. Resposta é enviada com headers de segurança.
9. Erros são capturados pelo handler global e registrados em log.
```

### 5.5 Front controller e autoload

`index.php` (esboço):

```php
<?php
declare(strict_types=1);

require __DIR__ . '/backend/bootstrap.php';

use App\Core\Router;

$router = new Router();
require __DIR__ . '/backend/routes.php';

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);
```

Autoload sem Composer:

```php
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
```

### 5.6 Configuração e segredos

- `backend/Config/config.local.php` **não é versionado** (adicionar ao `.gitignore`).
- `config.local.example.php` documenta as chaves:

```php
<?php
return [
    'app' => [
        'env' => 'local',
        'debug' => true,
        'url' => 'http://localhost/blueBox',
        'timezone' => 'America/Sao_Paulo',
        'trial_days' => 14,
        'upload_max_bytes' => 5 * 1024 * 1024,
        'invite_hours' => 48,
        'email_code_minutes' => 30,
        'password_code_minutes' => 10,
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'bluebox',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'driver' => 'log', // log | mail
        'from' => 'no-reply@bluebox.local',
        'from_name' => 'Blue Box',
    ],
];
```

### 5.7 Tratamento de erros e logs

| Situação | HTTP | Comportamento |
| --- | --- | --- |
| Validação de formulário | 422 | Retorna a mesma tela com erros por campo e dados preenchidos |
| Não autenticado (HTML) | 302 | Redireciona para `/login` com `redirect_to` |
| Não autenticado (JSON) | 401 | `{ok:false, error:{code:"UNAUTHENTICATED"}}` |
| Sem permissão | 403 | Página 403 ou JSON `FORBIDDEN` |
| CSRF inválido/expirado | 419 | Página 419 ou JSON `CSRF_INVALID` |
| Não encontrado | 404 | Página 404 |
| Conflito de regra (limite, cliente com negócio) | 409 | JSON/HTML com motivo legível |
| Muitas tentativas | 429 | JSON/HTML com tempo de espera |
| Erro interno | 500 | Página amigável + `correlation_id`; detalhe apenas no log |

- `APP_DEBUG=true` apenas em ambiente local.
- `display_errors=Off` no Apache; erros vão para `storage/logs/app-YYYY-MM-DD.log`.
- Nunca registrar senha, token, código de confirmação ou conteúdo de documento.
- `correlation_id` gerado por requisição (`bin2hex(random_bytes(8))`) e exibido na página de erro.

---

### 5.8 Contratos de domínio (Models, DTOs e Repositories)

O detalhamento e a matriz task → contrato estão em `docs/tasks/00-CONTRATOS-DOMINIO.md`.

| Elemento | Regra |
| --- | --- |
| Entity/Model | `final readonly`; `fromRow(array): self`; `toArray(): array`; invariantes no próprio objeto (`Conta::restrita()`, `Usuario::podeAutenticar()`) |
| DTO | `final readonly`, sem banco; usado para sessão/JSON/view e para recortes por papel (`NegocioOperacional`, `DashboardData`, `ReportData`) |
| Enum | backed string em `Models/Enums`; `from()` na borda do repositório |
| Repository | única porta SQL; devolve Entity/DTO; colunas explícitas; sem `SELECT *`; sem abrir/commitar transação |
| Service | dono da transação e das regras de caso de uso; recebe repositórios por construtor |
| Auth | `Auth::user(): ?Usuario`, `Auth::requireUser(): Usuario`, `Auth::conta(): ?Conta`, `Auth::id()`, `Auth::contaId()`, `Auth::isAdmin()` |

Fluxo:

```text
Controller → Service → Repository → PDO → MySQL
                 │           │
                 ▼           ▼
             DTO/Entity   Entity::fromRow()
```

Proibições:

- repositório devolver array de linha;
- service indexar `$row['campo']` de banco;
- view receber linha crua;
- `toArray()` expor `senha_hash` ou valores financeiros ao colaborador;
- `SELECT *` em consultas de domínio.

---

## 6. Front-end e design system

### 6.1 Tokens extraídos do Figma

#### Cores

| Token | HEX | Uso |
| --- | --- | --- |
| `bb-navy` | `#07113E` | Texto forte, fundo escuro, contraste máximo |
| `bb-primary` | `#4E55B9` | Botões primários, links, etapa ativa, ícones |
| `bb-heading` | `#192168` | Títulos e valores |
| `bb-muted` | `#6B7099` | Texto secundário, legendas, metadados |
| `bb-bg` | `#F7F8FC` | Fundo geral da aplicação |
| `bb-surface` | `#FFFFFF` | Cards, modais, sidebar |
| `bb-border` | `#E6E8F2` | Bordas, divisores, inputs |
| `bb-sky` | `#CBE2FE` | Fundos de destaque, etapas, pills |
| `bb-amber` | `#FCAE0D` | Atenção, “Quente”, alertas |
| `bb-purple` | `#4B0090` | Perdido, risco, atraso |
| `bb-agenda` | `#6497BC` | Blocos da agenda |
| `bb-success` | `#16855B` | Sucesso (derivado; Figma não define) |
| `bb-danger` | `#C0392B` | Erro/exclusão (derivado) |
| `bb-warning` | `#B7791F` | Aviso textual (derivado) |
| `bb-info` | `#2F6FEB` | Informação (derivado) |

**Regras de contraste:**

- `#FCAE0D` **não** deve ser usado como fundo com texto branco. Usar texto `#07113E` sobre âmbar.
- `#6B7099` sobre `#FFFFFF` atende AA para texto normal; para textos com menos de 12 px, usar `#4E55B9` ou `#07113E`.
- Nunca usar cor como único indicador de status; acompanhar com texto/ícone.

#### Tipografia

| Token | Família | Peso | Tamanho/linha | Uso |
| --- | --- | --- | --- | --- |
| `display` | Poppins | 600 | 40/44 | Título da Agenda / hero |
| `h1` | Poppins | 600 | 28/34 | Título de página |
| `h2` | Poppins | 600 | 22/28 | Título de seção/card |
| `h3` | Poppins | 600 | 18/24 | Subtítulo |
| `body` | Poppins | 400 | 15/22 | Texto padrão |
| `body-sm` | Poppins | 400 | 13/20 | Tabelas, cards |
| `caption` | Poppins | 400 | 11/16 | Metadados |
| `micro` | Poppins | 600 | 10/14 | Labels de KPI, pills |
| `button` | Poppins | 600 | 13/18 | Botões |

Pesos disponíveis: 300 Light, 400 Regular, 500 Medium, 600 SemiBold, 700 Bold, 800 ExtraBold, 900 Black.

> **Implementação:** a interface usa Poppins; títulos de página/seção usam Roboto; a landing page usa Inter. As medidas reais estão em `frontend/assets/css/app.css`.

#### Espaçamento, raio e sombra

| Token | Valor | Uso |
| --- | --- | --- |
| `space-1` | 4px | Micro espaçamento |
| `space-2` | 8px | Gap interno |
| `space-3` | 12px | Gap de cards |
| `space-4` | 16px | Padding de card |
| `space-6` | 24px | Padding de página |
| `space-8` | 32px | Separação de seções |
| `radius-sm` | 6px | Inputs, badges |
| `radius-md` | 8px | Botões, pills |
| `radius-lg` | 12px | Cards internos |
| `radius-xl` | 16px | Cards, modais |
| `radius-2xl` | 24px | Containers de destaque |
| `shadow-card` | `0 1px 3px rgba(7,17,62,.08)` | Cards |
| `shadow-modal` | `0 24px 60px rgba(7,17,62,.35)` | Modais |
| `shadow-pop` | `0 8px 12px rgba(7,17,62,.30)` | Dropdowns/popovers |

#### Layout

| Elemento | Medida |
| --- | --- |
| Header | 64 px de altura |
| Sidebar expandida | 220 px |
| Sidebar recolhida | 72 px |
| Conteúdo | padding 24 px; largura útil ~1219 px em 1440 px |
| Card de KPI | 143 px de altura; 4 colunas |
| Coluna do funil | 268 px; gap 12 px; scroll horizontal |
| Card de negócio | ~244 × 175 px |
| Modal de detalhe | 780 px de largura; 742 px de altura |
| Breakpoint desktop | ≥ 1280 px (principal) |
| Breakpoint tablet | 768–1279 px (sidebar offcanvas) |
| Breakpoint mobile | < 768 px (formulários em coluna; tabelas com scroll) |

### 6.2 Organização do CSS

- `frontend/assets/css/app.css`: tokens globais, reset, layout, botões, formulários, cards, tabelas, modais, toasts e utilitários.
- CSS por página: `login.css`, `signup.css`, `password-recovery.css`, `dashboard.css`, `funnel.css`, `deal-*.css`, `clients.css`, `services.css`, `executions.css`, `reports.css`, `agenda.css`, `account.css`, `team.css` e `landing.css`.
- Sem build: os arquivos são versionados e carregados diretamente; não há Tailwind, Bootstrap, npm ou CDN.
- Fontes locais via `@font-face` em `frontend/assets/fonts/`.
- Breakpoints em 1280, 1024 e 768 px; sidebar recolhível e tabelas com scroll horizontal.

### 6.3 Componentes e layout

A aparência é definida pelos componentes próprios em CSS/PHP, sem classes de Bootstrap ou Tailwind. A seção 6.4 lista os componentes e a seção 6.1 define os tokens.

### 6.4 Componentes de interface

| Componente | Especificação | Figma / referência |
| --- | --- | --- |
| App shell | Header 64 px + sidebar 220 px + main; sidebar recolhível; estado em `localStorage` | `532:98`, `317:432` |
| Header | Menu hambúrguer, logo, busca global, avatar/menu do usuário | `313:811` |
| Sidebar | Painel, Funil, Clientes, Serviços em execução, Relatórios; Configurações no menu do usuário | `313:831` |
| Botão primário | Fundo `#4E55B9`, texto branco, raio 8 px, altura 40 px, hover `#3F46A6` | `1:392` |
| Botão secundário | Fundo branco, borda `#E6E8F2`, texto `#4E55B9` | `1:392` |
| Botão ghost/ícone | Sem fundo, ícone `#6B7099`, hover `#F7F8FC` | — |
| Botão perigo | Texto `#C0392B`, borda clara; confirmação obrigatória | — |
| Input | Fundo `#F7F8FC`, borda `#E6E8F2`, raio 6 px, altura 40 px, label 13 px | `24:272` |
| Input com erro | Borda `#C0392B`, mensagem 12 px, `aria-invalid="true"` | — |
| Select | Mesmo padrão do input; seta SVG; opção vazia “Selecione” | `347:346` |
| Checkbox/toggle | 16 px; foco visível; label clicável | `24:272` |
| Card de KPI | Ícone 36 px, label 11 px, valor 22–28 px, borda 1 px, raio 16 px | `313:865` |
| Card de negócio | Accent 4 px, cliente, empresa, valor (admin), próxima ação, pills, dias na etapa, origem, lock | `314:440` |
| Coluna de etapa | Fundo `#F7F8FC`, header com nome/valor/contagem, cards, drop zone | `314:433` |
| Pills | Quente (âmbar), Atrasada (roxo), status, etapa; 10–11 px | `314:449` |
| Modal | Overlay `rgba(7,17,62,.55)`, card 780 px, raio 16 px, sombra modal | `315:432` |
| Tabs | 6 abas; ativa com borda inferior `#4E55B9` | `315:432` |
| Timeline | Avatar + linha vertical + evento; usada em Histórico e WhatsApp manual | `318:588`, `318:1252` |
| Tabela | Header 11 px uppercase, linhas 48 px, hover `#F7F8FC`, ações à direita | — |
| Empty state | Ícone, título, descrição e CTA | — |
| Paginação | Anterior/Próxima + página atual; 20 itens | — |
| Toast | Sucesso/erro, 4 s, canto superior direito | — |
| Gráfico de barras | SVG vertical; labels 10 px; destaque `#4E55B9` | `532:98` |
| Gráfico de linha | SVG com área suave; eixo e grid `#E6E8F2` | `532:98` |
| Donut | SVG com trilha `#CBE2FE` e progresso `#4E55B9` | `532:98` |
| Calendário | Grid mensal 7 colunas; header `#6497BC`; blocos coloridos | `273:5313` |
| Avatar | Iniciais em círculo `#CBE2FE` com texto `#192168` | `313:827` |
| Health dot | Verde/âmbar/roxo; sempre com `title` e texto acessível | `314:445` |

### 6.5 Inventário de telas e rotas

| # | Tela | Rota | Acesso | Figma | Observações |
| --- | --- | --- | --- | --- | --- |
| 1 | Login | `/login` | Público | `62:596` | Sem login social |
| 2 | Cadastro — etapa 1 | `/cadastro/responsavel` | Público | `24:272` | Senha 12+ |
| 3 | Cadastro — etapa 2 | `/cadastro/empresa` | Público | `347:346` | CNPJ, porte, segmento |
| 4 | Cadastro — etapa 3 | `/cadastro/confirmar` | Público | `348:291` | Código 6 dígitos, 30 min |
| 5 | Cadastro — sucesso | `/cadastro/sucesso` | Público | `350:234` | Trial ativo |
| 6 | Recuperar senha | `/recuperar-senha` | Público | `16:251` | Código 10 min |
| 7 | Redefinir senha | `/redefinir-senha` | Público | `16:294`, `16:327` | Código + nova senha |
| 8 | Convite | `/convite/{token}` | Público | — | Nome, senha, termos |
| 9 | Painel | `/painel` | Autenticado | `532:98` | Admin com valores; colaborador sem |
| 10 | Funil | `/funil` | Autenticado | `313:810` | 6 etapas, filtros, DnD |
| 11 | Detalhe do negócio | `/funil/negocios/{id}` | Autenticado | `315:432` | Modal com 6 abas |
| 12 | Clientes | `/clientes` | Autenticado | — | Admin CRUD; colaborador leitura |
| 13 | Serviços em execução | `/servicos/execucao` | Autenticado | — | Admin atualiza; colaborador leitura |
| 14 | Catálogo de serviços | `/servicos` | Autenticado | — | Admin CRUD; colaborador leitura |
| 15 | Relatórios | `/relatorios` | Autenticado | — | Admin completo; colaborador operacional |
| 16 | Equipe | `/configuracoes/equipe` | Administrador | — | Convites, permissões, vagas |
| 17 | Conta | `/configuracoes/conta` | Administrador | — | Dados, porte, plano |
| 18 | Trial expirado | `/trial-expirado` | Autenticado | — | Bloqueio e plano por porte |
| 19 | Agenda | `/agenda` | Autenticado | `273:5313` | **Could**; derivada de tarefas/prazos |
| 20 | Erros | `/403`, `/404`, `/419`, `/429`, `/500` | — | — | Páginas amigáveis |

> A navegação mínima do PRD (Painel, Funil, Clientes, Serviços, Relatórios) é atendida pelas telas 9–15. Configurações ficam no menu do usuário. A Agenda está implementada. Além das rotas listadas, a aplicação entrega a landing page (`/`), a confirmação de e-mail e a tela de conta excluída (`/conta/exclusao-solicitada`), totalizando **22 páginas**.

### 6.6 Especificação das telas sem protótipo

#### Clientes (`/clientes`)

- Header: título, contador, busca, filtros (nome, e-mail, telefone, cidade) e botão “Novo cliente” (admin).
- Tabela: Nome, E-mail, Telefone, Documento, Cidade/UF, Negócios, Ações.
- Ações: editar e excluir (admin); colaborador vê “Somente leitura”.
- Modal de criação/edição com validação.
- Exclusão: confirmação; se houver negócios, bloqueio com mensagem (RN24).
- Paginação 20; estado vazio.

#### Serviços em execução (`/servicos/execucao`)

- Cards de resumo: em execução, concluídos no mês, pausados, atrasados.
- Filtros: status, responsável, cliente, prazo.
- Tabela/cards: Serviço, Cliente, Responsável, Início, Prazo, Status, Negócio de origem.
- Admin pode alterar status (planejado → em execução → concluído/pausado/cancelado).
- Colaborador somente leitura.
- Execuções criadas automaticamente ao ganhar um negócio com serviço do catálogo.

#### Catálogo de serviços (`/servicos`)

- Header: título, busca, filtro ativo/inativo, botão “Novo serviço” (admin).
- Tabela: Nome, Descrição, Valor de referência (oculto para colaborador), Status, Ações.
- Admin CRUD; colaborador leitura sem valores.
- Exclusão lógica; serviços vinculados permanecem no histórico.

#### Relatórios (`/relatorios`)

- Filtros: período (mês, trimestre, semestre, ano, personalizado), ano, responsável, cliente, origem.
- Admin:
  - KPIs: faturamento, negócios ganhos, ticket médio, conversão, previsão ponderada, ciclo médio.
  - Gráficos: negócios por etapa, evolução do funil, faturamento por período, comparativo entre anos.
  - Tabelas: ranking por vendedor, motivos de perda.
- Colaborador (escopo dos próprios negócios):
  - negócios por etapa (contagem);
  - tempo de resposta;
  - novos leads;
  - serviços (contagem/status).
  - **Nenhum valor, total financeiro ou previsão ponderada.**
- Todos os gráficos em SVG server-side; filtros via GET (funcionam sem JS).

#### Equipe (`/configuracoes/equipe`)

- Card de vagas: “3 de 9 colaboradores” incluindo convites pendentes.
- Formulário de convite: e-mail; botão “Convidar”; mensagem de limite.
- Tabela: Nome/E-mail, Status (pendente/ativo/inativo), Permissões (editar, excluir, fechar), Ações (cancelar convite, remover).
- Toggles de permissão com envio AJAX + fallback POST.
- Convite pendente mostra expiração (48 h) e permite reenviar/cancelar.
- Administrador não aparece na contagem.

#### Conta (`/configuracoes/conta`)

- Card de status: trial/ativo/bloqueado, fim do trial, plano atual, limite de colaboradores.
- Formulário de dados da empresa: nome, CNPJ, segmento, porte, cidade, UF.
- Alteração de porte: modal com 3 checkboxes de revalidação (dados cadastrais/fiscais, notas fiscais, parâmetros de faturamento) + confirmação.
- Se o novo limite for menor que o uso atual, bloquear e listar quantos colaboradores precisam ser removidos.
- Botão “Solicitar exclusão da conta” (RNF12) com confirmação por senha.
- Nenhum dado de cartão/cobrança.

#### Trial expirado (`/trial-expirado`)

- Card central: “Seu teste de 14 dias terminou”.
- Mostra o plano correspondente ao porte/segmento e o limite de colaboradores.
- Instruções para contratação/ativação manual (sem checkout).
- Botão “Sair”.
- Acesso às rotas administrativas bloqueado no servidor.

### 6.7 JavaScript puro: módulos e responsabilidades

| Módulo | Responsabilidade | Sem biblioteca |
| --- | --- | --- |
| `app.js` | Inicializa módulos, CSRF global, toasts, tratamento de erros | `fetch` |
| `sidebar.js` | Recolher/expandir, persistir estado, offcanvas em telas menores | DOM + `localStorage` |
| `funnel.js` | Drag and drop, drop zones, fallback “Mover para…”, atualização otimista e rollback | HTML5 DnD + `fetch` |
| `modal-form.js` | Envio AJAX de modais, exibição de erros 422, foco no primeiro erro | `fetch` + `FormData` |
| `forms.js` | Máscaras de CNPJ/telefone, força de senha, confirmação, código de 6 dígitos, submit único | DOM |
| `cnpj.js` | Máscara e validação local dos dígitos; servidor é autoritativo | DOM |
| `upload.js` | Pré-validação de tipo/tamanho, progresso, drag-and-drop de arquivo | `XMLHttpRequest` |
| `charts.js` | Tooltips/realce de SVG; sem cálculo de dados | SVG |
| `agenda.js` | Navegação de mês, carregamento de eventos, abertura de detalhe | `fetch` |
| `filters.js` | Debounce de busca, envio de filtros, limpar filtros | DOM |
| `toast.js` | Toast próprio e acessível | CSS/JS |

**Regras:**

- Nenhum `onclick` inline; tudo via `addEventListener`.
- Nenhum segredo ou regra de permissão no JS; o servidor sempre revalida.
- Sem `innerHTML` com dados do usuário; usar `textContent` ou templates seguros.
- `fetch` sempre envia `X-CSRF-Token` e `Accept: application/json`.
- Se o JS falhar, o fluxo principal continua funcionando por formulários POST/GET.

### 6.8 Acessibilidade

- Contraste mínimo AA; foco visível de 2 px `#4E55B9` com offset.
- Skip link “Ir para o conteúdo”.
- Todos os inputs com `<label for>`; erros com `aria-describedby` e `aria-invalid`.
- Modais com foco preso, ESC e retorno de foco (componente próprio).
- Drag and drop com alternativa por teclado/seleção.
- Tabelas com `<caption>`, `<th scope="col">`.
- Gráficos com `<title>`/`<desc>` e tabela alternativa quando necessário.
- Mensagens de status via `role="status"`/`aria-live="polite"`.
- Ícones decorativos com `aria-hidden="true"`; ícones com ação com `aria-label`.

### 6.9 Performance

| Meta | Medida |
| --- | --- |
| Página administrativa < 2 s no XAMPP | Medir com DevTools (cache desabilitado) |
| Consultas críticas < 100 ms | `EXPLAIN` + índices do modelo |
| Sem N+1 | Joins/agregações nos repositories |
| JS total < 80 KB (sem Bootstrap) | Módulos nativos, sem libs |
| CSS final < 150 KB | CSS próprio, carregado por página |
| Sem requisições externas | Todos os assets locais |
| Paginação | 20 itens em listas; 30 no histórico |
| Imagens | WebP/PNG otimizados; `loading="lazy"` |

---

## 7. Back-end

### 7.1 Mapa de rotas

> Todas as rotas administrativas passam por `Session`, `Auth` e `Trial`. Rotas de escrita passam por `CSRF` e `Permission`. `{id}` é sempre numérico e validado.

#### Públicas

| Método | Rota | Controller@ação | Observação |
| --- | --- | --- | --- |
| GET | `/login` | `AuthController@showLogin` | Se já logado, redireciona |
| POST | `/login` | `AuthController@login` | Rate limit |
| POST | `/logout` | `AuthController@logout` | Auth |
| GET | `/cadastro/responsavel` | `SignupController@step1` | |
| POST | `/cadastro/responsavel` | `SignupController@storeStep1` | |
| GET | `/cadastro/empresa` | `SignupController@step2` | Exige etapa 1 na sessão |
| POST | `/cadastro/empresa` | `SignupController@storeStep2` | Cria conta/usuário pendente |
| GET | `/cadastro/confirmar` | `SignupController@step3` | Exige usuário pendente |
| POST | `/cadastro/confirmar` | `SignupController@confirm` | Código 6 dígitos |
| POST | `/cadastro/reenviar-codigo` | `SignupController@resendCode` | 5/dia |
| GET | `/cadastro/sucesso` | `SignupController@success` | Trial ativo |
| GET | `/convite/{token}` | `InviteController@show` | Token opaco |
| POST | `/convite/{token}` | `InviteController@accept` | Define senha |
| GET | `/recuperar-senha` | `PasswordController@showRequest` | |
| POST | `/recuperar-senha` | `PasswordController@sendCode` | Anti-enumeração |
| GET | `/redefinir-senha` | `PasswordController@showReset` | Sessão de reset |
| POST | `/redefinir-senha/validar` | `PasswordController@verifyCode` | Código |
| POST | `/redefinir-senha` | `PasswordController@reset` | Nova senha |

#### Administrativas

| Método | Rota | Controller@ação | Permissão |
| --- | --- | --- | --- |
| GET | `/painel` | `DashboardController@index` | Autenticado |
| GET | `/funil` | `FunnelController@index` | Autenticado |
| POST | `/funil/negocios` | `DealController@store` | Autenticado (criar) |
| GET | `/funil/negocios/{id}` | `DealController@show` | Autenticado |
| POST | `/funil/negocios/{id}` | `DealController@update` | Admin ou `pode_editar` |
| POST | `/funil/negocios/{id}/excluir` | `DealController@destroy` | Admin ou `pode_excluir` |
| POST | `/funil/negocios/{id}/etapa` | `DealController@moveStage` | Autenticado |
| POST | `/funil/negocios/{id}/ganho` | `DealController@win` | `pode_fechar` + etapa Fechamento |
| POST | `/funil/negocios/{id}/perdido` | `DealController@lose` | `pode_fechar` |
| POST | `/funil/negocios/{id}/tarefas` | `TaskController@store` | Autenticado |
| POST | `/funil/negocios/{id}/tarefas/{tarefaId}` | `TaskController@update` | Criador/admin |
| POST | `/funil/negocios/{id}/tarefas/{tarefaId}/excluir` | `TaskController@destroy` | Criador/admin |
| POST | `/funil/negocios/{id}/documentos` | `DocumentController@store` | Autenticado |
| GET | `/funil/negocios/{id}/documentos/{docId}` | `DocumentController@download` | Autenticado + conta |
| POST | `/funil/negocios/{id}/documentos/{docId}/excluir` | `DocumentController@destroy` | Admin/uploader |
| POST | `/funil/negocios/{id}/propostas` | `ProposalController@store` | Admin |
| POST | `/funil/negocios/{id}/interacoes` | `InteractionController@store` | Autenticado |
| POST | `/funil/negocios/{id}/pessoas` | `PersonController@store` | Autenticado |
| POST | `/funil/negocios/{id}/pessoas/{pessoaId}/excluir` | `PersonController@destroy` | Admin/criador |
| GET | `/clientes` | `ClientController@index` | Autenticado |
| POST | `/clientes` | `ClientController@store` | Admin |
| POST | `/clientes/{id}` | `ClientController@update` | Admin |
| POST | `/clientes/{id}/excluir` | `ClientController@destroy` | Admin |
| GET | `/servicos` | `ServiceController@index` | Autenticado |
| POST | `/servicos` | `ServiceController@store` | Admin |
| POST | `/servicos/{id}` | `ServiceController@update` | Admin |
| POST | `/servicos/{id}/excluir` | `ServiceController@destroy` | Admin |
| GET | `/servicos/execucao` | `ExecutionController@index` | Autenticado |
| POST | `/servicos/execucao/{id}` | `ExecutionController@update` | Admin |
| GET | `/relatorios` | `ReportController@index` | Autenticado |
| GET | `/relatorios/dados` | `ReportController@data` | Autenticado (JSON) |
| GET | `/agenda` | `AgendaController@index` | Autenticado (Could) |
| GET | `/agenda/dados` | `AgendaController@data` | Autenticado (JSON, Could) |
| GET | `/configuracoes/equipe` | `TeamController@index` | Admin |
| POST | `/configuracoes/equipe/convites` | `TeamController@invite` | Admin |
| POST | `/configuracoes/equipe/convites/{id}/cancelar` | `TeamController@cancelInvite` | Admin |
| POST | `/configuracoes/equipe/{id}/permissoes` | `TeamController@updatePermissions` | Admin |
| POST | `/configuracoes/equipe/{id}/remover` | `TeamController@remove` | Admin |
| GET | `/configuracoes/conta` | `AccountController@index` | Admin |
| POST | `/configuracoes/conta` | `AccountController@update` | Admin |
| POST | `/configuracoes/conta/porte` | `AccountController@changePorte` | Admin |
| POST | `/configuracoes/conta/excluir` | `AccountController@requestDeletion` | Admin + senha |
| GET | `/trial-expirado` | `TrialController@index` | Autenticado |

### 7.2 Convenções HTTP e JSON

- Formulários HTML: `POST` + `302` (PRG) + flash message.
- AJAX: `POST`/`GET` com `Accept: application/json` e `X-CSRF-Token`.
- O campo `csrf` das respostas devolve o token vigente; o cliente o reutiliza nos próximos POSTs (a rotação segue a §9.3).
- Sucesso:

```json
{
  "ok": true,
  "data": { "id": 12 },
  "message": "Negócio atualizado.",
  "csrf": "token-vigente"
}
```

- Erro:

```json
{
  "ok": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Verifique os campos destacados.",
    "fields": { "valor": "Informe um valor válido." }
  },
  "csrf": "token-vigente"
}
```

- Códigos: `200` sucesso, `201` criado, `204` sem conteúdo, `400` requisição inválida, `401` não autenticado, `403` proibido, `404` não encontrado, `405` método não permitido, `409` conflito, `419` CSRF, `422` validação, `429` rate limit, `500` erro interno.
- Datas em JSON: `YYYY-MM-DD` e `YYYY-MM-DD HH:MM:SS` (America/Sao_Paulo).
- Dinheiro em JSON: string decimal `"1200.00"` (nunca float para evitar arredondamento).

### 7.3 Middleware

| Middleware | Responsabilidade | Falha |
| --- | --- | --- |
| `SessionMiddleware` | Inicia sessão segura, valida idle/absolute timeout, regenera ID | Expira e redireciona |
| `AuthMiddleware` | Carrega usuário/conta do banco a cada request, valida status e `session_version` | 401/302 |
| `TrialMiddleware` | Verifica status da conta e trial; atualiza para bloqueado se expirado | Redireciona `/trial-expirado` |
| `CsrfMiddleware` | Valida token em POST; garante token vigente | 419 |
| `PermissionMiddleware` | Valida papel/permissão da rota | 403 |
| `RateLimitMiddleware` | Limita login, reenvio de código, convite e upload | 429 |

**Ordem:** `Session → Auth → Trial → CSRF → Permission → RateLimit`.

**Whitelist do TrialMiddleware:** `/trial-expirado`, `/logout`, `/configuracoes/conta` (somente leitura do status), assets.

### 7.4 Autenticação e sessão

- `password_hash()` com `PASSWORD_ARGON2ID` se disponível; senão `PASSWORD_DEFAULT` (bcrypt).
- `password_verify()` no login; `password_needs_rehash()` para atualizar o hash.
- Sessão:
  - nome `BLUEBOX_SESSID`;
  - cookie `HttpOnly`, `SameSite=Lax`, `Secure` quando HTTPS;
  - `session.use_strict_mode=1`;
  - regeneração no login e a cada 15 min;
  - idle timeout 30 min; absoluto 8 h;
  - `session_version` no usuário invalida sessões após troca de senha/remoção.
- Login:
  1. valida CSRF e rate limit;
  2. busca usuário por e-mail;
  3. `password_verify` (sempre executa um hash dummy se o usuário não existir, para evitar timing/enumeração);
  4. verifica `status='ativo'`, e-mail confirmado e conta não excluída;
  5. verifica trial/plano;
  6. regenera ID, grava `uid`, `session_version`, `last_activity`, `created_at`;
  7. redireciona para `/painel` ou `redirect_to` validado (apenas caminho interno).
- `UsuarioRepository::findByEmail()` retorna `?Usuario`; `AuthService::attempt()` retorna `LoginResult`; `Auth::user()` retorna `?Usuario`.
- Logout: limpa sessão, regenera ID, destrói cookie.

### 7.5 Serviços de domínio

| Service | Responsabilidade | Transações |
| --- | --- | --- |
| `SignupService` | Etapas 1–3, duplicidade, criação da conta/usuário, trial | Sim (conta + usuário) |
| `AuthService` | Login, logout, sessão, rate limit | — |
| `EmailConfirmationService` | Código 6 dígitos, hash, expiração, reenvio | — |
| `PasswordResetService` | Código 6 dígitos, expiração 10 min, uso único | Sim (token + senha) |
| `InviteService` | Convite, aceite, expiração, reenvio, cancelamento | Sim |
| `SeatService` | Contagem de vagas, reserva, limite | Sim (`FOR UPDATE`) |
| `PermissionService` | Permissões efetivas por papel | — |
| `TrialService` | Status, expiração, bloqueio | Sim |
| `AccountService` | Dados da conta, porte, plano, exclusão | Sim |
| `DealService` | CRUD, etapa, ganho/perda, histórico | Sim |
| `ClientService` | CRUD, bloqueio de exclusão | Sim |
| `ServiceCatalogService` | CRUD do catálogo | Sim |
| `TaskService` | CRUD de tarefas | — |
| `DocumentService` | Upload/download/exclusão | Sim (arquivo + DB) |
| `ProposalService` | Registro de proposta | — |
| `InteractionService` | Histórico manual | — |
| `PersonService` | Pessoas do negócio | — |
| `ExecutionService` | Execuções de serviço | Sim |
| `DashboardService` | KPIs do painel | — |
| `ReportService` | Relatórios e filtros | — |
| `AgendaService` | Eventos derivados | — |

### 7.6 Transações e concorrência

**Regra geral:** operações que alteram mais de uma tabela usam `beginTransaction()`/`commit()`/`rollBack()`; erros de negócio usam exceções próprias (`DomainException`) e rollback.

Casos críticos:

1. **Cadastro** — inserir `contas` + `usuarios` + `confirmacao_email`; rollback se qualquer etapa falhar.
2. **Convite** — bloquear a conta, expirar convites vencidos, contar vagas, inserir convite.
3. **Aceite de convite** — validar token, criar/ativar usuário, marcar convite aceito.
4. **Movimentação de etapa** — atualizar negócio + inserir histórico.
5. **Ganho** — atualizar status/etapa/fechamento + histórico + criar execução de serviço (somente se houver `servico_id`).
6. **Perda** — atualizar status/motivo/`data_fechamento`/`fechado_por` + histórico.
7. **Alteração de porte** — validar limite + atualizar conta/plano + histórico.
8. **Upload** — mover arquivo e inserir metadados; se o insert falhar, remover o arquivo.
9. **Exclusão de cliente** — verificar negócios e soft delete na mesma transação.
10. **Reset de senha** — marcar código usado + atualizar hash + incrementar `session_version`.
11. **Interação** — inserir `interacoes` + `negocio_historico` (tipo `interacao`) na mesma transação; é a base do tempo de resposta.
12. **Tarefa/documento/proposta/pessoa** — inserir o registro e o `negocio_historico` correspondente na mesma transação.

### 7.7 Serviço de e-mail

- `MailService` com drivers:
  - `log` (padrão local): grava assunto, destinatário e corpo em `storage/logs/mail.log`;
  - `mail`: usa `mail()` do PHP.
- Templates HTML simples + versão texto; sem imagens externas.
- Remetente configurável; `Reply-To` do suporte.
- Nunca enviar senha; apenas códigos/tokens.
- Falha de e-mail não deve reverter o cadastro; registrar log e mostrar aviso “Não foi possível enviar o e-mail; use reenviar”.
- Conferência local: abrir `storage/logs/mail.log` e copiar o código.

### 7.8 Upload de documentos

- Limite: **5 MB por arquivo**.
- Tipos: PDF, PNG, JPG/JPEG, DOCX.
- Validar:
  - `$_FILES['error'] === UPLOAD_ERR_OK`;
  - tamanho ≤ 5.242.880 bytes;
  - extensão na whitelist;
  - MIME real via `finfo_file()` na whitelist;
  - `is_uploaded_file()`.
- Nome armazenado: `bin2hex(random_bytes(16)) . '.' . $ext`.
- Caminho: `storage/uploads/{conta_id}/{negocio_id}/`.
- `storage/.htaccess` com `Require all denied`.
- Download somente via controller autenticado, com verificação de `conta_id`, `Content-Disposition: attachment` e `Content-Type` seguro.
- Excluir arquivo físico ao excluir metadados.
- `php.ini`: `upload_max_filesize=6M`, `post_max_size=8M`, `max_file_uploads=5`.
- Sem antivírus (fora do escopo); registrar risco.

### 7.9 CNPJ

- `Cnpj::validate(string $cnpj): bool`:
  - remover máscara;
  - exigir 14 dígitos;
  - rejeitar sequências repetidas (`00000000000000`, etc.);
  - calcular os dois dígitos verificadores com pesos `5,4,3,2,9,8,7,6,5,4,3,2` e `6,5,4,3,2,9,8,7,6,5,4,3,2`;
  - comparar com os dígitos informados.
- Persistir apenas dígitos; formatar na exibição (`00.000.000/0000-00`).
- Duplicidade: `UNIQUE` em `contas.cnpj`.
- RF04 (consulta automática) **não** no MVP; interface `CnpjLookupInterface` preparada para evolução, sem chamada externa.

### 7.10 Regras de cálculo de valores

- PHP recebe `"1.234,56"` ou `"1234.56"`, normaliza para centavos (`int`), valida e persiste `DECIMAL(12,2)`.
- Nunca usar `float` para somas financeiras; usar `Money::toCents()`/`Money::fromCents()`.
- Formatar com `NumberFormatter('pt_BR', NumberFormatter::CURRENCY)` no PHP e `Intl.NumberFormat('pt-BR', {style:'currency', currency:'BRL'})` no JS; fallback `number_format` se `intl` não estiver disponível.
- Valores nulos são permitidos durante o funil; para ganhar, exigir valor preenchido (ver D-12).
- O colaborador nunca recebe valores: repositories usam lista explícita de colunas e presenters removem chaves financeiras.

## 8. Modelo de dados

### 8.1 Convenções

- SGBD: MySQL/MariaDB do XAMPP, engine **InnoDB**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Chaves primárias `BIGINT UNSIGNED AUTO_INCREMENT`; chaves estrangeiras com o mesmo tipo.
- Nomes em `snake_case`, tabelas no plural, sem prefixos.
- Toda tabela de negócio carrega `conta_id`; o isolamento é reforçado por FK e por filtro obrigatório nos repositories.
- Exclusão **lógica** (`excluido_em`) em `contas`, `usuarios`, `clientes`, `servicos`, `negocios`, `documentos` e `propostas`. Tabelas de histórico (`negocio_historico`, `interacoes`, `porte_historico`) são imutáveis.
- Dinheiro em `DECIMAL(12,2)`; nunca `FLOAT`/`DOUBLE`.
- Datas e horas em `DATETIME` no fuso `America/Sao_Paulo`; datas sem hora em `DATE`.
- Listas fechadas usam `ENUM`; listas editáveis (segmento) usam `VARCHAR`.
- `criado_em` e `atualizado_em` com defaults do banco; `atualizado_em` com `ON UPDATE CURRENT_TIMESTAMP`.
- A conexão usa `sql_mode` estrito (`STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`).
- Índices cobrem FKs e as consultas de funil, agenda e relatórios.
- `rate_limits` é tabela de apoio; e-mails em chaves são pseudonimizados com SHA-256, nunca em texto puro.

### 8.2 DER

```mermaid
erDiagram
  contas ||--o{ usuarios : possui
  contas ||--o{ convites : emite
  contas ||--o{ clientes : possui
  contas ||--o{ servicos : possui
  contas ||--o{ negocios : possui
  contas ||--o{ porte_historico : registra
  usuarios ||--o{ negocios : responde
  usuarios ||--o{ confirmacao_email : recebe
  usuarios ||--o{ recuperacao_senha : recebe
  clientes ||--o{ negocios : origem
  servicos ||--o{ negocios : referencia
  negocios ||--o{ negocio_historico : registra
  negocios ||--o{ tarefas : possui
  negocios ||--o{ documentos : possui
  negocios ||--o{ propostas : possui
  negocios ||--o{ interacoes : possui
  negocios ||--o{ negocio_pessoas : possui
  negocios ||--o| execucoes_servico : gera
```

### 8.3 Entidades e campos

| Entidade | Finalidade | Campos principais | Restrições e índices |
| --- | --- | --- | --- |
| `contas` | Empresa titular da assinatura | `nome_empresa`, `cnpj`, `segmento`, `porte`, `ramo_atividade`, `cidade`, `uf`, `status_conta`, `plano_codigo`, `trial_inicio`, `trial_fim`, `ativo_desde`, `exclusao_solicitada_em` | `UNIQUE(cnpj)`; índice `(status_conta, trial_fim)` |
| `usuarios` | Administrador e colaboradores | `conta_id`, `nome`, `sobrenome`, `email`, `whatsapp`, `senha_hash`, `papel`, `status`, `pode_editar_negocio`, `pode_excluir_negocio`, `pode_fechar_negocio`, `email_confirmado_em`, `session_version` | `UNIQUE(email)` global; índice `(conta_id, papel, status)` |
| `convites` | Convites pendentes | `conta_id`, `email`, `nome`, `token_hash`, `status`, `expira_em`, `vaga_reservada`, `criado_por` | `UNIQUE(token_hash)`; índice `(conta_id, status, expira_em)` |
| `confirmacao_email` | Códigos de 6 dígitos do cadastro | `usuario_id`, `codigo_hash`, `expira_em`, `tentativas`, `usado_em`, `ip` | Índice `(usuario_id, usado_em)` |
| `recuperacao_senha` | Códigos de reset | `usuario_id`, `codigo_hash`, `expira_em`, `tentativas`, `usado_em`, `ip` | Índice `(usuario_id, usado_em)` |
| `clientes` | Clientes do prestador | `conta_id`, `nome`, `email`, `telefone`, `documento`, `cidade`, `uf`, `observacoes`, `criado_por` | `UNIQUE(conta_id, documento)`; índice `(conta_id, nome)` |
| `servicos` | Catálogo | `conta_id`, `nome`, `descricao`, `valor_referencia`, `ativo` | Índice `(conta_id, ativo, nome)` |
| `negocios` | Oportunidades do funil | `conta_id`, `titulo`, `cliente_id`, `responsavel_id`, `servico_id`, `valor`, `etapa`, `origem`, `previsao_fechamento`, `status`, `motivo_perda`, `concorrente`, `condicao_pagamento`, `data_fechamento`, `fechado_por`, `criado_por` | Índices de funil, relatório e responsável; checks de valor/ganho/perda |
| `negocio_historico` | Linha do tempo do negócio | `conta_id`, `negocio_id`, `usuario_id`, `tipo`, `descricao`, `dados_json` | Índices `(negocio_id, criado_em)` e `(conta_id, tipo, criado_em)` |
| `tarefas` | Tarefas e prazos | `conta_id`, `negocio_id`, `titulo`, `descricao`, `prazo`, `status`, `responsavel_id`, `concluido_em` | Índice `(conta_id, responsavel_id, status, prazo)` |
| `documentos` | Metadados dos arquivos | `conta_id`, `negocio_id`, `nome_original`, `nome_armazenado`, `caminho`, `mime`, `extensao`, `tamanho`, `enviado_por` | `UNIQUE(conta_id, nome_armazenado)` |
| `propostas` | Proposta comercial | `conta_id`, `negocio_id`, `descricao`, `condicao_pagamento`, `valor`, `criado_por` | Índice `(negocio_id, criado_em)` |
| `interacoes` | WhatsApp manual | `conta_id`, `negocio_id`, `canal`, `resumo`, `data_interacao`, `criado_por` | Índice `(negocio_id, data_interacao)` |
| `negocio_pessoas` | Contatos do negócio | `conta_id`, `negocio_id`, `nome`, `email`, `telefone`, `cargo`, `principal` | Índice `(negocio_id)` |
| `execucoes_servico` | Serviços em execução | `conta_id`, `negocio_id`, `servico_id`, `cliente_id`, `responsavel_id`, `status`, `prazo`, `iniciado_em`, `concluido_em`, `observacoes` | `UNIQUE(negocio_id)`; índice `(conta_id, status, prazo)` |
| `porte_historico` | Alterações de porte | `conta_id`, `porte_anterior`, `porte_novo`, `ramo_anterior`, `ramo_novo`, `usuarios_ativos`, `convites_pendentes`, `dados_revalidados_em`, `alterado_por` | Índice `(conta_id, criado_em)` |
| `rate_limits` | Contadores de throttling | `chave`, `janela_inicio`, `contador`, `bloqueado_ate` | `UNIQUE(chave, janela_inicio)` |
| `negocio_comentarios` | Comentários e menções no negócio | `conta_id`, `negocio_id`, `usuario_id`, `conteudo`, `criado_em` | Índice `(negocio_id, criado_em)` |
| `motivos_perda` | Motivos personalizados de perda | `conta_id`, `nome`, `criado_por`, `criado_em` | `UNIQUE(conta_id, nome)` |
| `notificacoes` | Notificações internas de menção | `conta_id`, `usuario_id`, `negocio_id`, `comentario_id`, `tipo`, `titulo`, `mensagem`, `url`, `lida_em` | Índice `(conta_id, usuario_id, lida_em)` |
| `remember_tokens` | Tokens persistentes de login | `usuario_id`, `selector`, `token_hash`, `session_version`, `expira_em`, `ultimo_uso_em`, `ip`, `user_agent` | `UNIQUE(selector)` |

> O modelo tem **21 tabelas de domínio** mais a tabela de controle `schema_migrations`.

> `negocios.titulo` e `contas.ramo_atividade` são campos técnicos adicionados ao modelo de alto nível do PRD: o primeiro é necessário para nomear o card/negócio na interface; o segundo aplica os limites de indústria (ME 19, EPP 99) definidos na RN02.

### 8.4 Regras de integridade

| ID | Regra | Onde é garantida |
| --- | --- | --- |
| I01 | Toda entidade de negócio pertence a uma conta e só é acessada com o `conta_id` da sessão | FK + repository |
| I02 | `contas.cnpj` é único e armazenado sem máscara (14 dígitos) | `UNIQUE` + `Cnpj::validate()` |
| I03 | `usuarios.email` é único globalmente (login sem seletor de conta) | `UNIQUE` + validação |
| I04 | Cada conta possui exatamente **um administrador** (titular); os demais são colaboradores | Serviço |
| I05 | Só existe um convite pendente por e-mail/conta | Consulta + transação |
| I06 | Limite de colaboradores = ativos + convites pendentes válidos | `SeatService` com `FOR UPDATE` |
| I07 | Negócio exige cliente, responsável, etapa, origem e previsão de fechamento | Validação + `NOT NULL` |
| I08 | `status='ganho'` exige valor, data de fechamento e autor; `status='perdido'` exige motivo, data e autor | `CHECK` + serviço |
| I09 | Cliente com negócio vinculado (inclusive aberto) não pode ser excluído | Serviço + RN24 |
| I10 | Serviço do catálogo é excluído logicamente e permanece referenciado no histórico | `excluido_em` |
| I11 | Documento só é acessível dentro da conta e do negócio de origem | Controller + path |
| I12 | Códigos e tokens são de uso único, com hash e expiração | Serviço + `usado_em` |
| I13 | Histórico de etapa é imutável e gravado na mesma transação da mudança | Serviço + trigger de aplicação |
| I14 | Datas de relatório usam intervalo semiaberto `[inicio, fim)` no fuso local | `ReportService` |
| I15 | Valores financeiros nunca passam por `float` | `Money` + `DECIMAL` |
| I16 | Consultas de leitura ignoram registros com `excluido_em IS NOT NULL` | Repositories |
| I17 | O último administrador não pode ser removido, inativado ou rebaixado | `TeamService` |
| I18 | Conta excluída é bloqueada imediatamente e purgada após 30 dias | `AccountService` + rotina |
| I19 | Um colaborador inativo pode ser reconvidado, reativando o mesmo registro (preserva histórico) | `InviteService` |
| I20 | O administrador não ocupa vaga de colaborador | `SeatService` |
| I21 | Negócio `ganho`/`perdido` é terminal no MVP; não volta a `aberto` por rota comum | `DealService` |

### 8.5 DDL de referência

> O schema entregue é composto por `database/database.sql` (base) + `database/migrations/` (18 migrations) + `database/seeds/` (massas). O bloco abaixo é referência histórica; a fonte executável é o conjunto de migrations aplicado por `bin/init-db.php`.
> O nome `bluebox` é o padrão desta spec; se o ambiente usar outro nome, ajuste `BLUEBOX_DB_DATABASE` ou `backend/Config/config.local.php`.
> **Validação:** schema base + 18 migrations + seeds executados com sucesso em MariaDB **10.4.32** (versão do XAMPP), incluindo FKs e `CHECK`s.

```sql
-- ==========================================================
-- BLUE BOX CRM — SCHEMA (MySQL/MariaDB, XAMPP)
-- ==========================================================
CREATE DATABASE IF NOT EXISTS bluebox
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bluebox;

SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS porte_historico;
DROP TABLE IF EXISTS execucoes_servico;
DROP TABLE IF EXISTS negocio_pessoas;
DROP TABLE IF EXISTS interacoes;
DROP TABLE IF EXISTS propostas;
DROP TABLE IF EXISTS documentos;
DROP TABLE IF EXISTS tarefas;
DROP TABLE IF EXISTS negocio_historico;
DROP TABLE IF EXISTS negocios;
DROP TABLE IF EXISTS servicos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS recuperacao_senha;
DROP TABLE IF EXISTS confirmacao_email;
DROP TABLE IF EXISTS convites;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS contas;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------
-- CONTAS
-- ----------------------------------------------------------
CREATE TABLE contas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome_empresa VARCHAR(160) NOT NULL,
    cnpj CHAR(14) NOT NULL,
    segmento VARCHAR(80) NOT NULL,
    porte ENUM('MEI','ME','EPP') NOT NULL,
    ramo_atividade ENUM('servicos','industria') NOT NULL DEFAULT 'servicos',
    cidade VARCHAR(120) NOT NULL,
    uf CHAR(2) NOT NULL,
    status_conta ENUM('trial','ativo','bloqueado','excluido') NOT NULL DEFAULT 'trial',
    plano_codigo VARCHAR(40) NULL,
    trial_inicio DATETIME NOT NULL,
    trial_fim DATETIME NOT NULL,
    ativo_desde DATETIME NULL,
    exclusao_solicitada_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contas_cnpj (cnpj),
    KEY idx_contas_status (status_conta, trial_fim),
    KEY idx_contas_exclusao (status_conta, exclusao_solicitada_em),
    CONSTRAINT chk_contas_uf CHECK (CHAR_LENGTH(uf) = 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- USUARIOS
-- ----------------------------------------------------------
CREATE TABLE usuarios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(80) NOT NULL,
    sobrenome VARCHAR(80) NOT NULL,
    email VARCHAR(180) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    papel ENUM('administrador','colaborador') NOT NULL DEFAULT 'colaborador',
    status ENUM('pendente','ativo','inativo') NOT NULL DEFAULT 'pendente',
    pode_editar_negocio TINYINT(1) NOT NULL DEFAULT 0,
    pode_excluir_negocio TINYINT(1) NOT NULL DEFAULT 0,
    pode_fechar_negocio TINYINT(1) NOT NULL DEFAULT 0,
    email_confirmado_em DATETIME NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    ultimo_acesso_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_conta (conta_id, papel, status),
    CONSTRAINT fk_usuarios_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- CONVITES
-- ----------------------------------------------------------
CREATE TABLE convites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(180) NOT NULL,
    nome VARCHAR(160) NULL,
    token_hash CHAR(64) NOT NULL,
    status ENUM('pendente','aceito','cancelado','expirado') NOT NULL DEFAULT 'pendente',
    expira_em DATETIME NOT NULL,
    vaga_reservada TINYINT(1) NOT NULL DEFAULT 1,
    criado_por BIGINT UNSIGNED NULL,
    aceito_em DATETIME NULL,
    cancelado_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_convites_token (token_hash),
    KEY idx_convites_pendentes (conta_id, status, expira_em),
    KEY idx_convites_email (conta_id, email, status),
    CONSTRAINT fk_convites_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_convites_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- CONFIRMACAO DE E-MAIL
-- ----------------------------------------------------------
CREATE TABLE confirmacao_email (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    codigo_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    usado_em DATETIME NULL,
    ip VARCHAR(45) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_confirmacao_usuario (usuario_id, usado_em, expira_em),
    CONSTRAINT fk_confirmacao_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- RECUPERACAO DE SENHA
-- ----------------------------------------------------------
CREATE TABLE recuperacao_senha (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    codigo_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    usado_em DATETIME NULL,
    ip VARCHAR(45) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_recuperacao_usuario (usuario_id, usado_em, expira_em),
    CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- CLIENTES
-- ----------------------------------------------------------
CREATE TABLE clientes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(160) NOT NULL,
    email VARCHAR(180) NULL,
    telefone VARCHAR(20) NULL,
    documento VARCHAR(14) NULL,
    cidade VARCHAR(120) NULL,
    uf CHAR(2) NULL,
    observacoes TEXT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_documento (conta_id, documento),
    KEY idx_clientes_conta_nome (conta_id, nome),
    KEY idx_clientes_conta_email (conta_id, email),
    CONSTRAINT fk_clientes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_clientes_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- SERVICOS
-- ----------------------------------------------------------
CREATE TABLE servicos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    descricao TEXT NULL,
    valor_referencia DECIMAL(12,2) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_servicos_conta (conta_id, ativo, nome),
    CONSTRAINT fk_servicos_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_servicos_valor CHECK (valor_referencia IS NULL OR valor_referencia >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- NEGOCIOS
-- ----------------------------------------------------------
CREATE TABLE negocios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(160) NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    responsavel_id BIGINT UNSIGNED NOT NULL,
    servico_id BIGINT UNSIGNED NULL,
    valor DECIMAL(12,2) NULL,
    etapa ENUM('prospeccao','qualificacao','envio_proposta','reuniao_agendada','negociacao','fechamento')
        NOT NULL DEFAULT 'prospeccao',
    origem ENUM('indicacao','instagram','whatsapp','site','outro') NOT NULL,
    previsao_fechamento DATE NOT NULL,
    status ENUM('aberto','ganho','perdido') NOT NULL DEFAULT 'aberto',
    motivo_perda VARCHAR(255) NULL,
    concorrente VARCHAR(160) NULL,
    condicao_pagamento VARCHAR(160) NULL,
    data_fechamento DATETIME NULL,
    fechado_por BIGINT UNSIGNED NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_negocios_funil (conta_id, status, etapa),
    KEY idx_negocios_relatorio (conta_id, status, data_fechamento),
    KEY idx_negocios_responsavel (conta_id, responsavel_id, status),
    KEY idx_negocios_cliente (conta_id, cliente_id),
    KEY idx_negocios_previsao (conta_id, status, previsao_fechamento),
    CONSTRAINT fk_negocios_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_servico FOREIGN KEY (servico_id)
        REFERENCES servicos (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_negocios_fechador FOREIGN KEY (fechado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_negocios_valor CHECK (valor IS NULL OR valor >= 0),
    CONSTRAINT chk_negocios_aberto CHECK (
        status <> 'aberto' OR (data_fechamento IS NULL AND fechado_por IS NULL AND motivo_perda IS NULL)
    ),
    CONSTRAINT chk_negocios_ganho CHECK (
        status <> 'ganho' OR (valor IS NOT NULL AND data_fechamento IS NOT NULL AND fechado_por IS NOT NULL)
    ),
    CONSTRAINT chk_negocios_perda CHECK (
        status <> 'perdido' OR (
            motivo_perda IS NOT NULL AND motivo_perda <> ''
            AND data_fechamento IS NOT NULL AND fechado_por IS NOT NULL
        )
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- HISTORICO DO NEGOCIO
-- ----------------------------------------------------------
CREATE TABLE negocio_historico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    tipo ENUM('criacao','etapa','edicao','ganho','perda','tarefa','documento','interacao','proposta','pessoa','execucao','sistema')
        NOT NULL,
    descricao VARCHAR(500) NOT NULL,
    dados_json JSON NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historico_negocio (negocio_id, criado_em),
    KEY idx_historico_conta (conta_id, tipo, criado_em),
    CONSTRAINT fk_historico_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_historico_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_historico_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- TAREFAS
-- ----------------------------------------------------------
CREATE TABLE tarefas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(160) NOT NULL,
    descricao TEXT NULL,
    prazo DATETIME NULL,
    status ENUM('pendente','concluida','cancelada') NOT NULL DEFAULT 'pendente',
    responsavel_id BIGINT UNSIGNED NOT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    concluido_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tarefas_agenda (conta_id, responsavel_id, status, prazo),
    KEY idx_tarefas_negocio (negocio_id, status, prazo),
    CONSTRAINT fk_tarefas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tarefas_criador FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- DOCUMENTOS
-- ----------------------------------------------------------
CREATE TABLE documentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    nome_armazenado VARCHAR(64) NOT NULL,
    caminho VARCHAR(255) NOT NULL,
    mime VARCHAR(120) NOT NULL,
    extensao VARCHAR(8) NOT NULL,
    tamanho INT UNSIGNED NOT NULL,
    enviado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documentos_arquivo (conta_id, nome_armazenado),
    KEY idx_documentos_negocio (negocio_id, excluido_em),
    CONSTRAINT fk_documentos_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_documentos_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_documentos_usuario FOREIGN KEY (enviado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- PROPOSTAS
-- ----------------------------------------------------------
CREATE TABLE propostas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    descricao TEXT NOT NULL,
    condicao_pagamento VARCHAR(160) NULL,
    valor DECIMAL(12,2) NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_propostas_negocio (negocio_id, criado_em),
    CONSTRAINT fk_propostas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_propostas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_propostas_usuario FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_propostas_valor CHECK (valor IS NULL OR valor >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- INTERACOES (WHATSAPP MANUAL)
-- ----------------------------------------------------------
CREATE TABLE interacoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    canal ENUM('whatsapp') NOT NULL DEFAULT 'whatsapp',
    resumo TEXT NOT NULL,
    data_interacao DATETIME NOT NULL,
    criado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_interacoes_negocio (negocio_id, data_interacao),
    CONSTRAINT fk_interacoes_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_interacoes_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_interacoes_usuario FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- PESSOAS DO NEGOCIO
-- ----------------------------------------------------------
CREATE TABLE negocio_pessoas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(180) NULL,
    telefone VARCHAR(20) NULL,
    cargo VARCHAR(80) NULL,
    principal TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pessoas_negocio (negocio_id),
    CONSTRAINT fk_pessoas_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pessoas_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- EXECUCOES DE SERVICO
-- ----------------------------------------------------------
CREATE TABLE execucoes_servico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    negocio_id BIGINT UNSIGNED NOT NULL,
    servico_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    responsavel_id BIGINT UNSIGNED NOT NULL,
    status ENUM('planejado','em_execucao','pausado','concluido','cancelado') NOT NULL DEFAULT 'planejado',
    prazo DATE NULL,
    iniciado_em DATETIME NULL,
    concluido_em DATETIME NULL,
    observacoes TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_execucao_negocio (negocio_id),
    KEY idx_execucao_conta (conta_id, status, prazo),
    KEY idx_execucao_responsavel (conta_id, responsavel_id, status),
    CONSTRAINT fk_execucao_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucao_negocio FOREIGN KEY (negocio_id)
        REFERENCES negocios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_execucao_servico FOREIGN KEY (servico_id)
        REFERENCES servicos (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucao_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_execucao_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- HISTORICO DE PORTE
-- ----------------------------------------------------------
CREATE TABLE porte_historico (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    porte_anterior ENUM('MEI','ME','EPP') NOT NULL,
    porte_novo ENUM('MEI','ME','EPP') NOT NULL,
    ramo_anterior ENUM('servicos','industria') NOT NULL,
    ramo_novo ENUM('servicos','industria') NOT NULL,
    usuarios_ativos SMALLINT UNSIGNED NOT NULL,
    convites_pendentes SMALLINT UNSIGNED NOT NULL,
    dados_revalidados_em DATETIME NOT NULL,
    alterado_por BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_porte_conta (conta_id, criado_em),
    CONSTRAINT fk_porte_conta FOREIGN KEY (conta_id)
        REFERENCES contas (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_porte_usuario FOREIGN KEY (alterado_por)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- RATE LIMITS
-- ----------------------------------------------------------
CREATE TABLE rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    chave VARCHAR(160) NOT NULL,
    janela_inicio DATETIME NOT NULL,
    contador INT UNSIGNED NOT NULL DEFAULT 1,
    bloqueado_ate DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rate_chave_janela (chave, janela_inicio),
    KEY idx_rate_limpeza (janela_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 9. Segurança, permissões e privacidade

### 9.1 Princípios e modelo de ameaças

1. **Negar por padrão:** rota sem regra explícita de permissão é negada.
2. **Servidor é a fonte da verdade:** a interface apenas reflete o que o servidor autorizou.
3. **Defesa em profundidade:** validação de entrada, autorização, escopo de conta e presenter.
4. **Menor privilégio:** colaborador começa sem editar/excluir/fechar e sem ver valores.
5. **Não confiar no cliente:** `conta_id`, `papel`, permissões, `responsavel_id` e valores nunca vêm do formulário.

| Ameaça | Controle principal | Onde |
| --- | --- | --- |
| SQL injection | PDO com prepared statements; `ORDER BY` por whitelist | Repositories |
| XSS | Escape na saída, CSP, `textContent`, sem `innerHTML` com dados | Views/JS |
| CSRF | Token de sessão + `hash_equals` + SameSite | `CsrfMiddleware` |
| Session fixation | Regeneração no login e a cada 15 min | `SessionMiddleware` |
| Sequestro de sessão | Cookie `HttpOnly`, `Secure`, `SameSite=Lax`, timeouts | Sessão |
| Enumeração de contas | Mensagens genéricas e hash dummy | `AuthService` |
| IDOR | `conta_id` da sessão em toda consulta; 404 cross-account | Repositories |
| Escalada de privilégio | Gate por papel/permissão no servidor | `PermissionService` |
| Upload malicioso | Whitelist de MIME/extensão, nome aleatório, pasta bloqueada | `DocumentService` |
| Clickjacking | `X-Frame-Options: DENY` + `frame-ancestors 'none'` | Headers |
| Força bruta | Rate limit por e-mail/IP e por IP | `RateLimitMiddleware` |
| Mass assignment | Mapeamento explícito de campos por serviço | Services |
| Open redirect | Apenas caminhos internos validados | `AuthService` |
| Path traversal | Nome armazenado aleatório + `realpath` dentro da base | `DocumentService` |
| Vazamento de erros | `display_errors=Off`, página 500 genérica | bootstrap |
| Dados sensíveis em log | Redigir senha, código, token e valores | `Logger` |

### 9.2 Entrada, SQL e saída

- Conexão PDO:
  - `ATTR_ERRMODE => ERRMODE_EXCEPTION`;
  - `ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC`;
  - `ATTR_EMULATE_PREPARES => false`;
  - charset `utf8mb4` no DSN.
- Toda consulta com dados variáveis usa `prepare()`/`execute()`; nomes de tabela/coluna vêm de constantes, nunca do request.
- `ORDER BY` e `LIMIT` usam mapa de whitelist:

```php
$ordenacao = [
    'nome' => 'c.nome',
    'cidade' => 'c.cidade',
    'criado' => 'c.criado_em',
][$request->query('ordenar', 'nome')] ?? 'c.nome';
```

- `LIKE` escapa `%`, `_` e `\` antes de montar o parâmetro.
- `IN (...)` é montado com um placeholder por item.
- Saída HTML sempre por `e()`:

```php
function e(?string $valor): string {
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

- JSON usa `json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)`.
- URLs dinâmicas usam `rawurlencode()`.
- Proibido `eval()`, `unserialize()` de dados do usuário e SQL concatenado.

### 9.3 CSRF

- Token de 32 bytes (`random_bytes(32)`) mantido na sessão.
- Enviado em `<input type="hidden" name="_csrf">` e no header `X-CSRF-Token` para `fetch`.
- Validado em todo `POST`/`PUT`/`PATCH`/`DELETE` com `hash_equals()`; `GET`/`HEAD` não alteram estado.
- Rotação: criado no início da sessão, renovado no login e a cada 30 minutos; **não** rotaciona a cada POST para não quebrar abas concorrentes. A resposta JSON devolve o token vigente.
- Defesa adicional: `SameSite=Lax` e validação de `Origin`/`Referer` quando presentes.
- Falha retorna `419` (HTML ou JSON `CSRF_INVALID`), registra log e não executa a ação.
- Formulários com upload usam o mesmo token; links de ação destrutiva são `POST`, nunca `GET`.

### 9.4 Sessão e cookies

| Parâmetro | Valor |
| --- | --- |
| Nome | `BLUEBOX_SESSID` |
| `HttpOnly` | `1` |
| `SameSite` | `Lax` |
| `Secure` | `1` quando HTTPS |
| `use_strict_mode` | `1` |
| `use_only_cookies` | `1` |
| `cookie_lifetime` | `0` (sessão do navegador) |
| `gc_maxlifetime` | `28800` (8 h) |
| Idle timeout | 30 min |
| Timeout absoluto | 8 h |
| Regeneração de ID | Login, troca de senha e a cada 15 min |
| Invalidação em massa | `usuarios.session_version` |

- `SessionMiddleware` inicia a sessão antes de qualquer saída, valida `last_activity` e `created_at` e destrói a sessão expirada.
- `AuthMiddleware` recarrega usuário e conta **a cada request**; status, `session_version`, papel e permissões são sempre lidos do banco (RN10).
- Logout limpa dados, regenera o ID e expira o cookie.
- Troca/reset de senha, remoção de colaborador e bloqueio de conta incrementam `session_version`, derrubando sessões antigas.

### 9.5 Senhas

- Mínimo **12** e máximo **128** caracteres.
- Exige ao menos 1 maiúscula, 1 minúscula, 1 número e 1 caractere especial.
- Proibidos: `"`, `'`, `\`, `<`, `>`.
- Rejeitar senha igual ao e-mail, nome ou sobrenome.
- Hash com `PASSWORD_ARGON2ID` quando disponível; fallback `PASSWORD_DEFAULT` (bcrypt).
- `password_needs_rehash()` após login bem-sucedido.
- Nunca registrar senha, hash, código ou token em log.
- Login executa `password_verify()` contra um hash dummy quando o e-mail não existe, equalizando o tempo de resposta.

### 9.6 Rate limiting

| Chave | Limite | Janela | Bloqueio |
| --- | --- | --- | --- |
| `login:e:<sha256(email)>:ip:<ip>` | 5 tentativas | 15 min | 15 min |
| `login:ip:<ip>` | 20 tentativas | 15 min | 15 min |
| `cadastro:ip:<ip>` | 3 cadastros | 1 h | 1 h |
| `confirmacao:reenvio:<usuario>` | 5 reenvios | 24 h | até o próximo dia |
| `confirmacao:tentativas:<registro>` | 5 tentativas | por código | invalida o código |
| `recuperacao:e:<sha256(email)>:ip:<ip>` | 5 solicitações | 1 h | 1 h |
| `recuperacao:tentativas:<registro>` | 5 tentativas | por código | invalida o código |
| `convite:conta:<id>` | 20 convites | 24 h | 24 h |
| `upload:usuario:<id>` | 30 uploads | 1 h | 1 h |
| `relatorios:usuario:<id>` | 60 requisições | 1 min | 1 min |
| `padrao:ip:<ip>` | 120 requisições | 1 min | 1 min |

- O e-mail nunca é gravado em texto puro na chave: usa-se `hash('sha256', mb_strtolower($email))`.
- Implementação atômica com `INSERT ... ON DUPLICATE KEY UPDATE contador = contador + 1`.
- Limpeza de registros com mais de 48 h em 1% das requisições ou rotina diária.
- Resposta `429` com `Retry-After` e mensagem amigável.

### 9.7 Cabeçalhos e exposição de arquivos

Cabeçalhos enviados pelo PHP (ou `.htaccess`):

```text
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';
  img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none';
  base-uri 'self'; form-action 'self'; frame-ancestors 'none'
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=()
```

- `style-src 'unsafe-inline'` é aceito apenas porque não há CSS controlado pelo usuário; scripts inline são proibidos (dados vão em `data-*`).
- `.htaccess` raiz: `Options -Indexes`, rewrite para `index.php`, `display_errors Off`.
- Pastas `backend/`, `bin/`, `database/`, `docs/` e `storage/` têm `.htaccess` com `Require all denied` (defesa extra além do rewrite).
- `storage/` fica fora do fluxo público; downloads passam por controller.
- Respostas de erro não exibem stack trace, SQL ou caminho absoluto.

### 9.8 Autorização e matriz de permissões

Fluxo de decisão por requisição:

```text
Rota → papel → permissão específica → escopo de conta → vínculo (dono) → presenter
```

Implementação de referência:

```php
final class PermissionService
{
    public static function can(Usuario $u, string $acao): bool
    {
        if ($u->papel === 'administrador') {
            return true;
        }

        return match ($acao) {
            'negocio.criar', 'negocio.mover',
            'tarefa.criar', 'tarefa.editar', 'tarefa.excluir',
            'documento.enviar', 'documento.baixar', 'documento.excluir',
            'interacao.criar', 'pessoa.criar', 'pessoa.excluir',
            'cliente.ler', 'servico.ler', 'relatorio.operacional' => true,
            'negocio.editar' => (bool) $u->pode_editar_negocio,
            'negocio.excluir' => (bool) $u->pode_excluir_negocio,
            'negocio.fechar' => (bool) $u->pode_fechar_negocio,
            default => false,
        };
    }
}
```

| Ação | Administrador | Colaborador padrão | Colaborador liberado | Verificação extra |
| --- | --- | --- | --- | --- |
| Ver painel | Sim (completo) | Sim (sem valores) | Sim (sem valores) | Presenter |
| Ver funil / mover etapa | Sim | Sim | Sim | Conta |
| Criar negócio | Sim | Sim | Sim | Cliente/responsável da conta |
| Editar negócio | Sim | Não | `pode_editar_negocio` | Conta |
| Excluir negócio | Sim | Não | `pode_excluir_negocio` | Conta |
| Ganho/perdido | Sim | Não | `pode_fechar_negocio` | Etapa + valor/motivo |
| Tarefas | Sim | Criar | Criar | Editar/excluir: criador ou admin |
| Documentos | Sim | Enviar/baixar | Enviar/baixar | Excluir: uploader ou admin |
| Interações/pessoas | Sim | Criar | Criar | Conta |
| Propostas | CRUD | Não | Não | Admin (contém valores) |
| Clientes | CRUD | Leitura | Leitura | Admin para escrita |
| Serviços | CRUD | Leitura | Leitura | Admin para escrita |
| Execuções | Editar | Leitura | Leitura | Admin |
| Relatórios | Todos | Operacionais próprios | Operacionais próprios | Sem valores |
| Equipe/conta/porte | Sim | Não | Não | Admin + revalidação |

- O colaborador **nunca** recebe a permissão de ver valores, mesmo com editar/excluir/fechar (RN19).
- Ações de escrita em clientes/serviços/execuções/configurações são bloqueadas no `PermissionMiddleware`, não apenas escondidas na tela.
- Tarefas, documentos e pessoas usam verificação de vínculo (`criado_por`/`enviado_por`) ou papel admin.
- Mudança de permissão tem efeito imediato porque o usuário é recarregado do banco a cada request.

### 9.9 Ocultação de valores (defesa em quatro camadas)

1. **SQL:** repositories de colaborador usam lista explícita de colunas sem `negocios.valor`, `servicos.valor_referencia`, `propostas.valor` e sem agregados financeiros.
2. **DTO:** `NegocioOperacional` não possui propriedades monetárias.
3. **Presenter:** `DealPresenter::forColaborador()` monta um array por whitelist; chaves desconhecidas são descartadas.
4. **Resposta:** JSON e HTML usam somente o DTO/presenter; nenhum valor é enviado e escondido por CSS.

Complementos:

- Relatórios operacionais não executam consultas de faturamento.
- Exportações (se houver) usam o mesmo presenter.
- O HTML e o JSON nunca contêm `valor`, `faturamento` e `previsao_ponderada` para colaborador.
- O colaborador pode ver a **contagem** de negócios e o status, mas não o valor nem o total.

### 9.10 Vagas e limite por porte

Limites (RN02/RN03):

| Porte | Serviços | Indústria |
| --- | --- | --- |
| MEI | 1 | 1 |
| ME | 9 | 19 |
| EPP | 49 | 99 |

Planos correspondentes (registro manual, sem checkout):

| Porte | `plano_codigo` | Nome exibido |
| --- | --- | --- |
| MEI | `mei` | Plano MEI |
| ME | `me` | Plano ME |
| EPP | `epp` | Plano EPP |

- `contas.plano_codigo` fica `NULL` durante o trial e é preenchido na ativação manual.
- Contagem: `colaboradores ativos + convites pendentes válidos`; o administrador não conta.
- `SeatService::assertDisponivel()`:
  1. inicia transação;
  2. `SELECT id FROM contas WHERE id = :conta FOR UPDATE`;
  3. expira convites vencidos (`status='pendente' AND expira_em <= NOW()`);
  4. conta ativos e pendentes;
  5. compara com o limite do porte/ramo;
  6. lança `SeatLimitException` com o motivo e a quantidade.
- O mesmo bloqueio é aplicado ao convidar e ao aceitar convite.
- Remover colaborador (`status='inativo'`, `session_version++`) libera a vaga; reenviar convite para e-mail inativo reativa o usuário.
- Alterar porte: exige os três checkboxes de revalidação, grava `porte_historico` e bloqueia se a equipe atual exceder o novo teto (RN23).
- Os limites MEI/ME/EPP e indústria são aplicados também em requisições diretas ao servidor.

### 9.11 Isolamento por conta

- `conta_id` vem **somente** da sessão autenticada; nunca de query, body ou header.
- Assinatura padrão dos repositories: `findById(int $id, int $contaId)`, `list(int $contaId, array $filtros)`.
- Todo `UPDATE`/`DELETE` inclui `AND conta_id = :conta_id`.
- Joins de negócio, cliente, serviço, usuário e documento repetem o filtro de conta.
- Recurso de outra conta retorna **404** (não 403), para não revelar existência.
- Download de documento valida `conta_id`, `negocio_id` e prefixo real do caminho.
- Toda rota com `{id}` valida o `conta_id` da sessão (US11/RN20).

### 9.12 Operações sensíveis e privacidade

- **Remover colaborador:** admin, não pode ser a si mesmo; último administrador é protegido; sessão do removido é invalidada; histórico permanece.
- **Alterar permissões:** admin; log de segurança com antes/depois.
- **Alterar porte:** admin + revalidação explícita + recálculo do limite.
- **Excluir conta:** admin + senha + digitação de `EXCLUIR`; status vira `bloqueado` e `exclusao_solicitada_em` é gravado; acesso é encerrado.
- **Purga:** após 30 dias, rotina `bin/purge-accounts.php` anonimiza/remove dados pessoais e arquivos; logs de segurança são mantidos sem dados pessoais.
- **LGPD:** consentimento registrado no cadastro, coleta mínima (nome, e-mail, WhatsApp, empresa), exclusão sob solicitação, sem compartilhamento com terceiros.
- **Logs:** `storage/logs/security.log` registra ator, conta, ação, alvo, IP e horário; nunca senha, código, token ou valor.
- **Fora do escopo:** alteração de e-mail pelo próprio usuário, 2FA, recuperação de conta por suporte e backup automatizado (documentar como evolução).

---

## 10. Relatórios, indicadores e cálculos

### 10.1 Definições gerais

- Fuso: `America/Sao_Paulo`.
- Período: intervalo **semiaberto** `[inicio, fim)`; o fim é o dia seguinte ao último dia selecionado.
- Filtros comuns: período, responsável, cliente, origem.
- Registros com `excluido_em` preenchido são ignorados.
- Dinheiro calculado em centavos (`Money`) e formatado em BRL; percentuais com 1 casa; médias com 1 casa.
- Divisão por zero retorna `0` e a interface mostra `—`.
- Comparação com período anterior: mesmo tamanho imediatamente antes; variação `(atual - anterior) / anterior * 100`; sem base, mostrar `—`.

### 10.2 Fórmulas

| Indicador | Fórmula | Filtro | Visibilidade |
| --- | --- | --- | --- |
| Faturamento | `SUM(valor)` de negócios `ganho` | `data_fechamento` no período | Admin |
| Negócios ganhos | `COUNT(*)` `ganho` | `data_fechamento` no período | Ambos (contagem) |
| Ticket médio | `faturamento / ganhos` | Período | Admin |
| Conversão | `ganhos / (ganhos + perdidos) * 100` | Fechados no período | Admin |
| Previsão ponderada | `SUM(valor * probabilidade_etapa / 100)` | `aberto`, `previsao_fechamento` no período | Admin |
| Ciclo médio | `AVG(data_fechamento - criado_em)` em dias | `ganho` no período | Admin |
| Tempo de resposta | `AVG(primeiro_evento - criado_em)` em horas | Negócios criados no período | Ambos (escopo próprio) |
| Novos leads | `COUNT(*)` por `criado_em` | Período | Ambos (escopo próprio) |
| Negócios por etapa | `COUNT(*)` agrupado por `etapa` | `aberto` + filtros | Ambos (escopo próprio) |
| Ranking por vendedor | `ganhos`, `faturamento`, `conversão`, `ticket` por `responsavel_id` | Fechados no período | Admin |
| Motivos de perda | `COUNT(*)` por `motivo_perda` | `perdido` no período | Admin |
| Serviços em execução | `COUNT(*)` por status | Snapshot | Ambos |
| Concluídos no mês | `COUNT(*)` `concluido` | `concluido_em` no mês | Ambos |
| Evolução do funil | Criados, ganhos e perdidos por mês | Últimos 12 meses | Admin (valores) / colaborador (contagens próprias) |
| Comparativo entre anos | Faturamento por mês em cada ano | Anos selecionados | Admin |

Probabilidades por etapa (D-20):

| Etapa | Probabilidade |
| --- | --- |
| Prospecção | 10% |
| Qualificação | 25% |
| Envio de proposta | 40% |
| Reunião agendada | 60% |
| Negociação | 80% |
| Fechamento | 90% |

### 10.3 KPIs do painel

| Card | Cálculo | Observação |
| --- | --- | --- |
| Faturamento do mês | Soma dos ganhos com `data_fechamento` no mês | Admin |
| Negócios ganhos no mês | Contagem de ganhos | Ambos (sem valor) |
| Novos leads no mês | Negócios criados no mês | Ambos |
| Conversão do mês | Ganhos / fechados | Admin |
| Ticket médio | Faturamento / ganhos | Admin |
| Previsão ponderada | Abertos com previsão no mês × probabilidade | Admin |
| Serviços em execução | Execuções `em_execucao`/`pausado` | Ambos |
| Concluídos no mês | Execuções concluídas no mês | Ambos |
| Atividades do dia | Tarefas pendentes com prazo hoje + negócios com previsão hoje | Ambos |
| Inteligência comercial | Negócios parados há mais de 15 dias, top motivos de perda e fechamentos nos próximos 7 dias | Admin vê valores; colaborador vê contagens |

### 10.4 Consultas de referência

Faturamento e ganhos:

```sql
SELECT COALESCE(SUM(valor), 0) AS faturamento,
       COUNT(*) AS ganhos
FROM negocios
WHERE conta_id = :conta_id
  AND status = 'ganho'
  AND excluido_em IS NULL
  AND data_fechamento >= :inicio
  AND data_fechamento < :fim;
```

Conversão:

```sql
SELECT SUM(status = 'ganho')   AS ganhos,
       SUM(status = 'perdido') AS perdidos
FROM negocios
WHERE conta_id = :conta_id
  AND status IN ('ganho', 'perdido')
  AND excluido_em IS NULL
  AND data_fechamento >= :inicio
  AND data_fechamento < :fim;
```

Previsão ponderada:

```sql
SELECT COALESCE(SUM(valor * CASE etapa
         WHEN 'prospeccao'       THEN 0.10
         WHEN 'qualificacao'     THEN 0.25
         WHEN 'envio_proposta'   THEN 0.40
         WHEN 'reuniao_agendada' THEN 0.60
         WHEN 'negociacao'       THEN 0.80
         WHEN 'fechamento'       THEN 0.90
       END), 0) AS previsao
FROM negocios
WHERE conta_id = :conta_id
  AND status = 'aberto'
  AND excluido_em IS NULL
  AND previsao_fechamento >= :inicio
  AND previsao_fechamento < :fim;
```

Tempo de resposta (primeira interação ou primeira mudança de etapa):

```sql
SELECT AVG(TIMESTAMPDIFF(HOUR, n.criado_em, h.primeiro_evento)) AS horas
FROM negocios n
JOIN (
    SELECT negocio_id, MIN(criado_em) AS primeiro_evento
    FROM negocio_historico
    WHERE tipo IN ('etapa', 'interacao')
    GROUP BY negocio_id
) h ON h.negocio_id = n.id
WHERE n.conta_id = :conta_id
  AND n.excluido_em IS NULL
  AND n.criado_em >= :inicio
  AND n.criado_em < :fim
  AND h.primeiro_evento > n.criado_em;
```

Ciclo médio:

```sql
SELECT AVG(TIMESTAMPDIFF(HOUR, criado_em, data_fechamento)) / 24 AS dias
FROM negocios
WHERE conta_id = :conta_id
  AND status = 'ganho'
  AND excluido_em IS NULL
  AND data_fechamento >= :inicio
  AND data_fechamento < :fim;
```

Ranking:

```sql
SELECT u.id, u.nome, u.sobrenome,
       COUNT(*) AS ganhos,
       COALESCE(SUM(n.valor), 0) AS faturamento
FROM negocios n
JOIN usuarios u ON u.id = n.responsavel_id AND u.conta_id = n.conta_id
WHERE n.conta_id = :conta_id
  AND n.status = 'ganho'
  AND n.excluido_em IS NULL
  AND n.data_fechamento >= :inicio
  AND n.data_fechamento < :fim
GROUP BY u.id, u.nome, u.sobrenome
ORDER BY faturamento DESC;
```

Motivos de perda:

```sql
SELECT COALESCE(NULLIF(motivo_perda, ''), 'Não informado') AS motivo,
       COUNT(*) AS total
FROM negocios
WHERE conta_id = :conta_id
  AND status = 'perdido'
  AND excluido_em IS NULL
  AND data_fechamento >= :inicio
  AND data_fechamento < :fim
GROUP BY motivo
ORDER BY total DESC;
```

### 10.5 Execução e desempenho

- Cada card/tabela executa **uma** consulta agregada; nada de laço por negócio (sem N+1).
- Ranking limitado aos 10 primeiros; listas paginadas em 20.
- Índices `(conta_id, status, data_fechamento)`, `(conta_id, status, previsao_fechamento)` e `(conta_id, responsavel_id, status)` sustentam os filtros.
- Relatórios não são cacheados no MVP; o volume do público-alvo (até 99 colaboradores) é compatível com agregação em tempo real.
- O endpoint `/relatorios/dados` retorna apenas os arrays necessários ao gráfico, com valores condicionados ao papel.

### 10.6 Exemplo numérico de validação

Cenário: no mês, 10 negócios ganhos somando `R$ 50.000,00`, 5 perdidos e 3 abertos.

- Conversão = `10 / (10 + 5) * 100 = 66,7%`.
- Ticket médio = `50.000 / 10 = R$ 5.000,00`.
- Previsão: se os 3 abertos valem `R$ 10.000,00` em Negociação (80%), `R$ 5.000,00` em Proposta (40%) e `R$ 2.000,00` em Prospecção (10%), previsão = `8.000 + 2.000 + 200 = R$ 10.200,00`.
- Tempo de resposta: se os primeiros eventos ocorreram em 2 h, 6 h e 10 h, média = `6 h`.
- Nenhum total financeiro aparece para colaborador; apenas as contagens.

## 11. Validação de entrada

### 11.1 Regras gerais

- Validação **sempre no servidor**; o HTML pode usar `required`, `maxlength` e `pattern` apenas como ajuda.
- Normalizar antes de validar: `trim`, colapsar espaços, e-mail em minúsculas, telefone/CNPJ/documento só dígitos, valor decimal com vírgula convertido para centavos.
- Erros são devolvidos por campo, com a primeira mensagem; o formulário preserva os dados válidos e nunca reexibe senha.
- Em caso de erro, o servidor responde `422` (JSON) ou re-renderiza a página com `403`/`422` visual e foco no primeiro campo inválido.
- Nenhuma regra de negócio é aplicada apenas no JavaScript.

### 11.2 Tabela de validação

| Campo / ação | Regras | Mensagem principal |
| --- | --- | --- |
| `nome`, `sobrenome` | Obrigatório; 2–80 caracteres; letras, espaço, hífen e apóstrofo | “Informe um nome válido.” |
| `email` | Obrigatório; ≤180; `filter_var`; minúsculas; único global | “Informe um e-mail válido.” / “Este e-mail já está em uso.” |
| `whatsapp` | Obrigatório; 10–11 dígitos após máscara | “Informe um WhatsApp válido com DDD.” |
| `senha` | 12–128; maiúscula, minúscula, número e especial; proibidos `"'\<>`; diferente de e-mail/nome | “A senha não atende à política mínima.” |
| `senha_confirmacao` | Igual à senha | “As senhas não conferem.” |
| `termos` | Marcado | “É necessário aceitar os termos.” |
| `nome_empresa` | Obrigatório; 2–160 | “Informe o nome da empresa.” |
| `cnpj` | 14 dígitos; `Cnpj::validate()`; único | “CNPJ inválido.” / “Este CNPJ já está cadastrado.” |
| `segmento` | Obrigatório; 2–80 | “Informe o segmento.” |
| `porte` | `MEI`, `ME` ou `EPP` | “Selecione um porte válido.” |
| `ramo_atividade` | `servicos` ou `industria` | “Selecione o ramo de atividade.” |
| `cidade` | Obrigatório; 2–120 | “Informe a cidade.” |
| `uf` | 2 letras; UF válida | “Selecione a UF.” |
| `codigo` (e-mail/reset) | 6 dígitos; não expirado; não usado; ≤5 tentativas; hash | “Código inválido ou expirado.” |
| Login | E-mail + senha; mensagem genérica; rate limit | “E-mail ou senha incorretos.” |
| `nova_senha` | Política de senha; diferente da atual | “A nova senha não atende à política.” |
| Convite (`email`) | Válido; diferente do admin; sem usuário ativo; sem convite pendente; vaga disponível | “Não foi possível convidar: limite de vagas atingido.” |
| `titulo` do negócio | Obrigatório; 3–160 | “Informe o nome do negócio.” |
| `cliente_id` | Existe, ativo e da mesma conta | “Selecione um cliente válido.” |
| `responsavel_id` | Usuário ativo da conta | “Selecione um responsável válido.” |
| `etapa` | Uma das 6 etapas | “Selecione uma etapa válida.” |
| `origem` | `indicacao`, `instagram`, `whatsapp`, `site`, `outro` | “Selecione a origem.” |
| `previsao_fechamento` | Data válida; na criação ≥ hoje; ≤ 5 anos | “Informe uma previsão de fechamento válida.” |
| `valor` | Opcional; 0,01–999.999.999,99; 2 casas; apenas admin; obrigatório para ganhar | “Informe um valor válido.” |
| `motivo_perda` | Obrigatório ao perder; 3–255 | “Informe o motivo da perda.” |
| `concorrente` | Opcional; ≤160 | “Concorrente muito longo.” |
| `condicao_pagamento` | Opcional; ≤160 | “Condição de pagamento muito longa.” |
| Cliente — `nome` | Obrigatório; 2–160 | “Informe o nome do cliente.” |
| Cliente — `email` | Opcional; válido; ≤180 | “Informe um e-mail válido.” |
| Cliente — `telefone` | Opcional; 10–11 dígitos | “Informe um telefone válido.” |
| Cliente — `documento` | Opcional; CPF (11) ou CNPJ (14) válido; único por conta | “Documento inválido.” |
| Cliente — `cidade`/`uf` | Opcionais; UF válida | “UF inválida.” |
| Serviço — `nome` | Obrigatório; 2–120 | “Informe o nome do serviço.” |
| Serviço — `valor_referencia` | Opcional; ≥ 0; 2 casas | “Informe um valor de referência válido.” |
| Tarefa — `titulo` | Obrigatório; 3–160 | “Informe o título da tarefa.” |
| Tarefa — `prazo` | Opcional; data/hora válida | “Informe um prazo válido.” |
| Proposta — `descricao` | Obrigatório; 3–2.000 | “Descreva a proposta.” |
| Proposta — `valor` | Opcional; ≥ 0; 2 casas | “Informe um valor válido.” |
| Interação — `resumo` | Obrigatório; 3–2.000 | “Descreva a interação.” |
| Interação — `data_interacao` | Válida; não futura | “A data da interação não pode ser futura.” |
| Pessoa — `nome` | Obrigatório; 2–120 | “Informe o nome do contato.” |
| Pessoa — `email`/`telefone` | Opcionais; válidos | “Contato inválido.” |
| Upload | ≤5 MB; PDF/PNG/JPG/DOCX; MIME real; `is_uploaded_file` | “Arquivo inválido ou acima de 5 MB.” |
| Filtros/listas | `pagina` ≥1; `por_pagina` ∈ {20, 30}; ordenação por whitelist; datas válidas | “Filtro inválido.” |
| Alteração de porte | Novo porte válido; 3 checkboxes; equipe ≤ novo limite | “Remova colaboradores antes de reduzir o porte.” |
| Exclusão da conta | Senha correta + texto `EXCLUIR` | “Confirmação inválida.” |

### 11.3 Normalização e mensagens

- CNPJ, CPF e telefone são persistidos apenas com dígitos; a máscara é aplicada na exibição.
- Valores aceitam `1.234,56` e `1234.56`; a conversão para centavos ocorre antes da validação.
- Datas aceitam `dd/mm/aaaa` na interface e são convertidas para `Y-m-d` no servidor.
- Mensagens de login e recuperação são genéricas para evitar enumeração.
- O resumo de erros aparece no topo do formulário com links para os campos.

---

## 12. Dados de exemplo (seed)

### 12.1 Objetivo

O seed precisa permitir demonstrar:

- os três portes (MEI, ME e EPP) e o limite de indústria;
- trial ativo, conta ativa e conta bloqueada por trial expirado;
- administrador, colaborador padrão e colaborador com todas as permissões;
- convite pendente reservando a única vaga de uma conta MEI;
- negócios nas 6 etapas, ganhos e perdidos em meses diferentes;
- tarefas, documentos, propostas, interações, pessoas e execuções;
- relatórios com dados suficientes para conversão, faturamento, ranking e tempo de resposta.

### 12.2 Contas e usuários

| Conta | Porte / ramo | Status | Uso de vagas | Usuários |
| --- | --- | --- | --- | --- |
| 1 — Ateliê Aurora Design | ME / serviços | Trial (10 dias restantes) | 2 de 9 | Rafael (admin), Ana (colaboradora padrão), Bruno (colaborador com editar/excluir/fechar) |
| 2 — Oficina Norte | MEI / serviços | Ativo | 0 ativos + 1 convite pendente = 1 de 1 | Carla (admin) |
| 3 — Metalúrgica Horizonte | EPP / indústria | Bloqueado (trial expirado) | 0 de 99 | Diego (admin) |

### 12.3 Credenciais de demonstração

Senha de todos os usuários: `BlueBox@2026!`

| E-mail | Papel | Conta |
| --- | --- | --- |
| `rafael@aurora.test` | Administrador | Ateliê Aurora |
| `ana@aurora.test` | Colaboradora padrão | Ateliê Aurora |
| `bruno@aurora.test` | Colaborador com todas as permissões | Ateliê Aurora |
| `carla@oficina.test` | Administradora | Oficina Norte |
| `diego@metalhorizonte.test` | Administrador | Metalúrgica Horizonte |

Convite de demonstração: `/convite/demo-maria-2026` (e-mail `maria@oficina.test`, expira em 36 h).

> O hash abaixo corresponde a `BlueBox@2026!` com bcrypt e deve ser usado apenas no seed local. Em produção, cada senha é gerada no cadastro.

```text
$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..
```

### 12.4 Seed SQL

> Este bloco é anexado ao final de `database/database.sql`, depois do schema da §8.5. O arquivo é destrutivo (recria as tabelas) e não deve ser executado em produção.

```sql
-- ==========================================================
-- SEED DE DEMONSTRACAO
-- Senha de todos os usuarios: BlueBox@2026!
-- ==========================================================
SET @senha_demo = '$2y$10$BNwGA8LX.KZS.V9fi4d7XuKBlKMD2Pf6Vz.BIjrOQEmpJNz8Cw8..';

INSERT INTO contas
    (id, nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf,
     status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde, criado_em)
VALUES
    (1, 'Ateliê Aurora Design', '11222333000181', 'Design e comunicação', 'ME', 'servicos',
     'São Paulo', 'SP', 'trial', NULL,
     DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), NULL,
     DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (2, 'Oficina Norte', '11444777000161', 'Manutenção automotiva', 'MEI', 'servicos',
     'Belo Horizonte', 'MG', 'ativo', 'mei',
     DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY),
     DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (3, 'Metalúrgica Horizonte', '98765432000198', 'Metalurgia', 'EPP', 'industria',
     'Joinville', 'SC', 'bloqueado', NULL,
     DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), NULL,
     DATE_SUB(NOW(), INTERVAL 20 DAY));

INSERT INTO usuarios
    (id, conta_id, nome, sobrenome, email, whatsapp, senha_hash, papel, status,
     pode_editar_negocio, pode_excluir_negocio, pode_fechar_negocio,
     email_confirmado_em, criado_em)
VALUES
    (1, 1, 'Rafael', 'Almeida', 'rafael@aurora.test', '11987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (2, 1, 'Ana', 'Souza', 'ana@aurora.test', '11987654322', @senha_demo,
     'colaborador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (3, 1, 'Bruno', 'Lima', 'bruno@aurora.test', '11987654323', @senha_demo,
     'colaborador', 'ativo', 1, 1, 1, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (4, 2, 'Carla', 'Mendes', 'carla@oficina.test', '31987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (5, 3, 'Diego', 'Rocha', 'diego@metalhorizonte.test', '47987654321', @senha_demo,
     'administrador', 'ativo', 0, 0, 0, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY));

INSERT INTO convites
    (id, conta_id, email, nome, token_hash, status, expira_em, vaga_reservada, criado_por, criado_em)
VALUES
    (1, 2, 'maria@oficina.test', 'Maria Prado',
     '927882fcc28cd5d918e018e6eb0e858cf26fc82b352f370dae00d03b96a3c23c',
     'pendente', DATE_ADD(NOW(), INTERVAL 36 HOUR), 1, 4, DATE_SUB(NOW(), INTERVAL 12 HOUR));

INSERT INTO clientes
    (id, conta_id, nome, email, telefone, documento, cidade, uf, criado_por, criado_em)
VALUES
    (1, 1, 'Construtora Vega', 'contato@vega.test', '1133334444', NULL, 'São Paulo', 'SP', 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 1, 'Studio Lume', 'oi@lume.test', '1933334444', NULL, 'Campinas', 'SP', 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
    (3, 1, 'Padaria Bom Dia', 'bomdia@padaria.test', '1333334444', NULL, 'Santos', 'SP', 2, DATE_SUB(NOW(), INTERVAL 25 DAY)),
    (4, 1, 'Clínica Sereno', 'contato@sereno.test', '1133335555', NULL, 'São Paulo', 'SP', 1, DATE_SUB(NOW(), INTERVAL 22 DAY)),
    (5, 1, 'Escola Criativa', 'secretaria@criativa.test', '1133336666', NULL, 'Osasco', 'SP', 2, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (6, 1, 'Restaurante Maré', 'reservas@mare.test', '1333337777', NULL, 'Guarujá', 'SP', 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),
    (7, 2, 'Oficina Bairro', 'contato@oficinabairro.test', '3133334444', NULL, 'Belo Horizonte', 'MG', 4, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (8, 2, 'Moto Peças Silva', 'silva@motopecas.test', '3133335555', NULL, 'Contagem', 'MG', 4, DATE_SUB(NOW(), INTERVAL 15 DAY)),
    (9, 2, 'Transportes Rota', 'rota@transportes.test', '3133336666', NULL, 'Belo Horizonte', 'MG', 4, DATE_SUB(NOW(), INTERVAL 10 DAY));

INSERT INTO servicos (id, conta_id, nome, descricao, valor_referencia, ativo, criado_em)
VALUES
    (1, 1, 'Identidade visual', 'Logo, paleta, tipografia e manual básico.', 4500.00, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 1, 'Site institucional', 'Site responsivo de até 6 páginas.', 8000.00, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (3, 1, 'Gestão de redes sociais', 'Planejamento e 12 posts por mês.', 2500.00, 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
    (4, 1, 'Consultoria de marca', 'Diagnóstico e plano de posicionamento.', 6000.00, 1, DATE_SUB(NOW(), INTERVAL 26 DAY)),
    (5, 2, 'Manutenção preventiva', 'Revisão completa com troca de óleo.', 350.00, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (6, 2, 'Diagnóstico elétrico', 'Verificação de bateria, alternador e partida.', 180.00, 1, DATE_SUB(NOW(), INTERVAL 18 DAY));

INSERT INTO negocios
    (id, conta_id, titulo, cliente_id, responsavel_id, servico_id, valor, etapa, origem,
     previsao_fechamento, status, motivo_perda, concorrente, condicao_pagamento,
     data_fechamento, fechado_por, criado_por, criado_em)
VALUES
    (1, 1, 'Identidade visual — Construtora Vega', 1, 1, 1, 4500.00, 'prospeccao', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (2, 1, 'Site institucional — Studio Lume', 2, 2, 2, 8000.00, 'prospeccao', 'instagram',
     DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (3, 1, 'Social media — Padaria Bom Dia', 3, 2, 3, 2500.00, 'qualificacao', 'whatsapp',
     DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 2,
     DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (4, 1, 'Consultoria — Clínica Sereno', 4, 1, 4, 6000.00, 'envio_proposta', 'site',
     DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 7 DAY)),
    (5, 1, 'Rebranding — Escola Criativa', 5, 3, 1, 12000.00, 'reuniao_agendada', 'indicacao',
     DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 3,
     DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (6, 1, 'Site + social — Restaurante Maré', 6, 2, 2, 10500.00, 'negociacao', 'instagram',
     DATE_ADD(CURDATE(), INTERVAL 8 DAY), 'aberto', NULL, NULL, '3x sem juros', NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (7, 1, 'Identidade visual — Construtora Vega (fase 2)', 1, 1, 1, 3000.00, 'fechamento', 'outro',
     DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 1,
     DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (8, 1, 'Site institucional — Studio Lume (2025)', 2, 2, 2, 7800.00, 'fechamento', 'site',
     DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'ganho', NULL, NULL, '50% + 50%',
     DATE_SUB(NOW(), INTERVAL 55 DAY), 1, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (9, 1, 'Social media — Padaria Bom Dia (mensal)', 3, 2, 3, 2500.00, 'fechamento', 'whatsapp',
     DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'ganho', NULL, NULL, 'mensal',
     DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 2, DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (10, 1, 'Consultoria — Clínica Sereno', 4, 1, 4, 6000.00, 'negociacao', 'site',
     DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'perdido', 'Preço acima do orçamento', 'Agência Norte',
     NULL, DATE_SUB(NOW(), INTERVAL 8 DAY), 1, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (11, 2, 'Revisão — Oficina Bairro', 7, 4, 5, 350.00, 'fechamento', 'indicacao',
     DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'ganho', NULL, NULL, 'à vista',
     DATE_SUB(NOW(), INTERVAL 1 DAY), 4, 4, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (12, 2, 'Diagnóstico — Moto Peças Silva', 8, 4, 6, 180.00, 'negociacao', 'whatsapp',
     DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'aberto', NULL, NULL, NULL, NULL, NULL, 4,
     DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (13, 2, 'Manutenção — Transportes Rota', 9, 4, 5, 700.00, 'prospeccao', 'site',
     DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'perdido', 'Cliente optou por oficina parceira', NULL,
     NULL, DATE_SUB(NOW(), INTERVAL 12 DAY), 4, 4, DATE_SUB(NOW(), INTERVAL 25 DAY));

INSERT INTO negocio_historico (conta_id, negocio_id, usuario_id, tipo, descricao, criado_em)
VALUES
    (1, 1, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (1, 1, 2, 'interacao', 'Cliente pediu portfólio e confirmou reunião.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 6 HOUR),
    (1, 2, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 3, 2, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (1, 3, 2, 'interacao', 'Primeiro contato por WhatsApp.', DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 3 HOUR),
    (1, 4, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
    (1, 4, 1, 'etapa', 'Etapa alterada de Prospecção para Envio de proposta.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 5, 3, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (1, 5, 3, 'etapa', 'Etapa alterada para Reunião agendada.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (1, 6, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (1, 6, 2, 'interacao', 'Reunião inicial; cliente quer site e social.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR),
    (1, 6, 2, 'etapa', 'Etapa alterada de Qualificação para Negociação.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (1, 6, 1, 'interacao', 'Enviado orçamento revisado.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 7, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (1, 8, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (1, 8, 1, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 55 DAY)),
    (1, 9, 2, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (1, 9, 1, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (1, 10, 1, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (1, 10, 1, 'perda', 'Negócio marcado como perdido: Preço acima do orçamento.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (2, 11, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (2, 11, 4, 'ganho', 'Negócio marcado como ganho.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 12, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (2, 13, 4, 'criacao', 'Negócio criado na etapa Prospecção.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
    (2, 13, 4, 'perda', 'Negócio marcado como perdido.', DATE_SUB(NOW(), INTERVAL 12 DAY));

INSERT INTO tarefas
    (id, conta_id, negocio_id, titulo, descricao, prazo, status, responsavel_id, criado_por, concluido_em, criado_em)
VALUES
    (1, 1, 1, 'Ligar para a Construtora Vega', 'Confirmar interesse e agendar visita.', TIMESTAMP(CURDATE(), '10:00:00'), 'pendente', 2, 1, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (2, 1, 3, 'Enviar proposta comercial', 'Incluir pacote de 12 posts.', DATE_ADD(NOW(), INTERVAL 2 DAY), 'pendente', 2, 1, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (3, 1, 6, 'Reunião de negociação', 'Apresentar orçamento revisado.', TIMESTAMP(CURDATE(), '15:00:00'), 'pendente', 1, 2, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (4, 1, 9, 'Follow-up pós-fechamento', 'Enviar pesquisa de satisfação.', DATE_SUB(NOW(), INTERVAL 1 DAY), 'concluida', 2, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO documentos
    (id, conta_id, negocio_id, nome_original, nome_armazenado, caminho, mime, extensao, tamanho, enviado_por, criado_em)
VALUES
    (1, 1, 6, 'briefing-mare.pdf', 'demo_doc_0001.pdf', '1/6/demo_doc_0001.pdf',
     'application/pdf', 'pdf', 24576, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (2, 1, 9, 'contrato-padaria.docx', 'demo_doc_0002.docx', '1/9/demo_doc_0002.docx',
     'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx', 18432, 1,
     DATE_SUB(NOW(), INTERVAL 10 DAY));

INSERT INTO propostas (id, conta_id, negocio_id, descricao, condicao_pagamento, valor, criado_por, criado_em)
VALUES
    (1, 1, 4, 'Diagnóstico de marca, oficinas e plano de posicionamento.', '50% na aprovação; 50% na entrega', 6000.00, 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (2, 1, 6, 'Site institucional e gestão de social media por 6 meses.', '3x sem juros', 10500.00, 1, DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO interacoes (id, conta_id, negocio_id, canal, resumo, data_interacao, criado_por, criado_em)
VALUES
    (1, 1, 1, 'whatsapp', 'Cliente pediu portfólio e confirmou reunião.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 6 HOUR, 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (2, 1, 6, 'whatsapp', 'Reunião inicial; cliente quer site e social.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR, 2, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (3, 1, 6, 'whatsapp', 'Enviado orçamento revisado.', DATE_SUB(NOW(), INTERVAL 2 DAY), 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (4, 1, 9, 'whatsapp', 'Aprovação do contrato pelo WhatsApp.', DATE_SUB(NOW(), INTERVAL 3 DAY), 2, DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO negocio_pessoas (id, conta_id, negocio_id, nome, email, telefone, cargo, principal, criado_em)
VALUES
    (1, 1, 6, 'Marina Costa', 'marina@mare.test', '13987654321', 'Gerente', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (2, 1, 6, 'Paulo Costa', 'paulo@mare.test', '13987654322', 'Proprietário', 0, DATE_SUB(NOW(), INTERVAL 6 DAY));

INSERT INTO execucoes_servico
    (id, conta_id, negocio_id, servico_id, cliente_id, responsavel_id, status, prazo,
     iniciado_em, concluido_em, observacoes, criado_em)
VALUES
    (1, 2, 11, 5, 7, 4, 'concluido', DATE_SUB(CURDATE(), INTERVAL 1 DAY),
     DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY),
     'Revisão concluída e veículo entregue.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (2, 1, 9, 3, 3, 2, 'em_execucao', DATE_ADD(CURDATE(), INTERVAL 25 DAY),
     DATE_SUB(NOW(), INTERVAL 2 DAY), NULL,
     'Calendário editorial aprovado; produção em andamento.', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO porte_historico
    (id, conta_id, porte_anterior, porte_novo, ramo_anterior, ramo_novo,
     usuarios_ativos, convites_pendentes, dados_revalidados_em, alterado_por, criado_em)
VALUES
    (1, 1, 'MEI', 'ME', 'servicos', 'servicos', 2, 0,
     DATE_SUB(NOW(), INTERVAL 20 DAY), 1, DATE_SUB(NOW(), INTERVAL 20 DAY));
```

### 12.5 Arquivos de demonstração

- `bin/seed-files.php` cria os arquivos correspondentes aos metadados de `documentos` em `storage/uploads/1/6/demo_doc_0001.pdf` e `storage/uploads/1/9/demo_doc_0002.docx`.
- O PDF é um documento mínimo válido; o DOCX é um pacote ZIP mínimo criado com `ZipArchive`.
- Se os arquivos não existirem, o download retorna “Arquivo indisponível” e registra log — o restante da demonstração continua funcionando.

### 12.6 Recarga e idempotência

- `database/database.sql` recria o schema e recarrega o seed; é destrutivo e exclusivo para desenvolvimento.
- Para recarregar: `mysql -u root -p < database/database.sql` ou importar pelo phpMyAdmin.
- O seed usa IDs fixos; não execute apenas o bloco de seed duas vezes sem recriar as tabelas.

---

## 13. Cronograma técnico e marcos

### 13.1 Correspondência com o PRD

| Etapa | Marco do PRD | Entregas técnicas | Critério de saída |
| --- | --- | --- | --- |
| E1 | Marco 4 — Modelagem | `database/database.sql` (base) + 18 migrations + seeds, DER, `Database.php`, configuração local | `bin/init-db.php` executa do zero no XAMPP; FKs e limites validados |
| E2 | Marco 5 — Autenticação e equipe | Router, sessão, middlewares, cadastro 3 etapas, confirmação, reset, convites, vagas, trial, telas 1–3/11–13 | US01–US04, US12 e US13 aprovadas |
| E3 | Marco 6 — CRUDs, funil e permissões | Clientes, serviços, negócios, 6 abas, tarefas, documentos, propostas, interações, pessoas, permissões | US05–US09 e US14 aprovadas |
| E4 | Marco 7 — Painéis e relatórios | Dashboard, relatórios, ranking, execuções, agenda opcional, revisão de segurança e desempenho | US10, US11 e US15 aprovadas |
| E5 | Marco 8 — Entrega final | Documentação, seed final, apresentação, checklist completo | Definition of Done da §15 assinado |

### 13.2 Ordem de implementação

1. Schema + conexão PDO + helpers (`e()`, `Money`, `Cnpj`, datas).
2. Bootstrap, autoload, configuração, tratamento de erros e `.htaccess`.
3. Router, request/response, views e layout base (CSS próprio + `app.css`).
4. Sessão, CSRF, auth e rate limit.
5. Cadastro, confirmação de e-mail, login, logout e reset.
6. Conta, trial, convites, equipe e permissões.
7. Clientes e catálogo de serviços.
8. Funil, negócios, etapas, histórico e filtros.
9. Detalhe do negócio (6 abas), tarefas, documentos, propostas, interações e pessoas.
10. Ganho/perda, execuções e agenda.
11. Dashboard, relatórios e cálculos.
12. Configurações da conta e alteração de porte.
13. Seed, acessibilidade, desempenho e revisão de segurança.
14. Documentação final e apresentação.

### 13.3 Dependências entre etapas

- E2 depende de E1 (schema e conexão).
- E3 depende de E2 (sessão e permissões).
- E4 depende de E3 (dados de funil e execuções).
- E5 depende de E1–E4.
- O front-end pode avançar em paralelo usando o layout e os componentes da §6, mas só integra após o contrato JSON/rotas da §7 estar estável.

### 13.4 Entregáveis

| # | Entregável | Conteúdo | Evidência |
| --- | --- | --- | --- |
| 1 | Sistema CRM web | PHP puro + MySQL, 22 páginas implementadas | §6, §7 |
| 2 | Banco versionado | `database/database.sql` + 18 migrations + seeds de demonstração | §8.5 + §12.4 |
| 3 | Documentação | README, PRD, arquitetura, identidade visual e esta spec | `docs/` |
| 4 | Board de acompanhamento | Marcos, issues e rastreabilidade | Trello da equipe |
| 5 | Apresentação final | Demo das telas, decisões e checklist | §15 |

---

## 14. Riscos técnicos e mitigação

| Risco | Prob. | Impacto | Mitigação |
| --- | --- | --- | --- |
| Versão do MariaDB do XAMPP não aceitar `CHECK`/`JSON` como esperado | Média | Médio | Validar na primeira execução do `database.sql`; manter validação equivalente nos services |
| Extensões `pdo_mysql`, `fileinfo`, `intl`, `openssl` ou `zip` desabilitadas | Média | Alto | Checklist de `php.ini` no README; fallback de formatação sem `intl` e de DOCX sem `zip` |
| `intl` ausente impedir formatação BRL | Média | Baixo | Helper `Money::format()` com fallback `number_format` + `R$` |
| Fuso do PHP diferente do MySQL | Média | Alto | `date_default_timezone_set('America/Sao_Paulo')` e `SET time_zone='-03:00'` na conexão |
| Permissão de escrita em `storage/uploads` no Windows | Média | Alto | Script de verificação no bootstrap; instrução de criação manual |
| Concorrência de sessão travar requisições AJAX | Baixa | Médio | Fechar sessão (`session_write_close()`) após leitura em endpoints somente leitura |
| Driver `log` não enviar e-mail real | Alta | Baixo | Documentar que o código está em `storage/logs/mail.log`; driver `mail` opcional |
| CSP bloquear estilos/scripts inline | Média | Médio | Verificar console; permitir `style-src 'unsafe-inline'` apenas para estilos, nunca scripts |
| Uso acidental de `float` em dinheiro | Média | Alto | Code review + `Money` |
| IDOR em rota nova | Média | Alto | Assinatura de repository com `conta_id` por rota |
| Seed divergir do schema | Média | Médio | Seed em arquivo separado; validar com `bin/init-db.php --fresh --force --with-demo` |
| Relatórios lentos com muitos negócios | Baixa | Médio | Índices da §8.5; `EXPLAIN`; agregação no banco; paginação |
| Upload sem antivírus | Média | Médio | Whitelist rígida, pasta sem execução, download forçado; risco aceito e documentado |
| Caminhos com `\` no Windows quebrarem `require`/uploads | Média | Médio | Usar `DIRECTORY_SEPARATOR`, `realpath` e paths relativos normalizados |
| PHP do XAMPP diferente do usado no desenvolvimento | Baixa | Médio | Declarar PHP 8.2 mínimo e evitar recursos experimentais |

---

## 15. Definition of Done e rastreabilidade

### 15.1 Checklist funcional

- [ ] Cadastro em 3 etapas com responsável, empresa, porte e aceite dos termos.
- [ ] CNPJ validado (formato + dígitos) e único; e-mail único.
- [ ] Confirmação de e-mail por código de 6 dígitos (30 min, 5 reenvios/dia).
- [ ] Login de administrador e colaborador; logout invalida a sessão.
- [ ] Recuperação de senha com código de 10 min e uso único.
- [ ] Política de senha de 12 caracteres aplicada no cadastro e no reset.
- [ ] Trial de 14 dias a partir da confirmação; bloqueio no fim.
- [ ] Plano registrado manualmente; sem checkout.
- [ ] Área administrativa inacessível sem autenticação.
- [ ] Limites MEI 1, ME 9/19, EPP 49/99 aplicados no servidor.
- [ ] Convite pendente reserva vaga; expiração/cancelamento libera.
- [ ] Administrador convida, lista, remove e gerencia permissões.
- [ ] Colaborador cria e move negócios; editar/excluir/fechar conforme permissão.
- [ ] Funil com 6 etapas e histórico de mudanças.
- [ ] Detalhe do negócio com as 6 abas.
- [ ] Upload de 5 MB e PDF/PNG/JPG/DOCX.
- [ ] CRUD de clientes e serviços; serviços restritos ao admin.
- [ ] Exclusão de cliente com negócio bloqueada.
- [ ] Painel e relatórios com contagem, conversão, faturamento e previsão.
- [ ] Relatórios do colaborador somente operacionais e sem valores.
- [ ] Alteração de porte com revalidação e recálculo do limite.
- [ ] Dados isolados por conta em todas as rotas.
- [ ] 22 páginas implementadas e navegáveis.

### 15.2 Checklist de segurança

- [ ] Toda consulta variável usa prepared statement.
- [ ] Toda saída de dados do usuário é escapada.
- [ ] CSRF em todos os POSTs; ações destrutivas nunca por GET.
- [ ] Sessão com cookie seguro, timeouts, regeneração e `session_version`.
- [ ] Senhas com hash forte; nenhum segredo em log ou repositório.
- [ ] Rate limit em login, códigos, convites e uploads.
- [ ] Headers de segurança e CSP ativos.
- [ ] `backend/`, `bin/`, `database/`, `docs/` e `storage/` inacessíveis pela web.
- [ ] Upload validado por MIME real, extensão e tamanho; download escopado.
- [ ] Toda rota com `{id}` valida o `conta_id` da sessão (sem IDOR).
- [ ] Valores ausentes do HTML, JSON e relatórios do colaborador.
- [ ] Último administrador protegido; remoção invalida sessão.

### 15.3 Checklist de qualidade

- [ ] Validação manual dos fluxos principais (cadastro, login, reset, convite, funil e relatórios) concluída.
- [ ] Seed executa do zero e cobre os três portes.
- [ ] Página administrativa < 2 s no XAMPP com o seed.
- [ ] Sem N+1 nas telas críticas.
- [ ] Layout consistente com o Manual de Identidade Visual.
- [ ] Navegação por teclado, labels, foco visível e contraste.
- [ ] Chrome, Firefox e Edge atuais em 1280 px.
- [ ] Estados vazios, erros e paginação revisados.
- [ ] Código sem `var_dump`, `print_r`, credenciais ou TODOs bloqueantes.
- [ ] Documentação atualizada (README, PRD, arquitetura, identidade visual e esta spec).

### 15.4 Rastreabilidade dos requisitos não funcionais

| RNF | Evidência |
| --- | --- |
| RNF01 Stack | Estrutura da §5; sem frameworks/plugins |
| RNF02 Banco | `database/database.sql`; FKs e InnoDB |
| RNF03 XAMPP | Execução local documentada |
| RNF04 Segurança | §9; CSRF, sessão, upload e rate limit implementados |
| RNF05 Limites/permissões | §9.8–§9.10; `PermissionService` e `SeatService` |
| RNF06 Sessão | §9.4; `AuthMiddleware` e `session_version` |
| RNF07 Desempenho | §6.9; paginação e índices |
| RNF08 Compatibilidade | Checklist manual nos 3 navegadores |
| RNF09 Responsividade | Layout ≥1280 px; sidebar recolhível |
| RNF10 Usabilidade | §6; revisão contra o Figma |
| RNF11 Acessibilidade | §6.8; componentes acessíveis |
| RNF12 Privacidade | §9.12; exclusão e termos |
| RNF13 Manutenibilidade | Camadas da §5.2 |
| RNF14 Rastreabilidade | `negocio_historico`; §7.6 |
| RNF15 Trial no servidor | `TrialMiddleware` |
| RNF16 Política de senha | §9.5; `PasswordValidator` |

### 15.5 Aceite final

A entrega é considerada concluída quando:

1. o checklist funcional e o de segurança estiverem integralmente marcados;
2. a validação manual dos fluxos principais (cadastro, login, reset, convite, funil e relatórios) estiver concluída;
3. o seed demonstrar os cenários MEI/ME/EPP, trial e permissões;
4. a apresentação final percorrer as principais páginas sem erros;
5. o PRD e esta spec estiverem atualizados com as decisões tomadas.

---

## 16. Registro de decisões técnicas

| ID | Decisão | Justificativa | Impacto |
| --- | --- | --- | --- |
| D-01 | Front controller único (`index.php`) com Router | Centraliza sessão, erros, headers e autorização | §5, §7 |
| D-02 | CSS próprio com tokens e componentes | Elimina build, Node/npm e dependência de frameworks CSS | §4, §6 |
| D-03 | Componentes de UI próprios em CSS/PHP | Mantém consistência visual e acessibilidade sem Bootstrap | §6 |
| D-04 | CSS global (`app.css`) + CSS por página | Isola estilos e evita regras globais conflitantes | §6 |
| D-05 | JavaScript puro, sem bibliotecas | Requisito “sem plugins, somente linguagem pura” | §6.7 |
| D-06 | PDO + prepared statements + transações | Segurança e integridade | §5, §9.2 |
| D-07 | Cadeia `Session → Auth → Trial → CSRF → Permission → RateLimit` | Ordem correta de barreiras | §7.3 |
| D-08 | Driver de e-mail `log` no ambiente local | XAMPP não possui SMTP confiável; permite conferir códigos no log | §7.7 |
| D-09 | Trial de 14 dias começa na confirmação do e-mail | Evita consumir trial antes da conta estar válida | §7.5, RN17 |
| D-10 | Ativação de plano manual, sem checkout | Cobrança/gateway estão fora do escopo | §9.12, RF52 |
| D-11 | Código de reset de senha válido por 10 min | Reduz janela de ataque; cadastro mantém 30 min | §7.5, RF07 |
| D-12 | Marcar como ganho exige valor preenchido | Relatórios de faturamento não podem ter ganho sem valor | §7.10, §10, RN14 |
| D-13 | Agenda implementada como tela adicional | Deriva de tarefas, previsões e execuções; passou a integrar as 22 páginas | §2, §6.5 |
| D-14 | Origem fixa; “Google Ads” é registrado como “Outro” | Mantém a RN28 e evita lista aberta | §6.4, RN28 |
| D-15 | WhatsApp é timeline manual, sem integração | Integração oficial está fora do escopo | §6.4, RF20 |
| D-16 | Fuso `America/Sao_Paulo` em PHP e MySQL | Relatórios e prazos consistentes | §4, §10.1 |
| D-17 | Dinheiro em centavos na aplicação e `DECIMAL(12,2)` no banco | Evita erro de arredondamento | §7.10 |
| D-18 | Exclusão lógica nas entidades de negócio | Preserva histórico e integridade | §8.1 |
| D-19 | Colaborador vê relatórios operacionais dos próprios negócios | Interpreta “meus indicadores” da US15 sem expor dados alheios | §6.6, §10 |
| D-20 | Probabilidades fixas por etapa (10/25/40/60/80/90) | Torna a previsão ponderada determinística | §10.2 |
| D-21 | Convite com token opaco e hash no banco | Token não fica legível em vazamento de banco | §7.5, §8.3 |
| D-22 | Códigos de 6 dígitos com hash, expiração e tentativas | Evita uso ilimitado e força bruta | §9.6 |
| D-23 | Uploads fora do docroot efetivo, nome aleatório | Impede execução e path traversal | §7.8 |
| D-24 | Conta excluída é bloqueada e purgada após 30 dias | Permite arrependimento e cumpre exclusão | §9.12 |
| D-25 | Seed com 3 contas (MEI, ME, EPP) | Cobre todos os limites e estados de trial | §12 |
| D-27 | Campo `negocios.titulo` | Cards, listas e histórico precisam de um nome legível | §8.3 |
| D-28 | Campo `contas.ramo_atividade` | Aplica os limites de indústria da RN02 | §8.3, §9.10 |
| D-29 | Exatamente um administrador por conta | O PRD define o titular como único admin | §8.4, §9.12 |
| D-30 | Alteração de e-mail pelo usuário fica fora do MVP | Não há tela/fluxo no PRD; evita reabrir confirmação | §9.12 |

---

## 17. Aprovação

| Papel | Responsável | Aprovação |
| --- | --- | --- |
| Back-end Lead | Kaique | ☐ |
| Front-end Lead | Leonardo | ☐ |
| Project Management / Design | Luis Felipe | ☐ |

**Versão:** 1.0  
**Data:** 14/11/2026  
**Documento de origem:** `docs/PRD.md` (revisão 1.3)  
**Próxima revisão:** após a implementação do Marco 4 (schema validado no XAMPP).
