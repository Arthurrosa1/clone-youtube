# 07 — Acessibilidade: navegação por teclado e testes com leitores de tela

## Contexto

Pontos encontrados lendo o código atual:

| # | Problema | Onde |
| --- | --- | --- |
| A1 | Ícones de menu, criar vídeo e notificações são `<img>`, não focáveis nem acionáveis | `home.blade.php` (resolvido pela spec 01) |
| A2 | Itens do menu lateral são `<div><img><p>`: não são links, não recebem foco | `home.blade.php` |
| A3 | No cartão de vídeo só a miniatura é link; o título (`<h3>`) não é clicável, e há um link por cartão cujo nome acessível é o `alt` da imagem | `video-card.blade.php` |
| A4 | `aria-label` em `<span>` sem `role` (badge do canal) é ignorado pela maioria dos leitores | `video-card.blade.php` |
| A5 | `<html lang>` vem de `app()->getLocale()`; `config/app.php` usa `'en'` como padrão e o `vercel.json` não define `APP_LOCALE`, então em produção a página sai como `lang="en"` com conteúdo em português | `layout.blade.php`, `vercel.json` |
| A6 | Links que abrem nova aba (`target="_blank"`) não avisam isso | cartões e recomendações |
| A7 | Sem link "Pular para o conteúdo" | layout |
| A8 | Sem estilo de foco próprio; em alguns botões com `border: 0` o contorno padrão some ou fica pouco visível no tema escuro | CSS |
| A9 | Home não tem `<h1>`; os títulos começam em `<h3>` | `home.blade.php` |
| A10 | Ícones em PNG preto são invertidos no tema escuro com `filter`; conferir contraste dos ícones e do texto secundário (`#606060` sobre `#fff`, `#aaa` sobre `#0f0f0f`) | CSS |

## Objetivo

Conformidade com **WCAG 2.2 nível AA** nas duas páginas: tudo pode ser usado só com teclado, com foco sempre visível, e o conteúdo é anunciado de forma correta e compreensível pelos principais leitores de tela.

## Escopo

- Correções de marcação, CSS e foco nas duas páginas.
- Testes automáticos com axe-core.
- Roteiro e registro de testes manuais com leitores de tela.

## Fora de escopo

- Acessibilidade de dentro do iframe do YouTube (responsabilidade do YouTube; só garantimos o `title` do iframe).
- Legendas e transcrição dos vídeos.

## Requisitos

### Estrutura e semântica

1. **R1** — `lang="pt-BR"`: definir `'locale' => env('APP_LOCALE', 'pt_BR')` em `config/app.php` e `APP_LOCALE=pt_BR` no `vercel.json` (A5).
2. **R2** — Link "Pular para o conteúdo" como primeiro elemento focável, visível ao receber foco, apontando para `<main id="conteudo" tabindex="-1">` (A7).
3. **R3** — Home com `<h1>` visualmente oculto ("Vídeos recomendados"); títulos dos cartões passam a `<h2>` (A9). Hierarquia sem saltos nas duas páginas.
4. **R4** — Menu lateral: cada item é `<a>` (para `#` enquanto não houver destino, ou para os filtros da spec 04 quando fizer sentido, ex.: "Esportes" → `/?categoria=nba`). O item da página atual tem `aria-current="page"` (A2).
5. **R5** — Cartão de vídeo: um único link por cartão, no título (`<h2><a>…</a></h2>`), com a área clicável estendida ao cartão todo via pseudo-elemento `::after` (padrão *block link*). A miniatura fica com `alt=""` porque o título já nomeia o link (A3).
6. **R6** — Badge do canal: `aria-hidden="true"` (o nome do canal já aparece em texto logo abaixo) (A4).
7. **R7** — Links que abrem nova aba têm o texto "(abre em nova aba)" visualmente oculto e um ícone discreto (A6).
8. **R8** — Classe utilitária `.sr-only` em `base.css`.

### Teclado e foco

9. **R9** — Ordem de tabulação segue a ordem visual: pular → menu → logo → busca → ações do cabeçalho → menu lateral → conteúdo → recomendações.
10. **R10** — `:focus-visible` com contorno de 2 px + `outline-offset: 2px`, contraste ≥ 3:1 contra o fundo nos dois temas; nenhum `outline: none` sem substituto (A8).
11. **R11** — Componentes das specs 03 e 04 (gaveta do menu, diálogos, chips, avisos) seguem os padrões do APG da W3C: Esc fecha, foco preso em modais, foco retorna ao elemento que abriu.
12. **R12** — Nenhum elemento focável fica escondido (gaveta fechada com `inert` ou `hidden`).
13. **R13** — Alvo de toque ≥ 24×24 px (WCAG 2.5.8) em todos os botões e links de ícone.

### Contraste e preferências

14. **R14** — Texto ≥ 4,5:1, ícones e bordas de componentes ≥ 3:1, nos dois temas (A10). Corrigir os tokens em `base.css` se necessário.
15. **R15** — `prefers-reduced-motion` respeitado em todas as animações novas (já é no tema).
16. **R16** — Zoom de 200% e largura de 320 px sem rolagem horizontal nem conteúdo cortado (WCAG 1.4.10).

## Testes

### Automáticos (spec 02)

- `@axe-core/playwright` em `/` e `/video`, temas claro e escuro, viewports 375 e 1440, com tags `wcag2a, wcag2aa, wcag21aa, wcag22aa`: **zero violações**.
- Teste de teclado: pressionar Tab a partir do início e comparar a sequência de nomes acessíveis focados com a ordem esperada (R9); verificar que o primeiro Tab mostra o link de pular e que Enter nele move o foco para `main`.
- Teste de foco visível: em cada elemento focado, `outline-style` ≠ `none`.
- PHPUnit: `<html lang="pt-BR">`, um único `<h1>` por página, `<main id="conteudo">`.

### Manuais com leitores de tela

Combinações (as mais usadas segundo a pesquisa WebAIM, mais a disponível no Linux):

| Leitor | Navegador | SO |
| --- | --- | --- |
| NVDA | Firefox e Chrome | Windows |
| VoiceOver | Safari | macOS |
| VoiceOver | Safari | iOS |
| TalkBack | Chrome | Android |
| Orca | Firefox | Linux (para o desenvolvedor testar no dia a dia) |

Roteiro (cada passo com resultado esperado):

1. Abrir `/`: o título da página e o idioma estão corretos (pronúncia em português).
2. Navegar por títulos (H no NVDA, rotor no VoiceOver): estrutura h1 → h2 coerente.
3. Navegar por regiões: cabeçalho, busca, navegação, principal.
4. Percorrer um cartão: anuncia título, canal e "abre em nova aba" uma vez, sem repetir o link.
5. Buscar "dexter" (spec 04): o número de resultados é anunciado.
6. Alternar o tema: o estado ("pressionado") é anunciado.
7. Em `/video`: o player é anunciado pelo título; curtir, inscrever e compartilhar anunciam o novo estado e os avisos (spec 03).
8. Abrir e fechar a gaveta do menu: o foco entra, Esc fecha, o foco volta.

Resultados registrados em `docs/acessibilidade/testes-leitores-de-tela.md` (data, versões do leitor e do navegador, passo, resultado, problema encontrado e link para a correção). Repetir o roteiro a cada mudança relevante de interface.

## Critérios de aceitação

- [ ] Zero violações do axe nas combinações acima.
- [ ] Todas as funções das duas páginas usáveis só com teclado, com foco sempre visível.
- [ ] Roteiro manual executado ao menos com NVDA + Firefox e VoiceOver + Safari, sem problemas bloqueantes em aberto.
- [ ] Problemas A1–A10 resolvidos ou justificados no registro.
- [ ] README cita o nível de conformidade buscado e o registro de testes.

## Arquivos afetados

- Novos: `docs/acessibilidade/testes-leitores-de-tela.md`, `tests/e2e/a11y.spec.ts`
- Alterados: `config/app.php`, `vercel.json`, `layout.blade.php`, `home.blade.php`, `video.blade.php`, `video-card.blade.php`, `recommended-video.blade.php`, `side-menu.blade.php` (spec 03), `base.css`, `home.css`, `video.css`, `tests/Feature/PagesTest.php`, `README.md`
