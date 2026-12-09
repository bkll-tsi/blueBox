# Blue Box

<p align="center">
  <img src="frontend/assets/images/mascote/logo.png" alt="Logo do Blue Box" width="120">
</p>

<p align="center">
  <strong>CRM web para prestadores de serviço MEI, ME e EPP</strong><br>
  Clientes, funil de vendas, propostas, serviços, agenda e faturamento em um só lugar.
</p>

<p align="center">
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="MySQL 8 / MariaDB" src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-8%20%7C%2010.4%2B-4479A1?style=flat-square&logo=mysql&logoColor=white">
  <img alt="Apache" src="https://img.shields.io/badge/Apache-XAMPP-D22128?style=flat-square&logo=apache&logoColor=white">
  <img alt="Sem framework" src="https://img.shields.io/badge/backend-PHP%20puro-4A4A55?style=flat-square">
  <img alt="Status" src="https://img.shields.io/badge/status-MVP%20funcional-2E7D32?style=flat-square">
</p>

> **Status:** MVP funcional, com cadastro, autenticação, funil, agenda, propostas, relatórios, gestão de equipe, LGPD e rotinas de banco.
>
> **Repositório:** [github.com/bkll-tsi/blueBox](https://github.com/bkll-tsi/blueBox)
>
> **Ambiente de referência:** XAMPP (Apache + PHP + MySQL/MariaDB), sem Composer, sem npm e sem framework back-end.

## Sumário

- [Sobre o projeto](#sobre-o-projeto)
- [Objetivos e funcionalidades](#objetivos-e-funcionalidades)
- [Arquitetura](#arquitetura)
- [Stack tecnológica](#stack-tecnológica)
- [Requisitos](#requisitos)
- [Estrutura de diretórios](#estrutura-de-diretórios)
- [Como instalar](#como-instalar)
- [Como configurar](#como-configurar)
- [Como executar](#como-executar)
- [Imagens, GIFs e animações demonstrativas](#imagens-gifs-e-animações-demonstrativas)
- [Limitações e riscos conhecidos](#limitações-e-riscos-conhecidos)
- [Equipe](#equipe)
- [Documentação complementar](#documentação-complementar)

## Sobre o projeto

O **Blue Box** é um CRM web criado para prestadores de serviço formalizados como **MEI, ME ou EPP** que concentram, sozinhos ou com uma equipe pequena, todas as etapas do negócio: contato com clientes, prospecção, proposta, execução e organização administrativa.

Na prática, essas informações costumam ficar espalhadas entre redes sociais, WhatsApp, planilhas e anotações. O Blue Box centraliza esse fluxo para que o prestador consiga responder rapidamente:

- Em qual etapa do funil cada negócio está;
- Quem é o cliente e quem é o responsável;
- Qual é o valor e a previsão de fechamento;
- Quais tarefas, documentos e propostas estão pendentes;
- Como está o faturamento, a conversão e o desempenho da equipe.

O sistema é de **uso interno do prestador e da sua equipe**. O cliente do prestador não acessa a aplicação.

### O problema que o projeto resolve

| Dor do prestador | Como o Blue Box resolve |
| --- | --- |
| Informações espalhadas em várias ferramentas | Centraliza clientes, negócios, serviços, propostas, tarefas e documentos |
| Falta de visão do pipeline | Funil com seis etapas e movimentação visual dos cards |
| Histórico desorganizado | Linha do tempo por negócio, comentários, interações e notificações |
| Pouca visibilidade financeira | Painel, relatórios de faturamento, conversão, previsão e ranking |
| Dificuldade de organizar a equipe | Convites, limites por porte e permissões granulares por colaborador |
| Retrabalho administrativo | Agenda derivada das tarefas e rotinas de banco/CLI |

### Público-alvo

Prestadores de serviço formalizados como **MEI, ME ou EPP** que precisam de uma ferramenta única para organizar a operação comercial, inclusive quando contam com uma equipe de apoio.

### Papéis e limites da conta

O **administrador** é o titular da conta e não ocupa vaga de colaborador. O **colaborador** é convidado pelo administrador e atua conforme as permissões liberadas.

| Papel | O que pode fazer |
| --- | --- |
| **Administrador** | Acesso completo: CRUD de clientes e serviços, negócios, propostas e aprovações, configurações da conta e do porte, gestão da equipe, permissões, relatórios e painéis |
| **Colaborador** | Cria negócios, move etapas, registra tarefas, interações, pessoas e documentos. Por padrão, não pode editar, excluir nem fechar negócios; essas permissões podem ser liberadas pelo administrador. Não visualiza o valor do negócio |

| Porte | Faturamento anual de referência | Limite de colaboradores (serviços/comércio) | Indústria |
| --- | --- | --- | --- |
| **MEI** | até R$ 81 mil/ano | **1 colaborador** | 1 |
| **ME** | até R$ 360 mil/ano | **9 colaboradores** | **19 colaboradores** |
| **EPP** | acima de R$ 360 mil/ano | **49 colaboradores** | **99 colaboradores** |

> Convites pendentes e válidos também reservam vaga por 48 horas. O administrador não entra na contagem.

## Objetivos e funcionalidades

### Objetivos

- Centralizar a operação comercial de prestadores de serviço em uma única aplicação;
- Dar visibilidade ao funil e ao histórico de cada oportunidade;
- Apoiar decisões financeiras com faturamento, conversão, previsão e ranking;
- Organizar o trabalho da equipe com limites por porte e permissões explícitas;
- Manter os dados isolados por conta (multi-tenant);
- Entregar uma base técnica em **PHP puro + MySQL**, sem depender de framework ou build de front-end;
- Aplicar boas práticas de segurança, integridade de dados e rastreabilidade.

### Funcionalidades implementadas

| Área | Recursos |
| --- | --- |
| **Landing page** | Apresentação do produto, recursos, perguntas frequentes e chamadas para cadastro/login |
| **Cadastro** | Fluxo em 3 etapas: responsável, empresa (CNPJ, segmento, ramo, porte, cidade/UF) e confirmação de e-mail com código de 6 dígitos |
| **Autenticação** | Login, logout, recuperação/redefinição de senha, “lembrar de mim” e aceite de convite |
| **Trial** | Teste de 14 dias iniciado após a confirmação do e-mail, com bloqueio de acesso ao vencer |
| **Painel de gestão** | Atalhos, serviços em execução, concluídos no mês, faturamento, atividades do dia, inteligência comercial, ranking, motivos de perda, aprovações e KPIs/gráficos |
| **Funil de vendas** | Seis etapas, arrastar cards, filtros, criação/edição/exclusão, detalhe do negócio e marcação de ganho/perdido |
| **Negócio** | Tarefas com prazo, comentários, notificações de menção, interações de WhatsApp, pessoas de contato, documentos e histórico |
| **Propostas** | Itens, quantidade, valor unitário, desconto, custo estimado, margem e fluxo de solicitação/aprovação/recusa |
| **Agenda** | Calendário mensal derivado dos prazos das tarefas, com filtros por responsável e detalhe do dia |
| **Clientes** | Cadastro, listagem, edição, exclusão e filtros |
| **Serviços** | Catálogo com CRUD restrito ao administrador e acompanhamento das execuções com status, prazo e observações |
| **Relatórios** | Faturamento, conversão, previsão ponderada, ranking por vendedor, motivos de perda e recortes mensal, trimestral, semestral, anual e personalizado |
| **Equipe** | Convites, cancelamento/reenvio, remoção, reativação, controle de vagas e permissões de editar, excluir e fechar negócios |
| **Conta** | Dados cadastrais, status do trial/plano, alteração de porte com histórico e solicitação de exclusão (LGPD) |
| **Notificações** | Avisos internos de menções em comentários de negócio |
| **Segurança** | CSRF, rate limiting, hash de senha, sessões versionadas, prepared statements, CSP e uploads protegidos |

### Fora do escopo

- Acesso do cliente do prestador à aplicação;
- Múltiplos administradores por conta;
- Chat ou mensagens internas entre cliente e prestador;
- Integração automática de envio/recebimento com WhatsApp — a aba registra o histórico manualmente;
- Checkout, cobrança ou assinatura integrada — a ativação do plano é manual via CLI;
- Consulta automática de CNPJ em serviços externos;
- Geração automática de proposta a partir do catálogo — os itens são montados manualmente;
- Aplicativo mobile nativo;
- API pública para terceiros — existem apenas endpoints internos consumidos pela interface;
- Uso de framework back-end ou Composer;
- Integração com IA.

## Arquitetura

### Visão geral

O Blue Box usa uma arquitetura **MVC em PHP puro**, com front controller, roteador próprio, middlewares nomeados e separação entre Controller, Service, Repository, Model/DTO e View.

```mermaid
flowchart TD
    U[Usuário] --> A["Apache + .htaccess"]
    A --> F[index.php]
    F --> B[bootstrap.php]
    B --> R["Router + Middlewares"]
    R --> C[Controller]
    C --> S[Service]
    S --> P[Repository]
    P --> D[(MySQL)]
    C --> V["View PHP + Componentes"]
    V --> U
```

### Camadas e responsabilidades

| Camada | Diretório | Responsabilidade |
| --- | --- | --- |
| **Entrada** | `index.php`, `backend/bootstrap.php`, `backend/routes.php` | Front controller, configuração, autoload, headers de segurança e carregamento das rotas |
| **Core** | `backend/Core/` | `Router`, `Request`, `Response`, `Database` (PDO singleton) e `View` |
| **Middleware** | `backend/Middleware/` | Sessão, autenticação, trial, CSRF e rate limiting |
| **Controllers** | `backend/Controllers/` | Recebem a requisição, orquestram o caso de uso e devolvem HTML, JSON, redirect ou download |
| **Services** | `backend/Services/` | Regras de negócio, validações, autorização, transações e limites de equipe |
| **Repositories** | `backend/Repositories/` | Única camada que contém SQL; usam prepared statements e devolvem Models/DTOs |
| **Models** | `backend/Models/` | Entidades `final readonly`, enums e invariantes; não acessam banco |
| **DTOs** | `backend/DTO/` | Objetos de transporte e leitura por caso de uso |
| **Support** | `backend/Support/` | Helpers, dinheiro, CNPJ, gráficos, histórico, navegação, logs etc. |
| **Validação** | `backend/Validation/` | Validadores de CNPJ, e-mail, senha, upload e regras genéricas |
| **E-mail** | `backend/Mail/` | Serviço de envio e templates de e-mail |
| **Views** | `frontend/pages/`, `frontend/components/` | Páginas e componentes PHP server-rendered |
| **Assets** | `frontend/assets/` | CSS, JavaScript, fontes, ícones, imagens e dados auxiliares |

### Fluxo de uma requisição

1. O Apache recebe a requisição e o `.htaccess` encaminha tudo para `index.php`.
2. `index.php` carrega `backend/bootstrap.php`, que lê a configuração, registra o autoloader, define timezone, headers de segurança e o handler global de exceções.
3. O `Router` encontra a rota e executa os middlewares declarados (`session`, `auth`, `trial`, `csrf`, `rate:*`).
4. O `Controller` chama o `Service` responsável pelo caso de uso.
5. O `Service` valida entrada, aplica permissões e transações e chama um ou mais `Repositories`.
6. O `Repository` executa SQL via PDO e devolve Models/DTOs.
7. O `Controller` renderiza uma View PHP ou responde JSON.
8. A View usa os layouts e componentes de `frontend/components/` para montar o HTML final.

### Multi-tenancy e autorização

- Praticamente todas as entidades de negócio carregam `conta_id`; as consultas são sempre escopadas pela conta do usuário autenticado.
- A matriz de permissões fica em `PermissionService` e é revalidada no servidor, não apenas na interface.
- O administrador tem acesso completo; o colaborador tem permissões padrão e pode receber três liberações explícitas: **editar**, **excluir** e **fechar** negócios.
- O limite de vagas é validado em transação (`SeatService`), considerando colaboradores ativos + convites pendentes válidos.
- O trial vencido bloqueia as rotas administrativas via `TrialMiddleware`, mantendo apenas as rotas de regularização, configurações da conta e logout.

### Arquitetura de dados

O banco é **MySQL 8 / MariaDB 10.4+**, InnoDB, utf8mb4 e fuso `-03:00`. São **21 tabelas de domínio** mais a tabela de controle `schema_migrations`.

```mermaid
erDiagram
    CONTAS ||--o{ USUARIOS : possui
    CONTAS ||--o{ CLIENTES : possui
    CONTAS ||--o{ SERVICOS : possui
    CONTAS ||--o{ NEGOCIOS : possui
    USUARIOS ||--o{ NEGOCIOS : responsavel
    NEGOCIOS ||--o{ TAREFAS : possui
    NEGOCIOS ||--o{ DOCUMENTOS : possui
    NEGOCIOS ||--o{ PROPOSTAS : possui
    NEGOCIOS ||--o{ NEGOCIO_PESSOAS : possui
    NEGOCIOS ||--o| EXECUCOES_SERVICO : gera
```

O schema base está em `database/database.sql` e a evolução em `database/migrations/`. Os detalhes de tabelas, relacionamentos e integridade estão em [`database/README.md`](database/README.md) e [`docs/MODELAGEM_BANCO.md`](docs/MODELAGEM_BANCO.md).

### Segurança

- Senhas com `password_hash` (bcrypt por padrão), nunca em texto puro;
- Sessões autenticadas com regeneração de ID e `session_version` para invalidação;
- Tokens de convite e “lembrar de mim” armazenados apenas como hash;
- CSRF em formulários e requisições de escrita;
- Rate limiting por rota (login, cadastro, recuperação, upload etc.);
- Prepared statements em todas as consultas;
- Cabeçalhos `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options` e `Referrer-Policy`;
- Uploads em `storage/uploads/`, protegidos por `.htaccess` e servidos apenas por rota autenticada;
- Exclusão de conta com encerramento de acesso e purga de dados por CLI (LGPD).

### Decisões de arquitetura

| Decisão | Motivo |
| --- | --- |
| PHP puro com MVC próprio | Requisito do projeto e controle didático das camadas, sem “mágica” de framework |
| Views server-rendered + JS modular | Funciona sem build, sem npm e sem CDN, facilitando o deploy no XAMPP |
| Repository pattern | Centraliza SQL, prepared statements e mapeamento de dados |
| Models `final readonly` + DTOs | Reduz efeitos colaterais e separa leitura de escrita |
| `conta_id` em todas as entidades de negócio | Isolamento multi-tenant simples e verificável |
| Dinheiro em centavos no domínio | Evita erros de arredondamento de ponto flutuante |
| Migrations + `schema_migrations` | Evolução reproduzível do banco |
| Scripts CLI para operações | Permite inicializar, semear, expirar trials, ativar planos e purgar contas sem interface administrativa |

## Stack tecnológica

| Camada | Tecnologia | Observações |
| --- | --- | --- |
| **Back-end** | PHP 8.2+ puro | Sem framework e sem Composer; autoloader próprio |
| **Front-end** | HTML5, CSS3 e JavaScript (ES Modules) | CSS próprio em `frontend/assets/css`; sem build e sem CDN |
| **Banco de dados** | MySQL 8 / MariaDB 10.4+ | InnoDB, utf8mb4, migrations e seeds |
| **Servidor local** | Apache (XAMPP) | `mod_rewrite` + `.htaccess` |
| **E-mail** | `log`, `mail()` ou SMTP | Driver `log` grava em `storage/logs/mail.log` |
| **Design** | Figma | Identidade visual e protótipos |
| **Gestão** | Trello | Organização das tarefas |
| **Versionamento** | Git + GitHub | Fluxo de branches e Pull Requests |
| **Editor** | VS Code | Ambiente recomendado |

> O projeto **não possui** `composer.json`, `package.json`, `node_modules` ou `vendor`. Não é necessário executar instalação de dependências.

## Requisitos

### Funcionais

**Cadastro e acesso**
- Cadastro em 3 etapas com dados do responsável, empresa e confirmação de e-mail;
- Validação de CNPJ (formato e dígitos verificadores);
- Login de administrador e colaborador com autenticação via MySQL;
- “Lembrar de mim”, recuperação de senha e aceite de convite;
- Trial de 14 dias iniciado após a confirmação do e-mail.

**CRM e funil**
- CRUD de clientes;
- CRUD de serviços restrito ao administrador;
- Criação, edição, exclusão e movimentação de negócios entre seis etapas;
- Detalhe do negócio com tarefas, comentários, notificações, documentos, propostas, pessoas, interações e histórico;
- Marcação de ganho (a partir de Fechamento e com valor) e perda (com motivo obrigatório);
- Propostas com itens, desconto, custo estimado e aprovação;
- Upload/download autenticado de documentos (limite de 5 MB);
- Agenda mensal derivada dos prazos das tarefas.

**Financeiro e relatórios**
- Painel de gestão com KPIs, atividades, ranking, motivos de perda e aprovações;
- Relatórios de faturamento, conversão, previsão ponderada e ranking;
- Recortes mensal, trimestral, semestral, anual e personalizado;
- Comparativo de faturamento mês a mês.

**Equipe, conta e segurança**
- Convites, cancelamento/reenvio, remoção, reativação e limite por porte;
- Permissões de editar, excluir e fechar negócios por colaborador;
- Alteração de porte com histórico e bloqueio de redução acima do limite;
- Exclusão de conta (LGPD) com purga de dados;
- Isolamento total dos dados por conta;
- Área administrativa acessível apenas a usuários autenticados.

### Não funcionais

- PHP 8.2+ puro no back-end e HTML/CSS/JavaScript no front-end;
- MySQL 8 / MariaDB 10.4+ com InnoDB e utf8mb4;
- Ambiente local em XAMPP;
- Controle de acesso por papel revalidado no servidor;
- Limite de colaboradores validado no servidor e em transação;
- Interface responsiva para desktop e consistente com a identidade visual;
- Senhas com hash, sessões protegidas, CSRF, rate limiting e prepared statements;
- Cabeçalhos de segurança e uploads protegidos em `storage/uploads/`;
- Exclusão de conta com prazo mínimo de retenção e purga (LGPD);
- Ausência de dependências externas de build (sem Composer/npm/CDN).

### Regras de negócio essenciais

1. Cada conta pertence a uma empresa e é criada por um administrador titular.
2. O porte define o limite de colaboradores: MEI 1; ME 9 (19 indústria); EPP 49 (99 indústria).
3. O administrador não ocupa vaga; convites válidos reservam vaga por 48 horas.
4. Ao atingir o limite, novos convites são bloqueados; remover um colaborador libera a vaga.
5. O colaborador pode criar e mover negócios, mas só edita/exclui/fecha com permissão explícita.
6. O valor do negócio é restrito ao administrador; valores de proposta dependem da permissão de edição.
7. O funil segue Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento.
8. Ganho exige etapa Fechamento e valor; perda exige motivo.
9. Relatórios de faturamento consideram negócios ganhos, data de fechamento e valor.
10. Os dados de cada conta são isolados; nenhum usuário acessa dados de outra empresa.

<details>
<summary><strong>Ver todas as 25 regras de negócio</strong></summary>

1. Cada conta pertence a uma empresa e é criada por um administrador (titular), com razão social, CNPJ, segmento, ramo de atividade (Comércio, Indústria ou Prestação de Serviços), porte (MEI, ME ou EPP), cidade e UF.
2. O porte escolhido no cadastro define o limite de colaboradores da conta, além do administrador:
   - **MEI:** 1 colaborador;
   - **ME:** até 9 colaboradores (19 para indústria);
   - **EPP:** até 49 colaboradores (99 para indústria).
3. O administrador não ocupa vaga de colaborador.
4. O administrador pode convidar, cancelar/reenviar convites, remover e reativar colaboradores em Configurações › Equipe, respeitando o limite do porte.
5. Cada convite pendente e válido reserva uma vaga por 48 horas. O sistema bloqueia novos convites quando o limite de colaboradores ativos + convites válidos é atingido; ao remover um colaborador, a vaga é liberada.
6. O administrador é o único com acesso completo: CRUD de serviços e clientes, configurações da conta e do porte, gestão da equipe, permissões e relatórios financeiros.
7. O colaborador pode criar negócios, movimentar etapas do funil e registrar tarefas, interações, pessoas e documentos.
8. Por padrão, o colaborador **não pode editar, excluir nem fechar** negócios; essas permissões só ficam disponíveis se o administrador liberar explicitamente, por colaborador.
9. O administrador pode revogar, a qualquer momento, as permissões concedidas a um colaborador; a mudança reflete imediatamente no acesso dele.
10. Cada negócio representa uma oportunidade e deve conter, no mínimo: cliente, responsável, valor, etapa, origem e previsão de fechamento. O valor é um campo restrito ao administrador.
11. O negócio segue o fluxo de etapas do funil: **Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento**; a movimentação é sempre uma ação manual do usuário.
12. O sistema mantém o histórico de mudanças de etapa, tarefas, documentos, propostas, pessoas e interações de cada negócio, servindo de base para os relatórios.
13. Os relatórios de faturamento consideram os negócios ganhos/fechados, a data de fechamento e o valor do negócio.
14. O valor do negócio é definido pelo administrador e pode se basear em um serviço cadastrado no catálogo, sem obrigatoriedade de valor fixo.
15. O CRUD de serviços é restrito ao administrador.
16. O cadastro inicia um período de teste de 14 dias, sem cartão de crédito; o trial começa na confirmação do e-mail e o acesso é bloqueado quando vence. A ativação do plano é manual.
17. O e-mail do administrador deve ser confirmado por código de 6 dígitos antes do primeiro acesso.
18. O colaborador não visualiza o campo de valor do negócio em nenhuma tela; valores de propostas só ficam visíveis quando ele recebe a permissão de edição.
19. Os dados de cada conta são isolados: nenhum usuário pode acessar clientes, negócios, serviços, documentos ou relatórios de outra empresa.
20. O negócio só pode ser marcado como **ganho** a partir da etapa Fechamento e com valor informado; a marcação como **perdido** exige um motivo (concorrente é opcional).
21. Propostas são compostas por itens, desconto e custo estimado. O colaborador com permissão de edição pode gerenciá-las e solicitar aprovação; a decisão de aprovar ou recusar é sempre do administrador.
22. A agenda é derivada dos prazos das tarefas e respeita o papel do usuário: o colaborador não recebe valores financeiros nos eventos.
23. Comentários com menção geram notificações internas para os usuários mencionados.
24. A alteração de porte é registrada em histórico e só é permitida quando a equipe atual cabe no novo limite; reduções exigem remoção prévia de colaboradores.
25. A exclusão da conta encerra o acesso imediatamente e agenda a purga dos dados após o prazo mínimo de retenção definido pela política de privacidade.

</details>

### Critérios de aceite

<details>
<summary><strong>Ver checklist de aceite</strong></summary>

- Cadastro em 3 etapas salvando responsável, empresa, ramo e porte;
- CNPJ validado (formato e dígitos verificadores);
- Confirmação de e-mail por código de 6 dígitos;
- Login funcional para administrador e colaborador, com “lembrar de mim”;
- Recuperação de senha funcionando;
- Trial de 14 dias iniciado após a confirmação do e-mail e bloqueio ao vencer;
- Área administrativa inacessível sem autenticação;
- Limite de colaboradores por porte funcionando (MEI 1; ME 9/19; EPP 49/99);
- Convites válidos reservam vaga e a remoção libera nova vaga;
- Administrador convida, cancela/reenvia, remove, reativa e lista colaboradores;
- Colaborador cria e move negócios, mas não edita/exclui/fecha sem permissão;
- Colaborador não visualiza o valor do negócio e, sem permissão de edição, não vê valores de proposta;
- Administrador libera/bloqueia permissões e a mudança reflete imediatamente;
- Funil com as seis etapas e movimentação de cards;
- Detalhe do negócio com tarefas, comentários, notificações, documentos, propostas, pessoas, interações e histórico;
- Ganho restrito a Fechamento com valor; perda com motivo obrigatório;
- Proposta com itens, desconto, custo estimado e fluxo de aprovação;
- Upload de documento até 5 MB e download somente por rota autenticada;
- Agenda mensal com tarefas por data, filtros e detalhe do dia;
- Notificações de menção geradas e lidas;
- CRUD de Clientes e Serviços funcionando, com serviços restritos ao administrador;
- Serviços em execução com atualização de status;
- Painel e relatórios exibindo etapa, conversão, faturamento, ranking e motivos de perda;
- Alteração de porte registrada em histórico e bloqueada acima do novo limite;
- Exclusão de conta encerrando acesso e purga disponível por CLI;
- Dados isolados por conta, sem acesso cruzado;
- Banco com integridade referencial;
- Telas implementadas: landing, login, cadastro, confirmação, recuperação/redefinição, painel, funil, detalhe do negócio, clientes, catálogo de serviços, execuções, agenda, relatórios, equipe, conta e trial expirado;
- Interface consistente com o Manual de Identidade Visual.

</details>

## Estrutura de diretórios

```text
blueBox/
├── index.php                      # Front controller: carrega bootstrap e roteador
├── .htaccess                      # Rewrite para index.php + headers de segurança
├── README.md
│
├── backend/
│   ├── bootstrap.php              # Configuração, autoload, headers e handler de exceções
│   ├── routes.php                 # Carrega as rotas da landing e de backend/routes/
│   ├── Config/
│   │   ├── app.php                # Nome, URL, timezone, trial, políticas
│   │   ├── database.php           # Conexão MySQL
│   │   ├── mail.php               # Driver de e-mail
│   │   ├── config.local.example.php
│   │   └── config.local.php       # Não versionado
│   ├── Core/                      # Router, Request, Response, Database, View
│   ├── Controllers/               # Entrada HTTP por domínio
│   ├── DTO/                       # Objetos de leitura/transporte
│   ├── Exceptions/                # Exceções de domínio
│   ├── Mail/                      # MailService + templates
│   ├── Middleware/                # session, auth, trial, csrf, rate limit
│   ├── Models/                    # Entidades e Enums
│   ├── Repositories/              # SQL e mapeamento para Models/DTOs
│   ├── routes/                    # Rotas por domínio (auth, funil, equipe etc.)
│   ├── Services/                  # Regras de negócio e transações
│   ├── Support/                   # Helpers, Money, Cnpj, Chart, History, Logger...
│   └── Validation/                # Validadores de entrada
│
├── frontend/
│   ├── assets/
│   │   ├── css/                   # CSS por página + app.css
│   │   ├── data/                  # Municipios/UF
│   │   ├── fonts/                 # Fontes locais
│   │   ├── icons/                 # Ícones do projeto
│   │   ├── images/                # Logo, mascote e imagens da landing
│   │   ├── js/                    # Módulos JS por funcionalidade
│   │   └── logos/
│   ├── components/
│   │   ├── auth/                  # Progresso do cadastro
│   │   ├── deal/                  # Seções e abas do negócio
│   │   ├── landing/               # FAQ, features e hero
│   │   ├── layout/                # Layouts, header e sidebar
│   │   ├── settings/              # Componentes de configurações
│   │   └── ui/                    # Selects, cards, ícones e estados vazios
│   └── pages/
│       ├── app/                   # Painel, funil, clientes, agenda, relatórios...
│       ├── auth/                  # Login, cadastro, convite, recuperação...
│       ├── public/                # Landing page
│       ├── settings/              # Conta e equipe
│       └── admin/                 # Reservado
│
├── database/
│   ├── database.sql               # Schema base
│   ├── migrations/                # Evolução incremental
│   ├── seeds/                     # Massas de demonstração e painel
│   ├── seed.md                    # Guia do init-db
│   └── README.md                  # Documentação do banco
│
├── bin/
│   ├── init-db.php                # Cria schema, aplica migrations e seeds
│   ├── seed-demo.php              # Seed de demonstração (contas 1–3)
│   ├── seed-files.php             # Gera/valida arquivos do seed
│   ├── expirar_trials.php         # Bloqueia trials vencidos
│   ├── ativar_plano.php           # Ativação manual de plano
│   └── purge-accounts.php         # Purga LGPD de contas excluídas
│
├── storage/
│   ├── logs/                      # Logs da aplicação, segurança e e-mail
│   └── uploads/                   # Uploads (não versionado)
│
├── docs/
│   ├── ARQUITETURA.md
│   ├── MODELAGEM_BANCO.md
│   ├── SETUP_XAMPP.md
│   ├── GIT_WORKFLOW.md
│   ├── IDENTIDADE_VISUAL.md
│   └── evidencias/                # GIF e capturas demonstrativas
│
└── .github/                        # Templates de issue/PR e CODEOWNERS
```

### Arquivos-chave

| Arquivo | Papel |
| --- | --- |
| `index.php` | Ponto de entrada único da aplicação |
| `backend/bootstrap.php` | Configuração, autoload, timezone, headers e tratamento global de erros |
| `backend/Core/Router.php` | Roteamento e execução de middlewares |
| `backend/Services/PermissionService.php` | Matriz de permissões por papel |
| `backend/Services/SeatService.php` | Limite de colaboradores por porte/ramo |
| `backend/Core/Database.php` | Conexão PDO singleton |
| `database/database.sql` | Schema base |
| `bin/init-db.php` | Inicialização e migrations |
| `frontend/components/layout/app.php` | Layout da área administrativa |
| `frontend/assets/css/app.css` | Estilos globais |
| `backend/Config/config.local.example.php` | Modelo de configuração local |

### Onde implementar cada tipo de mudança

| Necessidade | Caminho recomendado |
| --- | --- |
| Nova rota | `backend/routes/` + `backend/routes.php` já carrega os arquivos |
| Novo caso de uso | `backend/Services/` |
| Nova consulta SQL | `backend/Repositories/` |
| Nova entidade | `backend/Models/` + migration em `database/migrations/` |
| Novo DTO de leitura | `backend/DTO/` |
| Nova tela | `frontend/pages/` + `View::render()` |
| Novo componente visual | `frontend/components/` |
| Novo estilo | `frontend/assets/css/` |
| Novo comportamento JS | `frontend/assets/js/modules/` |
| Nova migration | `database/migrations/` |

## Como instalar

### Pré-requisitos

| Requisito | Versão/observação |
| --- | --- |
| Windows | Ambiente de referência do projeto |
| XAMPP | Apache + PHP + MySQL/MariaDB |
| PHP | **8.2 ou superior** |
| MySQL/MariaDB | **MySQL 8** ou **MariaDB 10.4+** |
| Apache | `mod_rewrite` habilitado |
| Git | Opcional, para clonar o repositório |
| VS Code | Editor recomendado |

Extensões PHP necessárias: `pdo_mysql`, `mbstring`, `fileinfo` e `openssl`.

### 1. Clonar o projeto

```powershell
cd C:\xampp\htdocs
git clone https://github.com/bkll-tsi/blueBox.git blueBox
cd blueBox
```

Se estiver usando um ZIP, extraia o conteúdo em `C:\xampp\htdocs\blueBox`.

### 2. Conferir o PHP

```powershell
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe -m
```

A versão deve ser **8.2+** e as extensões `pdo_mysql`, `mbstring`, `fileinfo` e `openssl` devem aparecer na lista.

### 3. Habilitar o Apache

No XAMPP, confirme que **Apache** e **MySQL** iniciam sem erro. O projeto depende de `mod_rewrite` e de `AllowOverride All` para o diretório do projeto.

Em `C:\xampp\apache\conf\httpd.conf`, confirme:

```apache
LoadModule rewrite_module modules/mod_rewrite.so

<Directory "C:/xampp/htdocs">
    AllowOverride All
</Directory>
```

Depois de alterar o `httpd.conf`, reinicie o Apache. As extensões PHP normalmente já vêm habilitadas no XAMPP; se necessário, verifique no `php.ini`:

```ini
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=openssl
```

### 4. Dependências

Não há etapa de instalação de dependências:

- Sem `composer install`;
- Sem `npm install`;
- Sem build de CSS/JS;
- Sem CDN obrigatório.

## Como configurar

### 1. Criar a configuração local

```powershell
Copy-Item backend\Config\config.local.example.php backend\Config\config.local.php
```

O arquivo `backend/Config/config.local.php` **não é versionado** e é o local recomendado para credenciais durante o desenvolvimento. Em produção, prefira variáveis de ambiente.

### 2. Ajustar URL, banco e e-mail

Exemplo sanitizado:

```php
<?php

return [
    'app' => [
        'url' => 'http://localhost/blueBox',
        'debug' => true,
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
        'driver' => 'log',
        'from' => 'no-reply@bluebox.local',
        'from_name' => 'Blue Box',
        'smtp' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'username' => 'seu-email@gmail.com',
            'password' => 'sua-senha-de-app',
            'encryption' => 'tls',
            'timeout' => 15,
            'verify_peer' => true,
        ],
    ],
];
```

> **Importante:** `app.url` precisa refletir exatamente o caminho pelo qual a aplicação é acessada. Se o projeto estiver em `http://localhost/blueBox`, use esse valor; caso contrário, CSS, assets e redirecionamentos podem quebrar.

### 3. Entender a precedência

1. Os arquivos `backend/Config/app.php`, `database.php` e `mail.php` definem os padrões e leem variáveis de ambiente.
2. `backend/Config/config.local.php` sobrescreve esses padrões.
3. Nunca comite `config.local.php`.

### 4. Variáveis de ambiente (opcional)

| Variável | Padrão | Uso |
| --- | --- | --- |
| `BLUEBOX_ENV` | `local` | Ambiente da aplicação; `production` bloqueia scripts destrutivos |
| `BLUEBOX_DEBUG` | `false` | Exibe detalhes de erro |
| `BLUEBOX_APP_URL` | `http://localhost/blueBox` | URL base da aplicação |
| `BLUEBOX_DB_HOST` | `127.0.0.1` | Host do MySQL |
| `BLUEBOX_DB_PORT` | `3306` | Porta do MySQL |
| `BLUEBOX_DB_DATABASE` | `bluebox` | Nome do banco |
| `BLUEBOX_DB_USERNAME` | `root` | Usuário do banco |
| `BLUEBOX_DB_PASSWORD` | vazio | Senha do banco |
| `BLUEBOX_MAIL_DRIVER` | `log` | `log`, `mail` ou `smtp` |
| `BLUEBOX_MAIL_FROM` | `no-reply@bluebox.local` | Remetente |
| `BLUEBOX_MAIL_FROM_NAME` | `Blue Box` | Nome do remetente |
| `BLUEBOX_SMTP_HOST` | vazio | Host SMTP |
| `BLUEBOX_SMTP_PORT` | `587` | Porta SMTP |
| `BLUEBOX_SMTP_USERNAME` | vazio | Usuário SMTP |
| `BLUEBOX_SMTP_PASSWORD` | vazio | Senha de app SMTP |
| `BLUEBOX_SMTP_ENCRYPTION` | `tls` | `tls` ou `ssl` |
| `BLUEBOX_SMTP_TIMEOUT` | `15` | Timeout em segundos |
| `BLUEBOX_SMTP_VERIFY_PEER` | `true` | Verifica o certificado TLS |

### 5. Configurar e-mail

- **`log`**: grava os e-mails em `storage/logs/mail.log`. Ideal para desenvolvimento e testes;
- **`mail`**: usa a função `mail()` do PHP, que depende do `php.ini`/servidor de e-mail;
- **`smtp`**: conecta diretamente ao servidor SMTP. Para Gmail, use uma **senha de app**, não a senha da conta.

### 6. Permissões e uploads

Garanta que a aplicação possa escrever em:

```text
storage/logs/
storage/uploads/
```

O upload de documentos é limitado a **5 MB** por arquivo. No `php.ini`, recomenda-se:

```ini
file_uploads = On
upload_max_filesize = 6M
post_max_size = 8M
```

### 7. Segurança da configuração

- `backend/Config/config.local.php` está no `.gitignore`;
- `backend/Config/config.local.example.php` deve conter **apenas placeholders**;
- Se qualquer credencial real estiver no example, remova-a e rotacione a senha antes de publicar;
- A pasta `database/`, a pasta `backend/` e a pasta `storage/` são protegidas por `.htaccess` (`Require all denied`); mantenha essa proteção.

## Como executar

### 1. Iniciar os serviços

No **XAMPP Control Panel**, inicie:

- **Apache**;
- **MySQL**.

### 2. Criar e popular o banco

```powershell
cd C:\xampp\htdocs\blueBox

# Conferir o plano sem alterar nada
C:\xampp\php\php.exe bin\init-db.php --dry-run

# Recriar o banco e aplicar schema + migrations + seed de demonstração
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-demo
```

> `--fresh` **apaga** o banco configurado. Use apenas em desenvolvimento.

Para um banco já existente, aplique somente as migrations pendentes:

```powershell
C:\xampp\php\php.exe bin\init-db.php
```

Outras opções úteis:

```powershell
# Massa do painel (contas 9001–9006)
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-painel

# Seed de demonstração + massa do painel
C:\xampp\php\php.exe bin\init-db.php --fresh --force --with-all

# Banco já migrado, mas sem schema_migrations
C:\xampp\php\php.exe bin\init-db.php --baseline
```

> Alternativa manual: importar `database/database.sql` e depois as migrations em ordem alfabética pelo phpMyAdmin. O caminho recomendado continua sendo o `bin/init-db.php`, que registra o que já foi aplicado em `schema_migrations`.

### 3. Acessar a aplicação

```text
http://localhost/blueBox/
```

Sem seed, crie a primeira conta pelo fluxo de cadastro. Com o seed de demonstração, use uma das contas abaixo:

| Perfil | E-mail | Senha |
| --- | --- | --- |
| Administrador | `rafael@aurora.test` | `BlueBox@2026!` |
| Colaboradora padrão | `ana@aurora.test` | `BlueBox@2026!` |
| Colaborador com editar/excluir/fechar | `bruno@aurora.test` | `BlueBox@2026!` |

As demais contas e o convite pendente estão em [`database/seeds/seed-demo.md`](database/seeds/seed-demo.md).

> Com o driver de e-mail `log`, os códigos de confirmação e recuperação de senha são gravados em `storage/logs/mail.log`.

### 4. Roteiro rápido de avaliação

1. Acesse a landing page e conheça a proposta do produto;
2. Entre com o administrador `rafael@aurora.test`;
3. Abra o **Funil**, mova um card e explore as abas de um negócio;
4. Abra **Agenda**, **Relatórios** e **Configurações › Equipe**;
5. Saia e entre com `bruno@aurora.test` (colaborador com permissão de edição), abra um negócio e solicite aprovação de uma proposta;
6. Volte como `rafael@aurora.test` e aprove a proposta pelo painel;
7. Saia e entre com `ana@aurora.test` para comparar a visão do colaborador sem permissões especiais.

### 5. Rotinas de CLI

| Script | Para que serve | Exemplo |
| --- | --- | --- |
| `bin/init-db.php` | Cria schema, aplica migrations e executa seeds | `php bin/init-db.php --fresh --force --with-demo` |
| `bin/seed-demo.php` | Recarrega somente o seed de demonstração | `php bin/seed-demo.php --force` |
| `bin/seed-files.php` | Gera/valida os arquivos do seed | `php bin/seed-files.php --check` |
| `bin/expirar_trials.php` | Bloqueia contas com trial vencido | `php bin/expirar_trials.php` |
| `bin/ativar_plano.php` | Ativa manualmente um plano | `php bin/ativar_plano.php --email=rafael@aurora.test --plano=me` |
| `bin/purge-accounts.php` | Purga dados de contas excluídas (LGPD) | `php bin/purge-accounts.php --dry-run` |

Sugestão de operação: agendar `expirar_trials.php` e `purge-accounts.php` diariamente em desenvolvimento/homologação.

> Se o comando `php` não estiver no `PATH`, troque por `C:\xampp\php\php.exe` nos exemplos acima.

### 6. Testes e qualidade

O repositório **não possui suíte automatizada** de testes. A validação é feita por fluxo manual e pelos scripts de CLI, que oferecem `--dry-run`, confirmação para operações destrutivas e bloqueio em `production`.

Logs úteis:

```text
storage/logs/app-AAAA-MM-DD.log
storage/logs/security-AAAA-MM-DD.log
storage/logs/mail.log
```

### 7. Troubleshooting

| Sintoma | Causa provável | Solução |
| --- | --- | --- |
| 404 em qualquer rota | `mod_rewrite` desabilitado ou `AllowOverride` bloqueado | Habilite o módulo e permita `.htaccess` no Apache |
| CSS, fontes ou imagens não carregam | `app.url` com caminho errado | Ajuste `app.url` para a URL real (ex.: `http://localhost/blueBox`) |
| Erro de conexão com o banco | MySQL parado ou credenciais inválidas | Inicie o MySQL e revise `config.local.php` |
| E-mails não chegam | Driver `log` ou SMTP mal configurado | Verifique `storage/logs/mail.log` e as credenciais SMTP |
| Upload falha | Pasta sem permissão ou limite do PHP | Verifique `storage/uploads` e `upload_max_filesize` |
| Sessão não persiste | Acesso alternando entre `localhost` e `127.0.0.1` | Use sempre o mesmo host |
| `--fresh` bloqueado | `APP_ENV=production` | Use ambiente local ou remova a variável de produção |
| Migration pendente | Banco antigo sem a migration | Execute `php bin/init-db.php` |

## Imagens, GIFs e animações demonstrativas

<p align="center">
  <img src="docs/evidencias/demo-bluebox.gif" alt="Tour pelas principais telas do Blue Box" width="760">
  <br>
  <em>Tour automático pelas principais telas do sistema (dados fictícios do seed).</em>
</p>

### Principais telas

| Funil de vendas | Proposta comercial |
| --- | --- |
| <img src="frontend/assets/images/landing/print-funil.png" alt="Funil de vendas com seis etapas" width="420"> | <img src="frontend/assets/images/landing/print-propostas.png" alt="Aba de proposta com itens e valores" width="420"> |
| **KPIs e relatórios** | **Atividades do dia** |
| <img src="frontend/assets/images/landing/print-relatorios.png" alt="KPIs do mês e negócios por etapa" width="420"> | <img src="frontend/assets/images/landing/print-atividades.png" alt="Atividades do dia" width="420"> |
| **Serviços** | **Inteligência comercial** |
| <img src="frontend/assets/images/landing/print-servicos.png" alt="Serviços em execução" width="420"> | <img src="frontend/assets/images/landing/print-inteligencia.png" alt="Inteligência comercial e ranking" width="420"> |

> As imagens usam dados fictícios do seed. Novas capturas podem ser adicionadas em `docs/evidencias/`.
>
> As animações da interface são implementadas com CSS e JavaScript nativos: transições de menus, modais, abas, dropdowns, arrastar cards no funil, gráficos e feedback de formulários.

## Limitações e riscos conhecidos

| Limitação/risco | Impacto | Mitigação/observação |
| --- | --- | --- |
| Upload sem antivírus | Médio | Validação de extensão/MIME, nome aleatório, armazenamento protegido em `storage/uploads/` e download autenticado |
| Ausência de suíte automatizada | Médio | Validação manual dos fluxos + `--dry-run` nos scripts + logs de aplicação/segurança |
| Consulta de CNPJ apenas local | Baixo | Formato e dígitos verificadores validados; consulta externa é evolução futura |
| WhatsApp sem integração automática | Baixo | A aba registra interações manualmente; o envio segue por canal externo |
| Ativação de plano manual | Médio | Script `bin/ativar_plano.php` com registro em log de segurança |
| Execução acidental de `--fresh`/seeds | Alto | Bloqueio em `production`, confirmação/`--force` e seeds restritos a contas de teste |
| Redução de porte com equipe acima do limite | Médio | Bloqueio no servidor e orientação para remover colaboradores antes |

## Equipe

| Papel | Responsável | Responsabilidades principais |
| --- | --- | --- |
| Back-end Lead | Kaique | Estrutura PHP, regras de negócio, autenticação e integração com o banco |
| Front-end Lead | Leonardo | Páginas em HTML, CSS próprio e JavaScript, com integração ao PHP |
| Design Lead | Luis Felipe, Kaique, Leonardo | Identidade visual, experiência do usuário e protótipos no Figma |
| Project Management Lead | Luis Felipe | Organização de tarefas, prazos, Trello e alinhamento da equipe |

## Documentação complementar

| Documento | Conteúdo |
| --- | --- |
| [`docs/ESCOPO_DO_PROJETO.pdf`](docs/ESCOPO_DO_PROJETO.pdf) | Escopo do projeto (PDF) |
| [`docs/CRONOGRAMA_DO_PROJETO.xlsx`](docs/CRONOGRAMA_DO_PROJETO.xlsx) | Cronograma do projeto (XLSX, com apresentação em 04/12) |
| [`docs/PRD.md`](docs/PRD.md) | PRD v2.0 alinhado ao repositório remoto |
| [`docs/PROJECT_DEFINITION.md`](docs/PROJECT_DEFINITION.md) | Definição do projeto, equipe, aplicação e entidades |
| [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md) | Papel das pastas e fluxo entre interface, PHP e banco |
| [`database/README.md`](database/README.md) | Estrutura do banco, migrations, seeds e convenções |
| [`database/seed.md`](database/seed.md) | Guia completo do `bin/init-db.php` |
| [`database/seeds/seed-demo.md`](database/seeds/seed-demo.md) | Dados e credenciais do seed de demonstração |
| [`docs/SETUP_XAMPP.md`](docs/SETUP_XAMPP.md) | Configuração do ambiente XAMPP; para o banco, veja `database/README.md` |
| [`docs/MODELAGEM_BANCO.md`](docs/MODELAGEM_BANCO.md) | Modelagem conceitual do banco (documento em revisão) |
| [`docs/GIT_WORKFLOW.md`](docs/GIT_WORKFLOW.md) | Fluxo de branches e Pull Requests |
| [`docs/IDENTIDADE_VISUAL.md`](docs/IDENTIDADE_VISUAL.md) | Resumo da identidade visual, tokens e componentes |
| [`docs/DESIGN_GUIDE_BLUEBOX_v2.pdf`](docs/DESIGN_GUIDE_BLUEBOX_v2.pdf) | Design Guide e Manual de Identidade Visual (PDF, v2 alinhada à aplicação) |

---

<p align="center">
  <strong>Blue Box</strong> — CRM para prestadores de serviço.<br>
  Projeto acadêmico da equipe <strong>Bkll</strong>, desenvolvido com PHP puro, MySQL e muita organização.
</p>

> **Última revisão:** 09/12/2026.
