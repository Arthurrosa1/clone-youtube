# Relatório — desempenho e disponibilidade das dependências externas

Spec: [`docs/specs/06-dependencias-externas.md`](../specs/06-dependencias-externas.md) · Medições em 08/12/2026.

## Como foi medido e o que ficou de fora

- **Rede (feito)**: `curl` a partir de uma máquina WSL2 no Brasil, 3 repetições por recurso, registrando DNS, conexão TCP, TLS, TTFB, tempo total e bytes transferidos. Isso mede o custo de cada domínio e o peso de cada arquivo, mas não o efeito na renderização.
- **Lighthouse (não feito)**: o Lighthouse 12.8.2 foi instalado, mas o Chromium disponível (o do Playwright) não abre neste ambiente porque faltam bibliotecas do sistema (`libnspr4.so`), e instalá-las exige `sudo`. Por isso **não há números de LCP, CLS, TBT e score** neste relatório; nada abaixo foi estimado como se fosse medido. O `lighthouserc.json` está pronto para medir no CI (ver "Orçamento de desempenho").
- **Indisponibilidade no navegador (não feito)**: pelo mesmo motivo, o bloqueio de domínios e o timeout não foram testados no navegador. O comportamento em caso de falha abaixo é deduzido da marcação e das regras de carregamento do HTML e precisa ser confirmado com os testes de navegador da spec 02 (`page.route(...).abort()` e respostas penduradas).

## Base (antes)

### Página publicada (Vercel)

| Medição | `/` | `/video` |
| --- | --- | --- |
| HTML (gzip) | 2.405 B | 2.788 B |
| TTFB, 1ª requisição (cold start da função PHP) | **2,29 s** | — |
| TTFB, demais requisições | 0,37–0,62 s | 0,28–0,86 s |

O cold start da função PHP (2,3 s) é a maior latência medida e não depende de terceiros. Fica registrado, mas está fora do escopo desta spec.

Arquivos locais (gzip, servidos pela Vercel): `home.css` 1,4 KB, `video.css` 2,5 KB, `theme.css` 0,7 KB, `theme.js` 2,1 KB.

### Dependências externas

| Dependência | Requisições | Bytes (rede) | Custo de conexão medido | Bloqueia a renderização? |
| --- | --- | --- | --- | --- |
| Google Fonts — CSS (`fonts.googleapis.com`) | 1 | 1,8 KB gzip (22 KB sem compressão, 36 `@font-face`) | conexão + TLS ≈ 0,19 s; total ≈ 0,29 s | **Sim** (`<link rel="stylesheet">` no `<head>`) |
| Google Fonts — fonte (`fonts.gstatic.com`) | 1 (latin) | 42,1 KB | conexão + TLS ≈ 0,12–0,18 s; total ≈ 0,19–0,27 s | Não (`display=swap`), mas só começa depois do CSS acima |
| Miniaturas (`i.ytimg.com`, `hqdefault.jpg`) | 12 em `/`, 11 em `/video` | **297 KB** em `/`, **319 KB** em `/video` | conexão + TLS ≈ 0,12–0,14 s; 0,18–0,68 s por imagem | Não, mas sem `width`/`height` causam deslocamento de layout |
| Player (`youtube.com/embed`) | HTML + JS + CSS + outros | HTML 60,3 KB gzip; `base.js` **504 KB** gzip (1,73 MB descomprimido); `ytembeds` JS 169 KB gzip; `www-player.css` 58 KB gzip — **≈ 792 KB só nesses 4 arquivos**, antes de qualquer clique | TTFB do HTML ≈ 0,44 s | Não bloqueia a página, mas compete por rede e CPU |
| Lupa (`cdn-icons-png.flaticon.com`) | 1 | 14,1 KB (PNG 512×512 exibido em ~20 px) | — | Não |
| `youtube.com/watch` e `/results` | 0 (só links) | — | — | — |

Observações:

- O Google Fonts entrega a Roboto como **fonte variável**: as quatro espessuras pedidas (400, 500, 600 e 700) apontam para o **mesmo arquivo** woff2 por subconjunto. Na prática, a página baixa 1 arquivo de 42 KB para o subconjunto latin, e os 36 `@font-face` cobrem cirílico, grego, vietnamita etc., que a página não usa.
- A cadeia da fonte é serial: HTML → CSS do googleapis (nova conexão) → woff2 do gstatic (outra conexão). São duas conexões novas, com ~0,2 s de configuração cada, antes de a fonte final aparecer.
- Uma das 23 miniaturas (`Ly1o219rj5U`) **não tem versão WebP** (`vi_webp/…/hqdefault.webp` → 404).
- Miniatura de ID inexistente: `404` com corpo de 1.097 B (imagem cinza), confirmando o caso descrito na spec 05.

### Comportamento em caso de falha (deduzido; confirmar na spec 02)

| Dependência | Falha imediata (bloqueada/offline) | Pendurada (timeout) |
| --- | --- | --- |
| Google Fonts CSS | A página renderiza com Arial (fallback do `font-family`) | **Pior caso**: folha de estilo no `<head>` bloqueia a primeira renderização até o navegador desistir da conexão, que pode levar dezenas de segundos. Violaria o critério "≤ 3 s" da spec. |
| Google Fonts woff2 | Arial | Arial durante o período de swap; troca quando chegar |
| Miniaturas | Ícone de imagem quebrada (tratado na spec 05) | Espaço vazio que depois "pula" (sem dimensões reservadas) |
| Player | Área do player vazia/preta | Idem; o restante da página não é afetado |
| Flaticon | Botão de busca sem ícone (o `aria-label` mantém o nome acessível) | Idem |

## Decisões

| # | Opção | Decisão | Motivo |
| --- | --- | --- | --- |
| D1 | Hospedar a Roboto localmente | **Adotada (implementada)** | Elimina 2 conexões (~0,4 s de configuração somadas, medidas) e o **único CSS de terceiros que bloqueia a renderização**, o que resolve o pior caso de timeout. Mesmos bytes (42 KB) e mesmo arquivo variável. Também resolve a questão de privacidade (nenhum IP enviado ao Google para carregar a fonte). |
| D2 | Reduzir espessuras | **Adotada (implícita na D1)** | Com o arquivo variável, um único woff2 cobre 100–900; não há o que cortar em bytes. O peso 500 não é usado no CSS (`grep font-weight`: só 600 e 700, além do 400 padrão). |
| D3 | Fachada do player | **Adotada (implementada, 12/12/2026)** | Maior economia medida: ≈ 792 KB (gzip) e várias conexões a menos na página de vídeo antes de qualquer interação, mais que o dobro de todas as miniaturas juntas. A página mostra a miniatura (`hqdefault`, com `fetchpriority="high"`) e um `<button>` "Reproduzir vídeo: …"; o iframe de `youtube-nocookie.com` (`?autoplay=1`) só é criado no clique e recebe o foco. O timeout de 10 s da spec 05 (R14) passa a contar a partir do clique. Sem JS, um `<noscript>` mostra o iframe direto. |
| D4 | Miniaturas em WebP | **Não adotada** | Economia medida pequena: −14% na home (297 → 254 KB) e −10% no vídeo (319 → 287 KB), e algumas miniaturas WebP são **maiores** que o JPEG. Além disso, um ID não tem WebP, e `<picture>` **não** volta para o JPEG quando a fonte WebP responde 404. Alternativa mais eficaz para a spec 05: usar `mqdefault.jpg` (320×180, já em 16:9) nas recomendações, que são exibidas pequenas: 181 KB contra 319 KB (−43%). |
| D5 | `preconnect` para `i.ytimg.com` | **Não adotada** | As `<img>` estão no HTML inicial; o *preload scanner* do navegador abre a conexão com o `i.ytimg.com` assim que lê o HTML, então o `preconnect` não antecipa quase nada. Sem medição no navegador, não há dado que justifique. Reavaliar se a spec 05 passar a inserir imagens por JS. |
| D6 | Dividir `theme.js` (inline mínimo + `defer`) | **Adiada** | O arquivo tem 2,1 KB gzip, vem da mesma origem (mesma conexão HTTP/2) e custa no máximo uma ida e volta. O ganho não pôde ser medido sem Lighthouse, e a mudança colide com a spec 05 (adiciona a classe `js` em `theme.js`) e com o teste "sem flash" da spec 02. Reavaliar com o Lighthouse CI rodando. |

### Itens "já decididos" na spec que ficaram com outras specs

- **Remover o ícone do Flaticon**: não feito aqui; fica com a spec 01 (troca pelo SVG inline). Medido: 14,1 KB e 1 conexão a mais só para um ícone de ~20 px.
- **`loading="lazy"` nas miniaturas**: não feito aqui; fica com a spec 05. Hoje todas as 12/11 miniaturas (297/319 KB) são baixadas no carregamento.

## Implementado nesta spec

1. **Roboto local** — `public/fonts/roboto-latin-v51.woff2` (43.136 B, subconjunto latin, variável) + `public/fonts/OFL.txt` (licença). `layout.blade.php` faz `preload` do arquivo e declara o `@font-face` inline (`font-weight: 100 900`, `font-display: swap`, mesmo `unicode-range` do Google). O nome do arquivo inclui a versão (`v51`) para permitir cache `immutable`.
2. **`vercel.json`** — rota estática para `/fonts/*` antes do fallback para o PHP (sem ela, a fonte cairia no Laravel e daria 404), com `cache-control: public, max-age=31536000, immutable`.
3. **`php artisan catalog:check-thumbnails`** — faz `HEAD` em paralelo (`Http::pool`) na miniatura de cada vídeo único do catálogo (21 IDs) e sai com código 1, listando ID, status e título, se alguma responder erro ou não responder. Rodado em 08/12/2026: 21 de 21 disponíveis.
4. **`.github/workflows/catalog.yml`** — roda o comando toda segunda-feira às 06:00 (Brasília) e sob demanda.
5. **`lighthouserc.json`** — orçamento de desempenho (abaixo).
6. Testes: `tests/Feature/CheckThumbnailsCommandTest.php` (com `Http::fake`) e `tests/Feature/ExternalDependenciesTest.php` (nenhuma URL do Google Fonts nas páginas, `preload` presente, arquivo da fonte e licença existem, rota da Vercel antes do fallback).

## Depois

| Medição | Antes | Depois |
| --- | --- | --- |
| Domínios de terceiros para a fonte | 2 | 0 |
| Recursos de terceiros que bloqueiam a renderização | 1 (CSS do Google Fonts) | 0 |
| Bytes da fonte | 42,1 KB + 1,8 KB de CSS | 42,1 KB |
| Recurso local servido | — | `/fonts/roboto-latin-v51.woff2` → 200, `font/woff2`, 43.136 B (verificado com `php artisan serve`) |
| LCP / CLS / TBT / score | não medido | não medido (ver acima) |

### Fachada do player (D3)

| Medição em `/video`, antes do clique | Antes | Depois |
| --- | --- | --- |
| Requisições a `youtube.com/embed` e scripts do player | HTML + `base.js` + `ytembeds` + CSS + outros (≈ 792 KB gzip nos 4 principais) | 0 (verificado no Playwright: nenhuma requisição a `/embed/` até o clique) |
| Domínio do player | `www.youtube.com` | `www.youtube-nocookie.com` |
| LCP / TBT | não medido | não medido (Lighthouse CI ainda não roda) |

Testes: `ExternalDependenciesTest` (nenhum iframe fora do `<noscript>`, botão com nome acessível, URL sem cookies) e `tests/e2e/pages.spec.ts` (nada baixado antes do clique; clique e Enter inserem o iframe e o foco vai para ele). As referências de screenshot de `/video` foram regeradas.

## Orçamento de desempenho no CI

`lighthouserc.json` sobe `php artisan serve --port=8123`, mede `/` e `/video` 5 vezes (mediana) e falha se: score < 90, LCP > 2,5 s, CLS > 0,05 ou TBT > 200 ms. Recursos que bloqueiam a renderização geram aviso.

Para plugar no workflow de testes da spec 02 (`.github/workflows/tests.yml`), adicionar um job:

```yaml
  lighthouse:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: "8.2", coverage: none }
      - run: composer install --no-interaction --no-progress --prefer-dist
      - run: cp .env.example .env && php artisan key:generate
      - uses: actions/setup-node@v4
        with: { node-version: 22 }
      - run: npx --yes @lhci/cli@0.14 autorun
      - if: failure()
        uses: actions/upload-artifact@v4
        with: { name: lighthouse-report, path: lighthouse-report }
```

Pendências:

- Com o CLS atual (miniaturas sem dimensões) e todas as imagens baixadas de uma vez, é provável que o orçamento **falhe até as specs 05 e 01 entrarem**. Isso não foi medido; se acontecer, ligar o job como `continue-on-error: true` até lá.
- A spec pede que as miniaturas sejam servidas localmente nesse job para os números não dependerem da rede. O Lighthouse CI não intercepta requisições; a forma mais simples é uma variável de ambiente (ex.: `THUMBNAIL_BASE_URL`) que o `Video::thumbnailUrl()` respeite, apontando para imagens em `public/`. Não implementado aqui para não mexer em `Video.php`, que a spec 05 está alterando.

## Critérios de aceitação da spec

- [x] O relatório cobre todas as dependências da tabela de contexto.
- [~] Comportamento em caso de falha documentado, incluindo timeout: **deduzido**, não medido no navegador.
- [~] "Nenhuma dependência externa bloqueia a renderização por mais de 3 s quando pendurada": o único bloqueador (CSS do Google Fonts) foi removido; falta confirmar no navegador.
- [ ] Orçamento rodando no CI: configuração pronta, job não criado (depende da spec 02).
- [x] `catalog:check-thumbnails` lista os IDs com problema e sai com código ≠ 0.
