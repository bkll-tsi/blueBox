# Blue Box

CRM para prestadores de serviço de diferentes portes (MEI, ME e EPP) organizarem clientes, negócios, serviços e faturamento.

## 📋 Sobre o projeto

O **Blue Box** nasce da dor de prestadores de serviço que concentram sozinhos (ou com uma equipe pequena) todas as etapas do negócio, como contato com clientes, prospecção, propostas, execução e organização administrativa, usando ferramentas soltas (redes sociais, WhatsApp, planilhas). Isso dificulta acompanhar o andamento de cada oportunidade e a entrega de cada serviço.

A proposta é que o prestador consiga identificar rapidamente:
- Em qual etapa do funil cada negócio está;
- Quem é o cliente e quem é o responsável;
- Qual o valor e a previsão de fechamento;
- Quais tarefas e documentos estão pendentes;
- Como está o faturamento e a conversão do negócio.

...além de visualizar **painéis e relatórios** que tragam essa informação de forma visual e objetiva.

## 🔎 Por que um CRM?

Um CRM (Customer Relationship Management) existe para resolver justamente as dores acima: centralizar as informações de clientes e negócios, dar visibilidade sobre em que etapa cada um está (pipeline) e manter um histórico organizado que sirva de base para decisões.

No Blue Box, isso se traduz em:

| Necessidade que um CRM atende | Como o Blue Box resolve |
| --- | --- |
| Centralizar dados de clientes e negócios | Cada negócio vira um **card** com cliente, responsável, valor, origem e previsão de fechamento |
| Visualizar o funil/pipeline de vendas | Cards avançam por **etapas**: Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento |
| Ter histórico de interações e prazos | Tarefas, previsão de fechamento, documentos e histórico registrados por negócio |
| Gerar visão analítica do negócio | **Painel de gestão** e **relatórios** de funil, conversão, faturamento e ranking por vendedor |
| Apoiar decisões financeiras | Faturamento mensal, trimestral, semestral, anual e comparativo entre anos |
| Organizar o trabalho em equipe | Administrador convida colaboradores até o **limite do porte da conta** (MEI, ME ou EPP) |

## 🎯 Público-alvo

Prestadores de serviço formalizados como **MEI, ME ou EPP** que hoje utilizam diversas ferramentas soltas para organizar suas tarefas e acompanhar seus negócios, e que precisam de uma ferramenta única para isso, inclusive quando contam com uma equipe de apoio. O limite de colaboradores acompanha o porte da empresa.

> O cliente do prestador de serviço **não acessa nem interage** com a aplicação. O sistema é de uso interno do prestador e de sua equipe.

## 👤 Papéis de usuário e limite de colaboradores

O limite de colaboradores é definido pelo **porte empresarial** informado no cadastro da conta (MEI, ME ou EPP). O administrador é o titular da conta e **não ocupa vaga** de colaborador.

### Limite por porte

| Porte | Faturamento anual de referência (protótipo) | Limite de colaboradores* | Total de usuários (administrador + colaboradores) |
| --- | --- | --- | --- |
| **MEI** | até R$ 81 mil/ano | **1 colaborador** | 2 |
| **ME** | até R$ 360 mil/ano | **9 colaboradores** | 10 |
| **EPP** | acima de R$ 360 mil/ano (até R$ 4,8 milhões/ano) | **49 colaboradores** | 50 |

\* Faixas de comércio/serviços adotadas pelo Sebrae (equivalente ao limite de funcionários do porte), coerentes com o foco do projeto em prestadores de serviço. Para o segmento **indústria**, o sistema deve usar **ME: até 19** e **EPP: até 99** colaboradores. Os valores de faturamento seguem o protótipo do Figma; o limite de colaboradores é uma regra de produto derivada do porte.

### Papéis

| Papel | Quem é | O que pode fazer |
| --- | --- | --- |
| **Administrador (titular da conta)** | Quem cria a conta, informa o CNPJ e escolhe o porte (MEI, ME ou EPP) | Acesso completo: CRUD de serviços e clientes, criação/edição/exclusão de negócios, configurações da conta, gestão da equipe (convites e limites), permissões dos colaboradores, relatórios e dashboards |
| **Colaborador** | Usuário convidado pelo administrador (vendedor ou apoio operacional, vinculado à conta). | Criar negócios e movimentar etapas do funil. Não visualiza os valores dos negócios. **Por padrão, não pode editar nem excluir negócios**. Essas permissões só existem se o administrador liberar explicitamente, por colaborador. |

**Gestão da equipe:**
- Os convites são feitos em **Configurações › Equipe** (conforme o protótipo).
- Cada colaborador ativo ocupa uma vaga no limite do porte.
- Ao remover um colaborador, a vaga é liberada.
- Ao atingir o limite, o sistema bloqueia novos convites e informa o motivo.
- O administrador pode liberar ou revogar, a qualquer momento, as permissões de editar e excluir de cada colaborador; a mudança vale imediatamente.

> **Visão de valores:** as telas do protótipo representam a visão do **administrador**. O colaborador não visualiza os valores dos negócios, nem no funil, nem no detalhe do negócio, nem nos relatórios.

## ✨ Funcionalidades principais

**Área pública**
- Breve apresentação institucional da aplicação.

**Cadastro e acesso**
- Cadastro da conta em **3 etapas**:
  1. Dados do responsável: nome, sobrenome, e-mail corporativo, WhatsApp, senha e aceite dos termos;
  2. Dados da empresa: nome, CNPJ, segmento, **porte (MEI, ME ou EPP)**, cidade e UF;
  3. Confirmação do e-mail com código de 6 dígitos.
- Validação de CNPJ (formato e dígitos verificadores; o protótipo prevê consulta automática de razão social, endereço e CNAE).
- **Teste de 14 dias**, sem cartão de crédito.
- Login, logout e recuperação de senha.
- Convite de colaboradores após a criação da conta, em **Configurações › Equipe**.

**Área administrativa** (protegida por login e senha)
- **Painel de gestão:** visão geral com atalhos, serviços em execução, concluídos no mês, faturamento do mês, atividades do dia, inteligência comercial e KPIs do mês;
- **Funil de vendas:** quadro com etapas Prospecção, Qualificação, Envio de proposta, Reunião agendada, Negociação e Fechamento; arrastar cards entre etapas; filtros; criação de novo negócio; detalhe do negócio com abas Resumo, WhatsApp, Proposta, Pessoas, Documentos e Histórico; marcar como ganho/perdido;
- **Clientes:** cadastro, listagem, edição e exclusão de clientes;
- **Serviços em execução:** acompanhamento dos serviços/projetos contratados;
- **Relatórios:** faturamento, conversão, previsão ponderada, ranking por vendedor, motivos de perda e comparativos por período;
- **Configurações › Equipe:** convidar, remover e gerenciar colaboradores, respeitando o limite do porte; liberar/bloquear permissões de edição e exclusão;
- CRUD completo de serviços (catálogo), restrito ao administrador;
- **Dashboards:** quantidade de negócios por etapa, evolução do funil, faturamento mensal/trimestral/semestral/anual e comparativo entre anos.

## 🚫 Fora do escopo

- Acesso do cliente do prestador de serviço à aplicação (não há usuário-cliente);
- **Cadastro de colaboradores acima do limite do porte da conta** (MEI: 1; ME: 9; EPP: 49 no segmento de serviços);
- Múltiplos administradores por conta (a conta tem um titular administrador);
- Chat ou mensagens internas entre cliente e prestador; integração automática de envio/recebimento com WhatsApp (a aba do protótipo serve para registrar o histórico; a comunicação segue por canais externos);
- Pagamento ou cobrança integrada (o teste de 14 dias não inclui checkout/assinatura);
- Geração automática de orçamento (valor definido manualmente pelo prestador);
- Aplicativo mobile nativo *(possibilidade futura, ainda em avaliação)*;
- Frameworks back-end (PHP);
- Desenvolvimento de APIs próprias;
- Integração com IA.

## 🛠️ Stack tecnológica

- **Back-end:** PHP puro
- **Front-end:** Tailwind CSS, Bootstrap e JavaScript
- **Banco de dados:** MySQL via phpMyAdmin
- **Design/Protótipo:** Figma
- **Gestão do projeto:** Trello
- **Versionamento:** GitHub
- **Ambiente local:** XAMPP
- **Editor:** VS Code

## 📐 Requisitos

### Funcionais
- Cadastro de conta em 3 etapas, com dados do responsável, dados da empresa (incluindo CNPJ e porte) e confirmação de e-mail;
- Validação de CNPJ;
- Login do administrador e dos colaboradores, com autenticação via banco de dados;
- Recuperação de senha;
- Criação de negócios (cliente, responsável, etapa, origem e previsão de fechamento; concorrente e condição de pagamento são complementares; valor restrito ao administrador);
- Listagem, triagem e movimentação de negócios entre as etapas do funil;
- Detalhe do negócio com tarefas, documentos, proposta, pessoas e histórico;
- CRUD de clientes;
- CRUD de serviços, restrito ao administrador;
- Acompanhamento de serviços em execução;
- Gestão de equipe em Configurações › Equipe: convidar, remover e listar colaboradores;
- Controle do limite de colaboradores conforme o porte da conta;
- Controle de visibilidade do valor do negócio: somente o administrador visualiza e edita o valor;
- Bloqueio, por padrão, das ações de editar e excluir negócio para o colaborador, com liberação por colaborador pelo administrador;
- Exibição de painel de gestão e relatórios (funil, conversão, faturamento);
- Área administrativa acessível somente a usuários autenticados;
- Isolamento dos dados por conta (cada empresa vê apenas seus próprios clientes, negócios e serviços).

### Não funcionais
- Aplicação em PHP puro no back-end e Tailwind CSS, Bootstrap e JavaScript no front-end;
- Banco de dados MySQL, administrado via phpMyAdmin;
- Ambiente de desenvolvimento local em XAMPP;
- Controle de acesso baseado em papel (administrador x colaborador);
- Limite de colaboradores validado no servidor, não apenas na interface;
- Interface seguindo a identidade visual definida pela equipe;
- Responsividade mínima adequada para uso em desktop;
- Senhas armazenadas com hash, nunca em texto puro;
- Sessões autenticadas e proteção das rotas administrativas.

### Regras de negócio

1. Cada conta pertence a uma empresa e é criada por um administrador (titular), com nome da empresa, CNPJ, segmento, porte (MEI, ME ou EPP), cidade e UF.
2. O porte escolhido no cadastro define o limite de colaboradores da conta, além do administrador:
   - **MEI:** 1 colaborador;
   - **ME:** até 9 colaboradores;
   - **EPP:** até 49 colaboradores.
   *(Faixas de comércio/serviços. Para indústria: ME até 19 e EPP até 99.)*
3. O administrador não ocupa vaga de colaborador.
4. O administrador pode convidar, remover e gerenciar colaboradores em Configurações › Equipe, respeitando o limite do porte.
5. O sistema bloqueia novos convites quando o limite de colaboradores ativos do porte é atingido; ao remover um colaborador, a vaga é liberada.
6. O administrador é o único com acesso completo: CRUD de serviços e clientes, configurações da conta, gestão da equipe, permissões e relatórios financeiros.
7. O colaborador pode criar negócios e movimentar etapas do funil.
8. Por padrão, o colaborador **não pode editar nem excluir** negócios; essa permissão só fica disponível se o administrador liberar explicitamente, por colaborador.
9. O administrador pode revogar, a qualquer momento, as permissões concedidas a um colaborador; a mudança reflete imediatamente no acesso dele.
10. Cada negócio representa uma oportunidade e deve conter, no mínimo: cliente, responsável, valor, etapa, origem e previsão de fechamento. O valor é um campo restrito ao administrador.
11. O negócio segue o fluxo de etapas do funil: **Prospecção → Qualificação → Envio de proposta → Reunião agendada → Negociação → Fechamento**; a movimentação é sempre uma ação manual do usuário (arrastar ou selecionar a etapa).
12. O sistema mantém o histórico de mudanças de etapa, tarefas, documentos e interações de cada negócio, servindo de base para os relatórios.
13. Os relatórios de faturamento consideram os negócios ganhos/fechados, a data de fechamento e o valor do negócio.
14. O valor do negócio é definido pelo administrador e pode se basear em um serviço cadastrado no catálogo, sem obrigatoriedade de valor fixo.
15. O CRUD de serviços é restrito ao administrador.
16. O cadastro inicia um período de teste de 14 dias, sem cartão de crédito; cobrança/assinatura não faz parte desta entrega.
17. O e-mail do administrador deve ser confirmado por código de 6 dígitos antes do primeiro acesso.
18. O colaborador não visualiza os valores dos negócios em nenhuma tela; o campo de valor é restrito ao administrador.
19. Os dados de cada conta são isolados: nenhum usuário pode acessar clientes, negócios, serviços ou relatórios de outra empresa.

## ✅ Critérios de aceite

- Cadastro em 3 etapas salvando corretamente os dados do responsável, da empresa e do porte;
- CNPJ validado (formato e dígitos verificadores);
- Confirmação de e-mail por código de 6 dígitos;
- Login funcional autenticando contra o banco MySQL, tanto para administrador quanto para colaborador;
- Recuperação de senha funcionando;
- Área administrativa inacessível sem autenticação;
- **Limite de colaboradores por porte funcionando:**
  - MEI: 1 colaborador ativo; o 2º convite é bloqueado;
  - ME: até 9 colaboradores ativos; o 10º convite é bloqueado;
  - EPP: até 49 colaboradores ativos; o 50º convite é bloqueado;
  - O administrador não conta como colaborador;
  - A remoção de um colaborador libera uma nova vaga.
- Administrador consegue convidar, remover e listar colaboradores em Configurações › Equipe;
- Colaborador consegue criar e mover negócios, mas não visualiza os valores e não consegue editar ou excluir enquanto a permissão estiver bloqueada;
- Colaborador não visualiza valores de negócios em nenhuma tela;
- Administrador consegue liberar/bloquear a permissão de editar e excluir de cada colaborador, e essa mudança reflete imediatamente no acesso dele;
- Funil com as seis etapas e movimentação de cards entre elas;
- Detalhe do negócio com tarefas, documentos, proposta, pessoas e histórico;
- CRUD de Clientes e CRUD de Serviços com as quatro operações funcionando, com serviços restritos ao administrador;
- Painel de gestão e relatórios exibindo corretamente contagem por etapa, conversão e faturamento por período;
- Dados isolados por conta, sem acesso cruzado entre empresas;
- Banco de dados com as entidades de conta, usuário, cliente, serviço, negócio e histórico relacionadas e com integridade referencial;
- No mínimo 8 páginas/telas navegáveis (login, cadastro, painel, funil, clientes, serviços, relatórios e configurações/equipe);
- Interface consistente com o Manual de Identidade Visual.

## 🗺️ Cronograma / marcos

| Marco | Entrega |
| --- | --- |
| Marco 1 | Definição do projeto, persona e escopo |
| Marco 2 | Nome da aplicação, identidade visual e Manual de Identidade Visual (Figma) |
| Marco 3 | Protótipos de telas (login, cadastro em 3 etapas, painel, funil, clientes, serviços, relatórios e configurações/equipe) no Figma |
| Marco 4 | Modelagem do banco (contas, usuários, portes/limites, clientes, serviços, negócios, etapas e histórico) e criação do banco MySQL |
| Marco 5 | Autenticação, cadastro, confirmação de e-mail, recuperação de senha e gestão de equipe com limite por porte |
| Marco 6 | CRUD de clientes e serviços, funil de vendas e permissões de colaboradores |
| Marco 7 | Painéis, relatórios, integração completa (HTML/CSS + PHP + MySQL) e testes |
| Marco 8 | Entrega final e apresentação |

## 👥 Equipe (Bkll)

| Papel | Responsável | Responsabilidades principais |
| --- | --- | --- |
| Back-end Lead | Kaique | Estrutura PHP, regras de negócio, autenticação, integração com o banco |
| Front-end Lead | Leonardo | Implementação das páginas com HTML/CSS, Tailwind, Bootstrap e JavaScript, e integração com PHP |
| Design Lead | Luis Felipe, Kaique, Leonardo | Identidade visual, experiência do usuário, protótipos no Figma |
| Project Management Lead | Luis Felipe | Organização de tarefas, prazos, Trello e alinhamento da equipe |

## ⚠️ Riscos conhecidos

| Risco | Impacto | Mitigação |
| --- | --- | --- |
| Subestimar esforço de autenticação/segurança e controle de permissões em PHP puro | Alto | Reservar tempo específico no cronograma para essa etapa |
| Escopo crescer além do combinado (chat, pagamentos etc.) | Alto | Manter este documento como referência de "fora do escopo" |
| Modelagem do banco mal planejada, especialmente para contas, portes, limite de colaboradores e permissões | Médio | Fechar o modelo entidade-relacionamento (incluindo contas, usuários, portes e permissões) antes de iniciar o desenvolvimento |
| Limite por porte aplicado só na interface e não no servidor | Alto | Validar o limite no back-end e cobrir com testes os cenários MEI, ME e EPP |
| Consulta automática de CNPJ depender de serviço externo | Médio | Validar formato/dígitos localmente e tratar a consulta à Receita como evolução |
| Mudança de porte da empresa não prevista | Médio | Definir se o porte pode ser alterado e como o novo limite se aplica, sem remover colaboradores automaticamente |
| Upload de documentos sem antivírus (risco aceito no escopo da TASK-14) | Médio | Validar extensão e MIME real, usar nome aleatório, armazenar fora do docroot e servir somente por rota autenticada |

## 📦 Entregáveis

- Sistema de gestão de clientes, negócios e serviços (CRM), com cadastro, funil, painéis e gestão de equipe;
- Página de apresentação da aplicação.

## 📈 Indicadores de sucesso

- Todos os requisitos funcionais implementados e testados;
- Fluxo completo executável de ponta a ponta: administrador cria a conta → convida colaborador dentro do limite do porte → colaborador cria e move um negócio → administrador visualiza painéis e relatórios;
- Limite de colaboradores por porte funcionando corretamente (MEI: 1; ME: 9; EPP: 49 no segmento de serviços);
- Controle de visibilidade dos valores funcionando: administrador visualiza, colaborador não visualiza;
- Controle de permissões dos colaboradores funcionando corretamente (bloqueado por padrão, liberável pelo administrador);
- Dados isolados por conta, sem acesso cruzado entre empresas;
- Zero acesso não autorizado à área administrativa;
- Entrega dentro dos marcos definidos no cronograma;
- Avaliação positiva quanto à aderência aos requisitos da disciplina.

---

> ✅ **Atualização:** este README foi revisado com base nos protótipos do Figma. O limite de colaboradores segue o porte da conta (MEI, ME ou EPP). As demais regras continuam sujeitas a validação com a equipe.
