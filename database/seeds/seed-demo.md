# Seed de demonstração — Blue Box

Arquivos:

- `database/seeds/seed-demo.sql` — dados das contas 1, 2 e 3.
- `bin/seed-demo.php` — executa o SQL e gera os arquivos.
- `bin/seed-files.php` — gera/valida apenas o PDF e o DOCX.

> **Atenção:** o seed é destrutivo para os dados das contas **1, 2 e 3** e deve
> ser usado somente em desenvolvimento. Ele não cria nem apaga tabelas.

## Pré-requisitos

1. Banco de desenvolvimento com o schema da Etapa 0 importado.
2. Migrations aplicadas (clientes, serviços, funil, tarefas, documentos,
   propostas, interações, pessoas, comentários, notificações, motivos de perda,
   execuções e histórico de porte).
3. IDs 1–13 livres em `contas` e nas tabelas filhas. O seed usa IDs fixos;
   em uma base com outros dados nesses IDs, use um banco de desenvolvimento
   vazio ou remova apenas os registros conflitantes.

## Execução

```bash
php bin/seed-demo.php
```

O comando executa o SQL, confere os volumes e gera:

```text
storage/uploads/1/6/demo_doc_0001.pdf
storage/uploads/1/9/demo_doc_0002.docx
```

No banco, `documentos.caminho` fica `uploads/1/6/...` e `uploads/1/9/...`,
relativo a `storage/`, que é o formato resolvido pelo `DocumentService` atual.

### Opções

```bash
php bin/seed-demo.php --sql-only     # não gera arquivos
php bin/seed-demo.php --files-only   # não executa o SQL
php bin/seed-demo.php --force        # sobrescreve os arquivos existentes
php bin/seed-demo.php --help
```

Recarregar é seguro para as contas 1–3: o bloco de limpeza apaga somente os
dados dessas contas antes de inserir novamente, sem duplicar registros.

### Apenas arquivos

```bash
php bin/seed-files.php
php bin/seed-files.php --force
php bin/seed-files.php --check
```

`--check` valida existência, tamanho e assinatura (`%PDF-`/`PK`) e responde
`ok` ou `missing` para cada arquivo.

## Credenciais

Senha de todos os usuários: `BlueBox@2026!`

| E-mail | Papel | Conta |
| --- | --- | --- |
| `rafael@aurora.test` | Administrador | 1 — Ateliê Aurora Design |
| `ana@aurora.test` | Colaboradora padrão | 1 — Ateliê Aurora Design |
| `bruno@aurora.test` | Colaborador com editar/excluir/fechar | 1 — Ateliê Aurora Design |
| `carla@oficina.test` | Administradora | 2 — Oficina Norte |
| `diego@metalhorizonte.test` | Administrador | 3 — Metalúrgica Horizonte |

Convite pendente: `/convite/demo-maria-2026` → `maria@oficina.test`.

## Segurança

- Execute apenas via CLI e com `APP_ENV` diferente de `production`.
- Os dados são fictícios e usam o domínio `.test`.
- O hash bcrypt do seed é público de propósito e **não deve ser usado em
  produção**.
- Nenhum script imprime senha, hash ou token completo.
