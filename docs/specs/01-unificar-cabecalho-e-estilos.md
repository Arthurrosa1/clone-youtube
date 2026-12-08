# 01 — Unificar o cabeçalho e os estilos das duas páginas

## Contexto

As duas páginas usam o mesmo `<x-layout>`, mas cada uma tem o seu cabeçalho escrito à mão e a sua folha de estilos completa:

- `home.blade.php`: cabeçalho com `<img>` soltos (menu, criar vídeo, notificações). As imagens não são botões, e a lupa vem de um ícone externo (`cdn-icons-png.flaticon.com`).
- `video.blade.php`: cabeçalho com `<button class="icon-button">`, lupa em SVG inline e agrupamentos `.header-left` / `.header-actions`.
- `home.css` (264 linhas) e `video.css` (597 linhas) repetem as variáveis de tema (`:root` e `html[data-theme="dark"]`), o reset, o `body` e os estilos de cabeçalho, busca e avatar, **com valores diferentes** (ex.: `--surface-background` vale `#f5f5f5` numa página e `#f2f2f2` na outra; `--surface-hover` só existe em `video.css`).
- `home.css` não tem nenhum `@media`; só a página de vídeo é responsiva.

## Objetivo

Um único componente de cabeçalho e uma única fonte de tokens e estilos de base, usados pelas duas páginas, sem mudança visual além da padronização intencional.

## Escopo

- Componente `<x-site-header>`.
- Nova folha `public/css/base.css` com tokens, reset, tipografia, cabeçalho, busca, `icon-button` e avatar.
- Limpar `home.css` e `video.css` para conter apenas o que é específico de cada página.
- Cabeçalho responsivo nas duas páginas.

## Fora de escopo

- Comportamento dos botões do cabeçalho (menu, criar, notificações): spec 03.
- Busca dentro da página: spec 04.
- Introduzir pré-processador ou build (Vite/Sass/Tailwind). O projeto continua sem Node para rodar.

## Requisitos

1. **R1** — O cabeçalho é renderizado por `resources/views/components/site-header.blade.php` nas duas páginas; nenhuma view de página contém marcação de cabeçalho.
2. **R2** — A versão base é a da página de vídeo: botões reais (`<button>`), lupa em SVG inline, `header-left` / `barra-pesquisa` / `header-actions`.
3. **R3** — Tokens de cor definidos uma única vez em `base.css`. Valores divergentes são reconciliados adotando os da página de vídeo (mais recentes e com `--surface-hover`).
4. **R4** — `x-layout` carrega, nesta ordem: `base.css`, CSS da página (`$stylesheet`), `theme.css`.
5. **R5** — O componente aceita propriedades para variações reais entre páginas, sem `@if` por nome de rota. Proposta inicial: `searchValue` (string, opcional; usado na spec 04).
6. **R6** — O cabeçalho funciona de 320 px até desktop, nas duas páginas, com as mesmas regras de `@media` hoje existentes em `video.css` para o cabeçalho.
7. **R7** — Nenhum recurso externo no cabeçalho (remover o ícone do Flaticon).

## Design técnico

```blade
{{-- resources/views/components/site-header.blade.php --}}
@props(['searchValue' => ''])
<header class="header">
    <div class="header-left">
        <button class="icon-button menu-button" type="button" aria-label="Abrir menu"> … </button>
        <a class="brand" href="{{ route('home') }}" aria-label="YouTube – início"> … </a>
    </div>
    <form class="barra-pesquisa" … role="search"> … </form>
    <div class="header-actions">
        … criar, notificações …
        <x-theme-toggle class="icon-button" />
        <x-profile-avatar />
    </div>
</header>
```

Separação dos estilos:

| Arquivo | Conteúdo |
| --- | --- |
| `base.css` | tokens claro/escuro, `*`, `body`, `input`, `button`, `.header*`, `.icon-button`, `.brand`, `.barra-pesquisa`, `.search-button`, `.logo-usuario`, `@media` do cabeçalho |
| `home.css` | `nav`, grade de vídeos, `.video`, badges de canal |
| `video.css` | player, canal, ações, descrição, recomendados |
| `theme.css` | sem mudanças (ícones sol/lua e transições) |

O seletor `.theme-toggle` que hoje está em `home.css` passa a usar `.icon-button` como na página de vídeo.

Passo a passo sugerido:

1. Capturar screenshots de referência das duas páginas (claro/escuro; 375, 900 e 1440 px), com Playwright se a spec 02 já existir ou manualmente.
2. Criar `base.css` movendo blocos de `video.css`.
3. Criar o componente e trocar as duas views.
4. Remover de `home.css` / `video.css` tudo o que foi para `base.css`.
5. Comparar com as referências; diferenças aceitas apenas no cabeçalho da home (que passa a ter o visual da página de vídeo).

## Critérios de aceitação

- [ ] `grep -n "<header" resources/views/*.blade.php` não retorna nada.
- [ ] `:root {` e `html[data-theme="dark"] {` aparecem apenas em `base.css`.
- [ ] Nenhuma URL `flaticon` no projeto.
- [ ] Os dois cabeçalhos ficam iguais em 375, 900 e 1440 px, nos temas claro e escuro.
- [ ] Conteúdo abaixo do cabeçalho sem regressão visual nas duas páginas.
- [ ] `composer test` passa.

## Testes

- PHPUnit: as duas páginas incluem `css/base.css` antes do CSS da página e contêm `role="search"` e `.theme-toggle` uma única vez.
- Playwright (spec 02): comparação de screenshots do cabeçalho entre `/` e `/video`.

## Arquivos afetados

- Novo: `resources/views/components/site-header.blade.php`, `public/css/base.css`
- Alterados: `resources/views/components/layout.blade.php`, `home.blade.php`, `video.blade.php`, `public/css/home.css`, `public/css/video.css`, `tests/Feature/PagesTest.php`, `README.md` (estrutura do projeto)
