# Definição do Projeto

## Equipe

**Nome da equipe:** Bkll

**Integrantes:**

| Nome | GitHub | Responsabilidade |
|---|---|---|
| Luis Felipe | [Lpeh7](https://github.com/Lpeh7) | Design, produto e gestão do projeto |
| Kaique Ribeiro | [kaique-santos-kairo](https://github.com/kaique-santos-kairo) | Back-end, regras de negócio e banco de dados |
| Leonardo Oliveira | [leopoliveir-prog](https://github.com/leopoliveir-prog) | Front-end, interface e integração com o PHP |

**Professor:** Eduardo Inocencio

## Aplicação

**Nome:** Blue Box

**Segmento:** CRM web para prestadores de serviço formalizados como MEI, ME ou EPP.

**Problema:** O prestador de serviço concentra vendas, execução e administração, mas mantém clientes, propostas, tarefas e faturamento espalhados entre WhatsApp, planilhas, redes sociais e anotações. Falta visão do funil, histórico centralizado e acompanhamento financeiro.

**Público-alvo:** Prestadores de serviço MEI, ME e EPP com time comercial pequeno, ticket alto e ciclo de venda de semanas. O seed de demonstração usa arquitetura, engenharia e design como exemplos.

**Objetivo:** Centralizar a operação comercial em uma aplicação web única, com funil visual, propostas, tarefas, agenda, relatórios e gestão de equipe, mantendo os dados isolados por conta e os valores financeiros restritos ao administrador.

## Funcionalidades iniciais

- Landing page pública com apresentação do produto, recursos, FAQ e chamadas para cadastro/login;
- Cadastro em 3 etapas: responsável, empresa (CNPJ, razão social, segmento, ramo, porte e cidade/UF) e confirmação de e-mail por código de 6 dígitos;
- Login, logout, “lembrar de mim”, recuperação/redefinição de senha e aceite de convite;
- Trial de 14 dias iniciado após a confirmação do e-mail, com bloqueio ao vencer;
- Painel de gestão com atividades do dia, KPIs, inteligência comercial, ranking, motivos de perda e aprovações;
- Funil de vendas com seis etapas, arrastar cards, filtros, detalhe do negócio, tarefas, comentários, notificações, interações de WhatsApp, pessoas, documentos, propostas e histórico;
- Marcação de ganho (a partir de Fechamento e com valor) e perda (com motivo obrigatório);
- CRUD de clientes, com bloqueio de exclusão de cliente com negócios vinculados;
- Catálogo de serviços com CRUD restrito ao administrador e acompanhamento das execuções;
- Agenda mensal derivada de tarefas, previsões de fechamento e execuções;
- Relatórios de faturamento, conversão, previsão ponderada, funil, perdas e ranking, com recortes mensal, trimestral, semestral, anual e personalizado;
- Equipe com convites, cancelamento/reenvio, remoção, reativação, limite por porte e permissões de editar, excluir e fechar negócios;
- Conta com dados cadastrais, status do trial/plano, alteração de porte com histórico e solicitação de exclusão (LGPD);
- Notificações internas de menção em comentários;
- Segurança com CSRF, rate limiting, hash de senha, sessões versionadas, prepared statements, CSP e uploads protegidos.

## Entidades iniciais do banco

1. `contas` — empresa/titular, porte, ramo, status, trial e plano;
2. `usuarios` — administrador e colaboradores, permissões, sessão e status;
3. `convites` — convites de colaboradores e reserva de vaga;
4. `clientes` — carteira de clientes da conta;
5. `servicos` — catálogo de serviços;
6. `negocios` — oportunidades do funil;
7. `negocio_historico`, `negocio_comentarios`, `negocio_pessoas` — histórico, comentários e contatos do negócio;
8. `tarefas`, `documentos`, `propostas`, `interacoes` — operação do negócio;
9. `execucoes_servico` — execução dos serviços ganhos;
10. `motivos_perda`, `notificacoes`, `remember_tokens`, `rate_limits` — apoio ao funil, notificações e segurança;
11. `porte_historico`, `confirmacao_email`, `recuperacao_senha` — conta, confirmação e recuperação;
12. `schema_migrations` — controle de migrations.

**Relacionamento esperado:**

```text
CONTAS (1) -------- (N) USUARIOS
CONTAS (1) -------- (N) CLIENTES
CONTAS (1) -------- (N) SERVICOS
CONTAS (1) -------- (N) NEGOCIOS
USUARIOS (1) ------ (N) NEGOCIOS        [responsável]
NEGOCIOS (1) ------ (N) TAREFAS
NEGOCIOS (1) ------ (N) DOCUMENTOS
NEGOCIOS (1) ------ (N) PROPOSTAS
NEGOCIOS (1) ------ (N) NEGOCIO_PESSOAS
NEGOCIOS (1) ------ (0..1) EXECUCOES_SERVICO
```

## Links

- Figma: https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=712-2
- Board: Trello da equipe Bkll
- Organization: https://github.com/bkll-tsi
- Repositório: https://github.com/bkll-tsi/blueBox
