# Acessibilidade — registro de testes

Meta: **WCAG 2.2 nível AA** nas páginas `/` e `/video` (spec `docs/specs/07-acessibilidade.md`).

## Situação dos problemas A1–A10

| # | Problema | Situação |
| --- | --- | --- |
| A1 | Ícones do cabeçalho da home são `<img>` | **Pendente — spec 01** (cabeçalho unificado com `<button>`) |
| A2 | Itens do menu lateral não eram links | Resolvido: `<ul>` de `<a>`, "Início" com `aria-current="page"`, "Esportes" aponta para `/?categoria=nba` (filtro da spec 04); os demais usam `#` até existir destino |
| A3 | Cartão com link só na miniatura | Resolvido: um link por cartão, no título (`<h2><a>`), área clicável estendida com `::after`; miniatura com `alt=""` |
| A4 | `aria-label` em `<span>` do badge | Resolvido: badge com `aria-hidden="true"` (o nome do canal já está em texto) |
| A5 | `lang="en"` em produção | Resolvido: padrão `pt_BR` em `config/app.php` e `APP_LOCALE=pt_BR` no `vercel.json` |
| A6 | Nova aba sem aviso | Resolvido: "(abre em nova aba)" oculto + ícone discreto (`<x-new-tab-hint>`) |
| A7 | Sem "Pular para o conteúdo" | Resolvido: primeiro elemento focável, aponta para `<main id="conteudo" tabindex="-1">` |
| A8 | Foco pouco visível | Resolvido: `:focus-visible` com 2 px em `--focus-ring` (`public/css/a11y.css`); o campo de busca mostra o foco no formulário |
| A9 | Home sem `<h1>` | Resolvido: `<h1>` visualmente oculto "Vídeos recomendados"; títulos dos cartões viraram `<h2>` |
| A10 | Contraste | Ver tabela abaixo; corrigida a borda do campo de busca |

Fora deste trabalho:

- **R11** (gaveta do menu, diálogos, chips, avisos seguindo o APG): os componentes ainda não existem; verificar quando as specs 03 e 04 forem integradas.
- **Botão "Gostei"** na página de vídeo: `aria-label="Gostei"` não contém o texto visível "2 mil" (WCAG 2.5.3). Fica para a spec 03, que reestrutura o botão ("Gostei, 2.000 curtidas").
- **Reflow do cabeçalho da home em 320 px**: depende do cabeçalho responsivo da spec 01. A grade e o menu lateral da home já se ajustam (`a11y.css`).

## Contraste dos tokens (calculado, fórmula WCAG)

| Par | Tema | Razão | Mínimo | Resultado |
| --- | --- | --- | --- | --- |
| `#0f0f0f` texto / `#fff` | claro | 19,17 | 4,5 | OK |
| `#606060` texto secundário / `#fff` | claro | 6,29 | 4,5 | OK |
| `#606060` / `#f2f2f2` (superfície) | claro | 5,62 | 4,5 | OK |
| `#606060` / `#e5e5e5` (hover) | claro | 4,99 | 4,5 | OK |
| `#f1f1f1` texto / `#0f0f0f` | escuro | 16,97 | 4,5 | OK |
| `#aaa` texto secundário / `#0f0f0f` | escuro | 8,25 | 4,5 | OK |
| `#aaa` / `#272727` | escuro | 6,43 | 4,5 | OK |
| `#aaa` / `#3f3f3f` | escuro | 4,53 | 4,5 | OK (no limite) |
| `#fff` / badges (`#c8102e`, `#333`, `#8b0000`, `#497d43`) | ambos | 5,88 / 12,63 / 10,01 / 4,89 | 4,5 | OK (e agora decorativos) |
| Borda do campo de busca `#c6c6c6` / `#fff` | claro | 1,71 | 3 | **Falhava** → `--control-border: #8a8a8a` (3,45) |
| Borda do campo de busca `#303030` / `#121212` | escuro | 1,42 | 3 | **Falhava** → `--control-border: #717171` (3,84) |
| Foco `#065fd4` / `#fff`, `#f2f2f2`, `#e5e5e5` | claro | 5,84 / 5,22 / 4,64 | 3 | OK |
| Foco `#3ea6ff` / `#0f0f0f`, `#272727`, `#3f3f3f` | escuro | 7,40 / 5,76 / 4,06 | 3 | OK |

`--border-color` continua igual: é usado só em divisores decorativos, que não precisam de 3:1.

## Testes automáticos

Já existem (PHPUnit, `tests/Feature/AccessibilityTest.php`): `lang="pt-BR"`, um `<h1>` por página, link de pular como primeiro elemento e `<main id="conteudo">`, hierarquia de títulos, um link por cartão, badge oculto, menu lateral com links e `aria-current`, aviso de nova aba em todos os `target="_blank"`, rótulo da duração.

Pendentes (dependem da suíte Playwright da spec 02):

- [ ] `@axe-core/playwright` em `/` e `/video`, temas claro e escuro, 375 e 1440 px, tags `wcag2a, wcag2aa, wcag21aa, wcag22aa`: zero violações.
- [ ] Ordem de tabulação (R9): primeiro Tab mostra o link de pular; Enter move o foco para `main`; sequência de nomes acessíveis conforme a ordem visual.
- [ ] Foco visível (R10): em cada elemento focado, `outline-style` ≠ `none` (exceção: `.video-link`, cujo contorno é desenhado no `::after` para cobrir o cartão).
- [ ] Alvo de toque ≥ 24×24 px (R13) em botões e links de ícone.
- [ ] Reflow (R16): 320 px e zoom de 200% sem rolagem horizontal.

## Roteiro manual com leitores de tela

Combinações: NVDA + Firefox e Chrome (Windows), VoiceOver + Safari (macOS e iOS), TalkBack + Chrome (Android), Orca + Firefox (Linux).

1. Abrir `/`: o título da página e o idioma estão corretos (pronúncia em português).
2. Navegar por títulos (H no NVDA, rotor no VoiceOver): estrutura h1 → h2 coerente.
3. Navegar por regiões: cabeçalho, busca, navegação, principal.
4. Percorrer um cartão: anuncia título, canal e "abre em nova aba" uma vez, sem repetir o link.
5. Buscar "dexter" (spec 04): o número de resultados é anunciado.
6. Alternar o tema: o estado ("pressionado") é anunciado.
7. Em `/video`: o player é anunciado pelo título; curtir, inscrever e compartilhar anunciam o novo estado e os avisos (spec 03).
8. Abrir e fechar a gaveta do menu: o foco entra, Esc fecha, o foco volta.

## Resultados

Nenhuma execução registrada ainda.

| Data | Leitor (versão) | Navegador (versão) | SO | Passo | Resultado | Problema | Correção |
| --- | --- | --- | --- | --- | --- | --- | --- |
| | | | | | | | |
