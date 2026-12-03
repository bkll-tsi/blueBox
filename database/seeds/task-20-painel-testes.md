# Massa de dados — TASK-20 (painel)

Arquivo SQL: `database/seeds/task-20-painel-testes.sql`

## Como carregar

### phpMyAdmin

1. Selecionar o banco `bluebox`.
2. Abrir **Importar**.
3. Escolher o arquivo `database/seeds/task-20-painel-testes.sql`.
4. Executar.

### Linha de comando

```bash
mysql -u root bluebox < database/seeds/task-20-painel-testes.sql
```

O script cria/recria apenas as contas **9001 a 9006**. Pode ser executado novamente sem duplicar os dados dessas contas.

## Credenciais

Senha de todos os usuários: `BlueBox@2026!`

| Conta | Uso | E-mail | Papel |
| --- | --- | --- | --- |
| 9001 | KPIs e visão do colaborador | `painel.kpi.admin@bluebox.test` | administrador |
| 9001 | KPIs e visão do colaborador | `painel.kpi.colab@bluebox.test` | colaborador |
| 9002 | Atividades do dia | `painel.atividades.admin@bluebox.test` | administrador |
| 9003 | Inteligência comercial | `painel.inteligencia.admin@bluebox.test` | administrador |
| 9004 | Painel vazio | `painel.vazio.admin@bluebox.test` | administrador |
| 9005 | Limite do mês | `painel.limite.admin@bluebox.test` | administrador |
| 9006 | Conta bloqueada | `painel.bloqueado.admin@bluebox.test` | administrador |

## Cenários e resultados esperados

### Conta 9001 — CT-20-01 / CT-20-02

Acessar `/painel` como `painel.kpi.admin@bluebox.test`.

| Indicador | Valor esperado |
| --- | --- |
| Faturamento do mês | R$ 50.000,00 |
| Negócios ganhos | 10 |
| Novos leads | 18 |
| Conversão | 66,7% |
| Ticket médio | R$ 5.000,00 |
| Previsão ponderada | R$ 10.200,00 |
| Serviços em execução | 4 |
| Concluídos no mês | 8 |

Os 4 serviços ativos estão ligados somente a negócios **ganhos**:

- 9009 e 9010, ganhos no mês corrente;
- 9019 e 9020, ganhos no mês anterior, usados apenas para manter 4 execuções ativas.

Nenhuma execução está ligada a negócio aberto, então o mesmo negócio não aparece
ao mesmo tempo no funil e em “Serviços em execução”.

Depois, entrar como `painel.kpi.colab@bluebox.test`:

- devem aparecer apenas Negócios ganhos, Novos leads, Serviços em execução e Concluídos no mês;
- não deve existir nenhum valor financeiro no HTML, em `data-*` ou em resposta JSON.

### Conta 9002 — CT-20-03

Acessar `/painel` como `painel.atividades.admin@bluebox.test`.

Devem aparecer em “Atividades de hoje”:

- **Tarefa A — hoje 00:00** com badge **Atrasada**;
- **Tarefa B — hoje 23:59** sem badge;
- **Negócio com previsão hoje**.

Não devem aparecer:

- Tarefa C — ontem;
- Tarefa D — amanhã;
- Tarefa E — concluída;
- Negócio com previsão amanhã;
- Negócio ganho com previsão hoje.

### Conta 9003 — CT-20-04

Acessar `/painel` como `painel.inteligencia.admin@bluebox.test`.

| Bloco | Valor esperado |
| --- | --- |
| Negócios parados | 2 |
| Fechamentos próximos | 2 |
| Motivos de perda | Preço 5, Prazo 3, Concorrente 2 |

A perda com motivo “Preço” de 91 dias atrás não deve ser contada.

### Conta 9004 — CT-20-05A

Acessar `/painel` como `painel.vazio.admin@bluebox.test`.

Esperado:

- contagens em zero;
- faturamento, ticket, conversão e previsão exibindo `—`;
- “Nenhuma atividade para hoje”;
- “Sem negócios parados”.

### Conta 9005 — CT-20-05B

Acessar `/painel` como `painel.limite.admin@bluebox.test`.

Esperado:

- o negócio ganho no primeiro dia do mês corrente entra no faturamento;
- o negócio aberto com previsão no último dia do mês corrente entra na previsão ponderada;
- o negócio ganho no último dia do mês anterior não entra;
- o negócio ganho no primeiro dia do mês seguinte não entra;
- o negócio aberto com previsão no mês anterior não entra.

Valores esperados:

| Indicador | Valor |
| --- | --- |
| Faturamento do mês | R$ 1.000,00 |
| Negócios ganhos | 1 |
| Novos leads | 2 |
| Conversão | 100,0% |
| Ticket médio | R$ 1.000,00 |
| Previsão ponderada | R$ 800,00 |
| Serviços em execução | 0 |
| Concluídos no mês | 0 |

### Conta 9006 — bloqueio

Acessar `/painel` como `painel.bloqueado.admin@bluebox.test`.

Esperado:

- redirecionamento para `/trial-expirado`;
- o painel não deve renderizar.

## Observações

- As datas são relativas a `CURDATE()`/`NOW()`; a massa continua válida em qualquer data.
- O schema atual valida `negocios.etapa` por `CHECK`; não é necessário criar etapas em `funil_etapas`.
- Se o banco estiver com outro conjunto de migrations, os IDs 9001–9006 continuam isolados das contas reais.
