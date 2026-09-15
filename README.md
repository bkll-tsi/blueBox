# Blue Box

CRM para prestadores de serviço autônomos organizarem seus projetos, clientes e faturamento.

## 📋 Sobre o projeto

O **Blue Box** nasce da dor de profissionais autônomos que hoje concentram sozinhos todas as etapas do negócio — contato com clientes, execução de projetos e organização administrativa — usando ferramentas soltas (redes sociais, WhatsApp, planilhas). Isso dificulta acompanhar o status de cada projeto em andamento.

A proposta é que o próprio prestador de serviço consiga identificar rapidamente:
- Em qual estado cada projeto está;
- Quem é o cliente;
- Quando o projeto foi solicitado;
- Quando deverá ser entregue;

...além de visualizar **dashboards** que tragam essa informação de forma visual e objetiva.

## 🔎 Por que um CRM?

Um CRM (Customer Relationship Management) existe para resolver justamente as dores acima: centralizar as informações de clientes e projetos, dar visibilidade sobre em que etapa cada um está (pipeline) e manter um histórico organizado que sirva de base para decisões.

No Blue Box, isso se traduz em:

| Necessidade que um CRM atende | Como o Blue Box resolve |
| --- | --- |
| Centralizar dados de clientes e projetos | Cada projeto vira um **card** com cliente, datas e valor |
| Visualizar o funil/pipeline de trabalho | Cards avançam por **estados** (fases) dentro de uma fila |
| Ter histórico de interações e prazos | Data de solicitação e prazo de entrega registrados por card |
| Gerar visão analítica do negócio | **Dashboards** de volume por estado, evolução do profissional e faturamento |
| Apoiar decisões financeiras | Faturamento mensal, trimestral, semestral, anual e comparativo entre anos |
| Organizar o trabalho em equipe | Suporte a um colaborador de apoio, com permissões controladas pelo administrador |

## 🎯 Público-alvo

Prestadores de serviço autônomos (incluindo MEIs) que hoje utilizam diversas ferramentas soltas para organizar suas tarefas e acompanhar seus projetos, e que precisam de uma ferramenta única para isso — inclusive quando contam com o apoio de até um funcionário.

> O cliente do prestador de serviço **não acessa nem interage** com a aplicação. O sistema é de uso interno do prestador (e, opcionalmente, de seu colaborador).

## 👤 Papéis de usuário

Um MEI pode ter até um funcionário contratado — o Blue Box reflete isso permitindo dois papéis de acesso:

| Papel | Quem é | O que pode fazer |
| --- | --- | --- |
| **Prestador principal (administrador)** | O autônomo/MEI, dono da conta | Acesso completo: CRUD de serviços, criação/edição/exclusão de cards, gestão de permissões do colaborador, visualização de dashboards |
| **Colaborador (funcionário de apoio)** | Opcional, vinculado ao prestador principal | Criar novos cards e movimentar seu status entre os estados do pipeline. **Por padrão, não pode editar nem excluir cards** — essa permissão só existe se o administrador liberar explicitamente |

Isso garante que o autônomo consiga delegar parte do trabalho operacional sem perder o controle de gestão sobre os dados.

## ✨ Funcionalidades principais

**Área pública**
- Breve apresentação institucional da aplicação.

**Área administrativa** (protegida por login e senha)
- CRUD completo de serviços (restrito ao administrador);
- Criação de cards de projeto (pelo administrador ou pelo colaborador), representando uma nova solicitação/cliente;
- Listagem e triagem das solicitações (cards) registradas;
- Acompanhamento do status dos projetos através de um pipeline de estados;
- Gestão de permissões do colaborador (liberar/bloquear edição e exclusão de cards);
- **Dashboards:**
  - Quantidade de projetos por estado;
  - Evolução do profissional ao longo do tempo;
  - Faturamento mensal, trimestral, semestral e anual;
  - Comparativo de faturamento entre anos.

## 🚫 Fora do escopo

- Acesso do cliente do prestador de serviço à aplicação (não há usuário-cliente);
- Cadastro de mais de um colaborador por conta (limite alinhado ao perfil de um MEI);
- Chat ou mensagens internas entre cliente e prestador (comunicação segue por canais externos, como WhatsApp/e-mail);
- Pagamento ou cobrança integrada;
- Geração automática de orçamento (valor definido manualmente pelo prestador);
- Aplicativo mobile nativo *(possibilidade futura, ainda em avaliação)*;
- Frameworks back-end (PHP) ou front-end;
- Desenvolvimento de APIs;
- Integração com IA.

## 🛠️ Stack tecnológica

- **Back-end:** PHP puro
- **Front-end:** HTML5 e CSS3 puros
- **Banco de dados:** MySQL, administrado via phpMyAdmin
- **Design/Protótipo:** Figma
- **Gestão do projeto:** Trello
- **Ambiente local:** XAMPP
- **Editor:** VS Code

## 📐 Requisitos

### Funcionais
- Login do prestador principal e, opcionalmente, do colaborador, com autenticação via banco de dados;
- Página pública com apresentação da aplicação;
- Criação de cards de projeto (representando cliente, data de solicitação, data de conclusão e valor);
- Listagem e triagem dos cards/solicitações registrados;
- CRUD completo de serviços, restrito ao administrador;
- Acompanhamento do status dos projetos por meio de um pipeline de estados;
- Movimentação de cards entre estados, disponível tanto ao administrador quanto ao colaborador;
- Bloqueio, por padrão, das ações de editar e excluir card para o colaborador, com opção de liberação pelo administrador;
- Exibição de dashboards (por estado, evolução e faturamento);
- Área administrativa acessível somente a usuários autenticados.

### Não funcionais
- Aplicação em PHP puro, HTML5 e CSS3, sem frameworks;
- Banco de dados MySQL, administrado via phpMyAdmin;
- Ambiente de desenvolvimento local em XAMPP;
- Controle de acesso baseado em papel (administrador x colaborador);
- Interface seguindo a identidade visual definida pela equipe;
- Responsividade mínima adequada para uso em desktop;
- Senhas armazenadas com hash, nunca em texto puro.

### Regras de negócio
*(rascunho a validar com a equipe)*

1. Cada card representa um projeto e pode ser criado pelo prestador principal ou pelo colaborador autenticado.
2. Todo card deve conter, no mínimo: nome do cliente, data da solicitação, data de conclusão e valor do projeto.
3. Um card segue o fluxo de estados definido pelo sistema (ex.: Solicitado → Em andamento → Concluído), sendo sua movimentação sempre uma ação manual do usuário.
4. O valor do projeto é definido por quem cria/edita o card, podendo se basear em um serviço cadastrado no catálogo, sem obrigatoriedade de valor fixo.
5. O sistema mantém o histórico de mudança de estado de cada card, servindo de base para os dashboards de evolução e faturamento.
6. Os dashboards de faturamento consideram a data de conclusão do projeto e o valor definido no card.
7. O CRUD de serviços é restrito ao prestador principal (administrador).
8. O sistema permite o cadastro de, no máximo, um colaborador vinculado ao prestador principal.
9. O colaborador pode criar novos cards e movimentar seu status entre os estados do pipeline.
10. Por padrão, o colaborador **não pode editar nem excluir** cards; essa permissão só fica disponível se o prestador principal liberá-la explicitamente.
11. O prestador principal pode revogar, a qualquer momento, as permissões concedidas ao colaborador.

## ✅ Critérios de aceite

- Login funcional autenticando contra o banco MySQL, tanto para administrador quanto para colaborador;
- Área administrativa inacessível sem autenticação;
- CRUD de Serviços com as quatro operações funcionando, restrito ao administrador;
- Criação de card de projeto salvando corretamente os dados no banco;
- Movimentação de status do card refletindo corretamente o novo estado;
- Colaborador consegue criar e mover cards, mas não consegue editar ou excluir enquanto a permissão estiver bloqueada;
- Administrador consegue liberar/bloquear a permissão de editar e excluir do colaborador, e essa mudança reflete imediatamente no acesso dele;
- Dashboards exibindo corretamente contagem por estado e faturamento por período;
- Banco de dados com no mínimo duas entidades relacionadas e integridade referencial;
- No mínimo 5 páginas/telas navegáveis;
- Interface consistente com o Manual de Identidade Visual.

## 🗺️ Cronograma / marcos

| Marco | Entrega |
| --- | --- |
| Marco 1 | Definição do projeto, persona e escopo |
| Marco 2 | Nome da aplicação, identidade visual e Manual de Identidade Visual (Figma) |
| Marco 3 | Protótipos de telas (login, home, área administrativa) no Figma |
| Marco 4 | Modelagem do banco de dados e criação do banco MySQL |
| Marco 5 | Desenvolvimento da autenticação e área administrativa |
| Marco 6 | Desenvolvimento do CRUD de serviços e páginas públicas |
| Marco 7 | Integração completa (HTML/CSS + PHP + MySQL) e testes |
| Marco 8 | Entrega final e apresentação |

## 👥 Equipe (Bkll)

| Papel | Responsável | Responsabilidades principais |
| --- | --- | --- |
| Back-end Lead | Kaique | Estrutura PHP, regras de negócio, autenticação, integração com o banco |
| Front-end Lead | Leonardo | Implementação das páginas em HTML/CSS e integração com PHP |
| Design Lead | Luis Felipe, Kaique, Leonardo | Identidade visual, experiência do usuário, protótipos no Figma |
| Project Management Lead | Luis Felipe | Organização de tarefas, prazos, Trello e alinhamento da equipe |

## ⚠️ Riscos conhecidos

| Risco | Impacto | Mitigação |
| --- | --- | --- |
| Atraso na definição de nome/identidade visual | Médio | Definir logo na próxima etapa, antes da modelagem do banco |
| Subestimar esforço de autenticação/segurança e controle de permissões em PHP puro | Alto | Reservar tempo específico no cronograma para essa etapa |
| Escopo crescer além do combinado (chat, pagamentos etc.) | Alto | Manter este documento como referência de "fora do escopo" |
| Divergência entre membros sobre identidade visual | Baixo | Validar logo/paleta/tipografia em conjunto antes de aplicar nas telas |
| Modelagem do banco mal planejada, especialmente para o novo modelo de papéis de usuário | Médio | Fechar o modelo entidade-relacionamento (incluindo permissões) antes de iniciar o desenvolvimento |

## 📦 Entregáveis

- Sistema de gerenciamento de projetos (CRM);
- Página de apresentação da aplicação.

## 📈 Indicadores de sucesso

- Todos os requisitos funcionais implementados e testados;
- Fluxo completo executável de ponta a ponta: usuário cria card → acompanha e move o status → visualiza dashboards de evolução e faturamento;
- Controle de permissões do colaborador funcionando corretamente (bloqueado por padrão, liberável pelo administrador);
- Zero acesso não autorizado à área administrativa;
- Entrega dentro dos marcos definidos no cronograma;
- Avaliação positiva quanto à aderência aos requisitos da disciplina.

## Documentação do projeto

- [Project Exchange](docs/project-exchange.md)

---

> ⚠️ **Nota:** este README está em construção. As regras de negócio ainda são um rascunho a validar com a equipe, e novas decisões devem ser refletidas aqui.
