# 06 — Avaliar o desempenho e a disponibilidade das dependências externas

## Contexto

As páginas dependem destes serviços de terceiros:

| Dependência | Onde | Peso no carregamento | Se cair… |
| --- | --- | --- | --- |
| Google Fonts (Roboto 400/500/600/700) | `layout.blade.php`, as duas páginas | CSS bloqueante + 4 arquivos woff2, 2 conexões novas (`fonts.googleapis.com`, `fonts.gstatic.com`) | Arial como substituta; o CSS bloqueante pode atrasar o primeiro paint até dar timeout |
| Miniaturas `i.ytimg.com` | 12 na home, 11 no vídeo | ~23 imagens de ~20–40 KB, todas no carregamento (sem lazy) | Imagens quebradas (spec 05) |
| Player `youtube.com/embed` | Página de vídeo | Tipicamente várias centenas de KB a mais de 1 MB de JS antes de qualquer clique (medir) | Área preta/vazia |
| Ícone de lupa `cdn-icons-png.flaticon.com` | Home | 1 imagem, 1 conexão nova só para ela | Botão de busca sem ícone |
| `youtube.com/watch` e `/results` | Links | Nenhum | Links quebrados (fora do nosso controle) |

Também há uma questão de privacidade: carregar Google Fonts e o embed do YouTube envia o IP do visitante ao Google antes de qualquer interação (há decisões na Alemanha sob o GDPR sobre Google Fonts; a LGPD tem princípios parecidos).

## Objetivo

Medir o custo real de cada dependência, registrar o comportamento quando cada uma falha e decidir (com números) o que manter, substituir ou carregar sob demanda. **O entregável principal é um relatório com decisões**; as mudanças pequenas e de baixo risco já entram junto.

## Escopo

1. Medição de base (antes).
2. Testes de indisponibilidade de cada domínio.
3. Relatório com recomendações e decisão para cada dependência.
4. Implementação das decisões de baixo risco (listadas abaixo como "já decididas").
5. Orçamento de desempenho verificado em CI.

## Fora de escopo

- Fallback das miniaturas (spec 05).
- CDN própria ou proxy de imagens: no máximo avaliar no relatório.

## Método de medição

- **Ferramentas**: Lighthouse CLI (mobile, throttling padrão; mediana de 5 execuções), DevTools → Network para o detalhamento por domínio, e WebPageTest (opcional) para a primeira visita real.
- **Ambientes**: produção na Vercel (inclui cold start da função PHP; anotar separadamente o TTFB) e local (`php artisan serve`).
- **Páginas**: `/` e `/video`.
- **Métricas**: LCP, CLS, INP (ou TBT no laboratório), TTFB, bytes transferidos por domínio, número de requisições e conexões.
- **Indisponibilidade**: com DevTools → *Request blocking* (ou `page.route(...).abort()` no Playwright), bloquear um domínio por vez e também simular *timeout* (respostas penduradas, não só falha imediata) e registrar: a página renderiza? Em quanto tempo? Algo quebra visualmente?

## Decisões a avaliar (no relatório)

| # | Opção | Hipótese | Como validar |
| --- | --- | --- | --- |
| D1 | **Hospedar a Roboto localmente** (`public/fonts`, woff2, subconjunto latin, `font-display: swap`, `preload` do peso 400) | Remove 2 conexões e o CSS bloqueante; resolve a questão de privacidade | Comparar LCP e FCP antes e depois |
| D2 | **Reduzir pesos** da fonte (verificar se 600 é realmente usado no CSS) | Um arquivo a menos | `grep font-weight public/css` |
| D3 | **Fachada do player**: mostrar a miniatura + botão play e só inserir o iframe no clique (`youtube-nocookie.com`) | Grande economia de JS e conexões na página de vídeo | Bytes e TBT antes e depois; testar com teclado |
| D4 | Miniaturas em **WebP** (`i.ytimg.com/vi_webp/<id>/hqdefault.webp`) com `<picture>` | ~25–35% menos bytes | Comparar tamanhos dos 23 arquivos; conferir se o WebP existe para todos os IDs |
| D5 | `preconnect` para `i.ytimg.com` | Imagens acima da dobra começam antes | LCP da home |
| D6 | Separar `theme.js` em um script inline mínimo no `<head>` (só aplica o tema) + o resto com `defer` | Tira um script bloqueante da renderização | FCP; o teste de "sem flash" da spec 02 continua passando |

### Já decididas (implementar nesta spec)

- **Remover o ícone do Flaticon**, trocando pelo SVG inline (coincide com a spec 01; quem chegar primeiro implementa).
- **`loading="lazy"`** nas miniaturas fora da dobra (coincide com a spec 05).
- **Monitoramento simples de disponibilidade**: workflow agendado (semanal) que faz `HEAD` em cada `thumbnailUrl()` e falha se algum responder 404, detectando vídeos removidos do catálogo. Implementado como comando Artisan `catalog:check-thumbnails` para rodar também localmente.

## Orçamento de desempenho

Metas para a página inicial e a de vídeo, em mobile, medidas pelo Lighthouse:

| Métrica | Meta |
| --- | --- |
| Performance score | ≥ 90 |
| LCP | ≤ 2,5 s |
| CLS | ≤ 0,05 |
| TBT | ≤ 200 ms |
| Requisições a terceiros antes da interação | `/`: só miniaturas; `/video`: só miniaturas (se D3 for adotada) |

Verificado com `@lhci/cli` (Lighthouse CI) no workflow da spec 02, contra o servidor local, com `assert` nos limites acima. As miniaturas são servidas localmente nesse job (mesma interceptação da spec 02) para os números não dependerem da rede.

## Entregáveis

1. `docs/desempenho/relatorio-dependencias.md` com: tabela de base (antes), resultado dos testes de indisponibilidade, decisão para D1–D6 (adotar / não adotar / adiar, com motivo) e tabela depois.
2. PRs separados para cada decisão adotada (cada um com o antes/depois no texto do PR).
3. `lighthouserc.json` e job no CI.
4. Comando `catalog:check-thumbnails` + workflow agendado.
5. Seção "Observações" do README atualizada.

## Critérios de aceitação

- [ ] O relatório existe e cobre todas as dependências da tabela de contexto.
- [ ] Cada uma tem o comportamento em caso de falha documentado, incluindo timeout.
- [ ] Nenhuma dependência externa bloqueia a renderização do conteúdo principal por mais de 3 s quando está pendurada.
- [ ] O orçamento de desempenho roda no CI e passa.
- [ ] `php artisan catalog:check-thumbnails` lista os IDs com problema e sai com código ≠ 0 quando há algum.

## Arquivos afetados (prováveis)

- Novos: `docs/desempenho/relatorio-dependencias.md`, `lighthouserc.json`, `app/Console/Commands/CheckThumbnails.php` (ou closure em `routes/console.php`), `.github/workflows/catalog.yml`, possivelmente `public/fonts/*`
- Alterados: `layout.blade.php`, `video.blade.php` (D3), `theme.js` (D6), `.github/workflows/tests.yml`, `README.md`
