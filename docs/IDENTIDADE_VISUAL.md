# Identidade Visual

> Resumo das decisões visuais do Blue Box. O documento completo, com fluxos, telas e checklist de aderência ao protótipo, está em [`DESIGN_GUIDE_BLUEBOX_v2.pdf`](DESIGN_GUIDE_BLUEBOX_v2.pdf).

## Referências

- **Figma:** https://www.figma.com/design/OBsezunweXmTJy1RsgoktN/blueBox?node-id=712-2
- **Design Guide v2 (PDF):** [`DESIGN_GUIDE_BLUEBOX_v2.pdf`](DESIGN_GUIDE_BLUEBOX_v2.pdf)
- **Implementação:** `frontend/assets/css/app.css` (tokens globais) e CSS por página em `frontend/assets/css/`.

## Logo

- Arquivo principal: `frontend/assets/images/mascote/logo.png`
- Mascote: `frontend/assets/images/mascote/mascoteLoginPage.png`
- Aplicação em telas de autenticação, sidebar, landing e materiais de divulgação.

## Paleta implementada (15 tokens)

| Token | HEX | Aplicação |
|---|---|---|
| `navy` | `#07113E` | Texto forte, fundos escuros e botões escuros |
| `heading` | `#192168` | Títulos e textos de destaque |
| `primary` | `#4E55B9` | Ações primárias, links e estados ativos |
| `primary-hover` | `#3F46A6` | Hover de ações primárias |
| `sky` | `#CBE2FE` | Destaques suaves e ícones |
| `bg` | `#F7F8FC` | Fundo geral da aplicação |
| `surface` | `#FFFFFF` | Cards, painéis e modais |
| `border` | `#E6E8F2` | Bordas, divisores e contornos |
| `muted` | `#6B7099` | Texto secundário e metadados |
| `purple` | `#4B0090` | Prioridade/risco e ênfases |
| `amber` | `#FCAE0D` | Atenção e prazos próximos |
| `success` | `#16855B` | Sucesso, concluído e saudável |
| `danger` | `#C0392B` | Erro, exclusão e atraso crítico |
| `warning` | `#B7791F` | Avisos e estados intermediários |
| `info` | `#2F6FEB` | Informação e links auxiliares |

> A v1 do material de design citava 21 tokens. O CSS implementado possui 15; os valores de verde, vermelho e cinza foram alinhados ao código.

## Tipografia

| Uso | Família / medida |
|---|---|
| Título de página | **Roboto** · 28/1.2 · 600 |
| Título de seção | **Roboto** · 16 · 600 |
| Texto de interface | **Poppins** · 14/20 · 400 |
| Rótulo e metadado | **Poppins** · 12/16 · 500 |
| Landing page | **Inter** · 16/1.5 · 400–700 |

Arquivos locais em `frontend/assets/fonts/` (`poppins-*.woff2`, `roboto-*.woff2`, `inter-var.woff2`).

## Espaçamento, raios e sombras

- Base de espaçamento em múltiplos de **4 px**.
- Raios: **8 px** (`--bb-radius`) e **16 px** (`--bb-radius-lg`).
- Sombras em dois níveis: `0 1px 3px rgba(7, 17, 62, .08)` e `0 24px 60px rgba(7, 17, 62, .16)`.
- Layout responsivo com sidebar recolhível; a landing usa container de até **1248 px**.

## Componentes

- **Ações:** botão primário, secundário, ghost, link; estados hover, focus, disabled e loading.
- **Formulários:** campos com label, hint e erro; máscaras; selects nativos e dropdowns customizados; medidor de força de senha.
- **Superfícies:** cards de KPI, painéis, tabelas, badges, abas, modais, menus e estados vazios.
- **Feedback:** alertas de sucesso, erro e aviso; confirmações de exclusão; notificações de menção.
- **Ícones:** 65 arquivos PNG e 3 SVGs em `frontend/assets/icons/`, com controle de tamanho/cor no CSS.

## Aderência ao protótipo

O PDF v2 separa o que está implementado do que existe apenas no Figma. Resumo:

- **Implementado:** autenticação, cadastro em 3 etapas, recuperação de senha, painel, funil, detalhe do negócio, ganho/perdido, clientes (lista/CRUD), serviços em execução, relatórios, conta/equipe, agenda, trial, LGPD e notificações de menção.
- **Apenas protótipo:** login social, detalhe/exportação de clientes, progresso/valor/exportação de serviços, exportação PDF/meta/semana em relatórios, perfil com foto/fuso, preferências de notificação, integrações e cobrança.

Consulte o PDF para a matriz completa e as correções em relação à versão 1.
