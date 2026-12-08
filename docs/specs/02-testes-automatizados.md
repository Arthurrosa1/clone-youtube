# 02 — Testes automatizados para a interface, os links e a persistência do tema

## Contexto

Hoje existem quatro testes em `tests/Feature/PagesTest.php` (PHPUnit), que verificam o HTML renderizado: status 200, títulos, CSS/JS incluídos, URLs de miniatura e redirecionamentos legados. Nada do que roda no navegador é testado: `theme.js` (tema inicial, alternância, `localStorage`, `meta[theme-color]`, `aria-pressed`, acompanhamento do tema do sistema), layout responsivo e o comportamento dos links.

Também não há CI: os testes só rodam com `composer test` manualmente.

## Objetivo

Cobrir três áreas com testes automáticos rodando em CI a cada push e PR:

1. **Interface**: as páginas renderizam e se comportam corretamente no navegador.
2. **Links**: rotas internas respondem; links externos estão bem formados e com os atributos certos.
3. **Persistência do tema**: o tema escolhido sobrevive a recarregar a página e a navegar entre `/` e `/video`.

## Escopo

- Ampliar os testes PHPUnit (HTML e links).
- Adicionar testes de navegador com **Playwright** (`@playwright/test`), apenas como dependência de desenvolvimento.
- Workflow do GitHub Actions.

## Fora de escopo

- Verificar se as URLs externas respondem (rede instável deixaria o CI intermitente). Isso fica para um job agendado opcional, descrito na spec 06.
- Testes de leitor de tela (manuais; spec 07).

## Decisão: Playwright × Laravel Dusk

| | Playwright | Dusk |
| --- | --- | --- |
| Emular `prefers-color-scheme` e `prefers-reduced-motion` | Nativo (`colorScheme`, `reducedMotion`) | Via flags do Chrome, frágil |
| Múltiplos navegadores | Chromium, Firefox, WebKit | Só Chrome |
| Screenshots comparativos | Nativo (`toHaveScreenshot`) | Não |
| axe-core (spec 07) | `@axe-core/playwright` | Integração manual |
| Custo | Exige Node **só para testes** | Só PHP |

**Recomendação: Playwright.** O README continua dizendo que Node não é necessário para *rodar* o projeto, e passa a dizer que é necessário para os testes de navegador.

## Requisitos

### PHPUnit (`tests/Feature`)

1. **R1** — Cada link externo de vídeo (`.video a`, `.video-recomendado`) tem `target="_blank"` e `rel` contendo `noopener` e `noreferrer`.
2. **R2** — Todos os IDs do `VideoRepository` casam com `^[A-Za-z0-9_-]{11}$`, e `url()`, `embedUrl()` e `thumbnailUrl()` usam `https://`.
3. **R3** — Nenhum ID repetido dentro de `homeFeed()` nem dentro de `recommendations()`.
4. **R4** — Toda imagem local referenciada nas views (`asset('images/…')`) existe em `public/images`.
5. **R5** — `<html lang>` é `pt-BR` (ver spec 07; hoje cai em `en` quando `APP_LOCALE` não está definida, como na Vercel).

### Playwright (`tests/e2e`)

6. **R6 — Tema inicial**: sem valor salvo, `colorScheme: 'dark'` resulta em `html[data-theme="dark"]`, e `'light'` em `light`.
7. **R7 — Alternância**: clicar em `.theme-toggle` troca `data-theme`, grava `clone-youtube-theme` no `localStorage`, atualiza `aria-pressed`, `aria-label` e `meta[name="theme-color"]` (`#ffffff` / `#0f0f0f`).
8. **R8 — Persistência**: após escolher escuro, recarregar mantém escuro; navegar `/` → `/video` mantém escuro; mesmo com o sistema em claro.
9. **R9 — Sem flash**: o tema salvo já está aplicado no primeiro paint (verificar `data-theme` em `page.addInitScript`/`domcontentloaded` antes de qualquer clique).
10. **R10 — Tema do sistema**: sem escolha salva, `page.emulateMedia({ colorScheme })` muda o tema em tempo real; com escolha salva, não muda.
11. **R11 — Movimento reduzido**: com `reducedMotion: 'reduce'`, a troca é imediata (sem a classe `theme-transition`).
12. **R12 — Links internos**: logo do YouTube em `/video` leva a `/`; `/pi.html` e `/index.html` redirecionam.
13. **R13 — Interface**: a home mostra 12 cartões; a página de vídeo mostra o iframe do player e 11 recomendações; nenhum erro no console.
14. **R14 — Responsividade**: screenshots de referência em 375, 900 e 1440 px para as duas páginas, nos dois temas.
15. **R15** — As specs 03, 04, 05 e 07 adicionam os próprios testes nesta estrutura.

### Infra

16. **R16** — `playwright.config.ts` sobe o servidor com `webServer: { command: 'php artisan serve --port=8123', url: 'http://127.0.0.1:8123' }`.
17. **R17** — Projetos Playwright: `chromium` e `webkit` (o WebKit não tem View Transitions em todas as versões, então exercita o fallback de `theme.js`).
18. **R18** — As miniaturas externas são interceptadas com `page.route('https://i.ytimg.com/**', …)` e respondidas com uma imagem local, para os testes não dependerem da rede e os screenshots serem estáveis. O iframe do YouTube é bloqueado do mesmo jeito.
19. **R19** — Workflow `.github/workflows/tests.yml`: job `phpunit` (PHP 8.2 e 8.4) e job `e2e` (instala Node, `npx playwright install --with-deps chromium webkit`, roda os testes e publica o relatório HTML como artefato quando falha).

## Estrutura

```text
package.json                 # devDependencies: @playwright/test, @axe-core/playwright
playwright.config.ts
tests/e2e/
├── fixtures.ts              # bloqueio de rede externa, helpers de tema
├── theme.spec.ts            # R6–R11
├── navigation.spec.ts       # R12
├── pages.spec.ts            # R13–R14
└── __screenshots__/
tests/Feature/
├── PagesTest.php
└── LinksTest.php            # R1–R5
```

Scripts:

```json
{ "scripts": { "test:e2e": "playwright test", "test:e2e:update": "playwright test --update-snapshots" } }
```

## Critérios de aceitação

- [ ] `composer test` e `npm run test:e2e` passam localmente.
- [ ] O workflow roda em push e PR e falha quando algum teste falha.
- [ ] Um teste de persistência do tema quebra se a chave do `localStorage` mudar ou se `theme.js` deixar de rodar no `<head>`.
- [ ] Nenhum teste acessa a internet.
- [ ] O README explica como rodar os testes de navegador.

## Arquivos afetados

- Novos: `package.json`, `package-lock.json`, `playwright.config.ts`, `tests/e2e/*`, `tests/Feature/LinksTest.php`, `.github/workflows/tests.yml`
- Alterados: `.gitignore` (`node_modules`, `test-results`, `playwright-report`), `.vercelignore` (idem), `README.md`
