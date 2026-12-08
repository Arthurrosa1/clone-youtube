# 05 — Estados de carregamento e imagens alternativas para miniaturas externas

## Contexto

As miniaturas vêm de `https://i.ytimg.com/vi/<id>/hqdefault.jpg` (`Video::thumbnailUrl()`), usadas em `video-card` (12 na home) e `recommended-video` (11 na página de vídeo). Hoje:

- Não há `width`/`height` nem `loading="lazy"`: a página "pula" (CLS) conforme as imagens chegam e todas são baixadas logo no carregamento.
- Enquanto carregam, aparece espaço vazio.
- Se a imagem falhar (rede, bloqueador, domínio indisponível), o navegador mostra o ícone de imagem quebrada.
- **Detalhe importante**: para um vídeo removido ou privado, o `i.ytimg.com` responde **404 com uma imagem cinza de 120×90**. Como o corpo é uma imagem válida, o navegador **dispara `load`, não `error`**. O fallback precisa detectar esse caso pelo `naturalWidth`.
- O iframe do player também fica em branco até carregar.

## Objetivo

O usuário sempre vê algo coerente no lugar de cada miniatura: um *skeleton* enquanto carrega e uma imagem alternativa local se ela falhar, sem saltos de layout.

## Escopo

Miniaturas da home e das recomendações, e o player da página de vídeo.

## Fora de escopo

- Hospedar as miniaturas localmente ou usar um proxy (avaliado na spec 06).
- Substituir o iframe por uma "fachada" clicável (spec 06 decide; se for adotada, esta spec se aplica à imagem da fachada).

## Requisitos

### Reserva de espaço e carregamento

1. **R1** — Todas as miniaturas com `width="480" height="360"` (tamanho do `hqdefault`) e `aspect-ratio: 16 / 9` + `object-fit: cover` no CSS (o `hqdefault` é 4:3 com faixas pretas; cortar mantém o visual atual).
2. **R2** — `loading="lazy"` e `decoding="async"` em todas, **exceto** nas primeiras 4 da home e nas 2 primeiras recomendações, que ficam `loading="eager"`, e a primeira com `fetchpriority="high"` (candidatas a LCP).

### Skeleton

3. **R3** — O contêiner da miniatura (`.thumbnail-wrap`, criado também no `video-card`) tem fundo `var(--surface-background)` com uma animação de brilho (*shimmer*) enquanto a imagem não carregou.
4. **R4** — A imagem começa com `opacity: 0` e aparece com transição de 200 ms ao carregar (classe `is-loaded`). Com `prefers-reduced-motion: reduce`, sem shimmer nem transição.
5. **R5** — Sem JS, as imagens aparecem normalmente (o estado inicial "invisível" só se aplica com uma classe `js` no `<html>`, posta por `theme.js`).
6. **R6** — Imagens que já estavam no cache e completaram antes do JS rodar (`img.complete && img.naturalWidth > 0`) são tratadas como carregadas na inicialização.

### Fallback

7. **R7** — Cadeia por miniatura: `hqdefault.jpg` → `mqdefault.jpg` → imagem local `public/images/thumbnail-fallback.svg`.
8. **R8** — Avança na cadeia no evento `error` **ou** quando `load` termina com `naturalWidth === 120` (placeholder do YouTube).
9. **R9** — O fallback local é um SVG 16:9 leve (< 2 KB), coerente com os dois temas (usa `currentColor`/cores neutras), com ícone de play e sem texto embutido.
10. **R10** — Ao usar o fallback, o contêiner recebe `data-fallback`, mostrando o título do vídeo sobreposto para o cartão continuar identificável. O `alt` original é mantido.
11. **R11** — A cadeia fica em `data-fallbacks` (JSON) gerado pelo servidor (`Video::thumbnailFallbacks()`), para que a regra de URLs fique só no PHP.
12. **R12** — Os listeners de `error`/`load` são registrados por delegação na fase de captura (`document.addEventListener('error', …, true)`), cobrindo imagens que falham antes do `DOMContentLoaded`. Para garantir isso, o script que trata as imagens é inline/no `<head>` ou checa `img.complete` (R6).

### Player

13. **R13** — O `.player` mostra um skeleton até o `load` do iframe.
14. **R14** — Se o iframe não carregar em 10 s, mostra a miniatura do vídeo com um link "Assistir no YouTube" (`$video->url()`).

## Design técnico

- `public/js/media.js` com `markLoaded(img)`, `nextFallback(img)` e a inicialização.
- Novo componente `<x-thumbnail :video="$video" :eager="$loop->index < 4" />` usado pelos dois cartões, para não duplicar atributos.
- CSS do skeleton em `base.css` (spec 01).

## Critérios de aceitação

- [ ] CLS < 0,05 na home e na página de vídeo (Lighthouse, mobile).
- [ ] Com `i.ytimg.com` bloqueado, todas as miniaturas mostram o fallback com título, sem ícones quebrados.
- [ ] Com um ID inexistente (ex.: trocar temporariamente um ID no repositório), o cartão cai no fallback mesmo com resposta 404 + imagem cinza.
- [ ] Em rede lenta (Slow 3G no DevTools) aparece o shimmer e depois a imagem, com fade.
- [ ] Na home, só as miniaturas próximas da área visível são baixadas no carregamento.
- [ ] Sem JS, as miniaturas aparecem.

## Testes (Playwright, spec 02)

- `page.route('https://i.ytimg.com/**/hqdefault.jpg', r => r.abort())` → verifica `mqdefault`.
- Abortar tudo → verifica `thumbnail-fallback.svg` e `data-fallback`.
- Responder 404 com um PNG de 120×90 → verifica o fallback (R8).
- Atrasar a resposta → verifica a presença do skeleton antes de `is-loaded`.
- PHPUnit: `thumbnailFallbacks()` e atributos `width`/`height`/`loading` no HTML.

## Arquivos afetados

- Novos: `public/js/media.js`, `public/images/thumbnail-fallback.svg`, `resources/views/components/thumbnail.blade.php`, `tests/e2e/media.spec.ts`
- Alterados: `app/Data/Video.php`, `video-card.blade.php`, `recommended-video.blade.php`, `video.blade.php`, `layout.blade.php`, `theme.js` (classe `js`), `base.css`, `home.css`, `video.css`
