# 03 — Tornar interativos os botões de curtir, compartilhar, download, inscrição e menu

## Contexto

Na página de vídeo, os botões existem como `<button type="button">`, mas não fazem nada:

- `.like-button`: um único botão que contém o "gostei" (com o total, `$featured->likes`, uma string já formatada como `"2 mil"`) e o "não gostei".
- Botão "Compartilhar" e `.download-button`.
- `.botao-inscrever` ("Inscrever-se").
- `.menu-button` no cabeçalho. Na home, o menu é um `<img>` e o `<nav>` lateral é sempre fixo e visível (a spec 01 o transforma em botão).

Não há backend de usuários: o projeto não tem banco nem login.

## Objetivo

Dar comportamento real a esses botões, mantendo o estado no navegador (`localStorage`), com retorno visual e acessível.

## Escopo

Curtir/não gostei, compartilhar, download, inscrição (página de vídeo) e menu (cabeçalho, nas duas páginas).

## Fora de escopo

- Persistência no servidor ou contas de usuário.
- Baixar o vídeo de fato: viola os Termos de Serviço do YouTube.
- Botões "Criar" e "Notificações".

## Requisitos

### Curtir / não gostei

1. **R1** — Separar em dois botões dentro de um grupo (`role="group"`, `aria-label="Avaliação do vídeo"`): "Gostei" e "Não gostei", cada um com `aria-pressed`.
2. **R2** — Estados mutuamente exclusivos: `none` → `like` → `none`; `like` + clicar em "não gostei" → `dislike`.
3. **R3** — O total de curtidas soma 1 quando o estado é `like`. Para isso, `FeaturedVideo` ganha `likesCount: int` (ex.: `2000`), e o texto é formatado com `Intl.NumberFormat('pt-BR', { notation: 'compact' })`. O servidor renderiza o mesmo texto formatado (sem JS, a página continua correta).
   O texto visível fica compacto (2.000 e 2.001 aparecem ambos como "2 mil", como no YouTube); o `aria-label` repete o texto visível ("Gostei, 2 mil curtidas", WCAG 2.5.3 — nome contém o rótulo visível) e o número exato vai no `title` ("Gostei, 2.001 curtidas"), formatado com `Intl.NumberFormat('pt-BR')`.
4. **R4** — Ícone preenchido quando ativo (variante CSS/SVG; os PNGs atuais não têm versão preenchida, então trocar por SVG inline segue a linha da spec 01).

### Inscrição

5. **R5** — Alterna entre "Inscrever-se" e "Inscrito", com `aria-pressed` e estilo diferente (fundo neutro quando inscrito, como no YouTube).
6. **R6** — Ao cancelar a inscrição, pede confirmação num `<dialog>` nativo ("Cancelar inscrição em NBA Brasil?"), com foco preso e Esc para fechar.

### Compartilhar

7. **R7** — Se `navigator.share` existir, chama com `{ title, url }` usando a URL do vídeo no YouTube (`$video->url()`).
8. **R8** — Senão, copia a URL com `navigator.clipboard.writeText` e mostra o aviso "Link copiado".
9. **R9** — Se a cópia falhar (contexto não seguro, permissão negada), abre um `<dialog>` com a URL num `<input readonly>` já selecionado.
10. **R10** — `AbortError` (o usuário cancelou o compartilhamento) não mostra erro.

### Download

11. **R11** — Simulado: alterna entre "Download" e "Baixado" (salvo no `localStorage`) e mostra o aviso "Download simulado — vídeo salvo na sua biblioteca desta demonstração". O texto deixa claro que nenhum arquivo é baixado.

### Menu

12. **R12** — Desktop (≥ 1200 px) na home: alterna o `<nav>` entre expandido (ícone + texto, 200 px) e recolhido (só ícones, ~72 px). A preferência fica salva.
13. **R13** — Telas menores, e sempre na página de vídeo: abre o menu como gaveta sobreposta (`<dialog>` modal ou painel com `aria-modal`), com fundo escurecido; fecha com Esc, clique fora ou no próprio botão; o foco volta ao botão ao fechar.
14. **R14** — O botão reflete o estado com `aria-expanded` e `aria-controls`.
15. **R15** — Para a gaveta existir na página de vídeo, os itens do menu saem de `home.blade.php` para um componente `<x-side-menu>` (os mesmos 10 itens), usado pelas duas páginas.

### Comum

16. **R16** — Os avisos usam um componente único (`<div class="toast" role="status" aria-live="polite">`), visível por 3 s, um de cada vez.
17. **R17** — Estado salvo por vídeo: chave `clone-youtube-state`, valor JSON `{ "videos": { "<id>": { "rating": "like", "downloaded": true } }, "subscriptions": ["nba-brasil"], "menuCollapsed": false }`. JSON corrompido é descartado sem quebrar a página.
18. **R18** — Os botões continuam sendo `<button>` funcionando com Enter e Espaço; sem JS, a página fica igual à de hoje.

## Design técnico

- Novo `public/js/interactions.js`, carregado com `defer` pelo layout. `theme.js` continua no `<head>` sem `defer` (precisa rodar antes do primeiro paint).
- Para o JS saber qual vídeo e qual canal, os elementos recebem `data-video-id` e `data-channel-id`. Para isso, `Channel` ganha um campo `id` (a chave que já existe em `VideoRepository::$channels`).
- Módulo de estado pequeno (`loadState()`, `saveState(patch)`) que embrulha o `localStorage` em `try/catch` (Safari em modo privado pode lançar exceção).

## Critérios de aceitação

- [ ] Gostei/não gostei alternam como em R2, e o `title` passa de "Gostei, 2.000 curtidas" para "Gostei, 2.001 curtidas" (e volta ao desfazer).
- [ ] Recarregar a página mantém avaliação, inscrição, download e menu recolhido.
- [ ] Compartilhar funciona nos três caminhos (share, clipboard, dialog).
- [ ] Gaveta do menu: Esc fecha e o foco volta ao botão.
- [ ] Todos os botões funcionam só com teclado.
- [ ] Nenhum erro no console com o `localStorage` bloqueado.

## Testes (Playwright, spec 02)

- `interactions.spec.ts`: um teste por requisito de estado (R2, R3, R5, R6, R11, R12, R13, R17).
- Compartilhar: `page.addInitScript` para simular `navigator.share` presente/ausente e `clipboard.writeText` rejeitando; `context.grantPermissions(['clipboard-read', 'clipboard-write'])` para ler o que foi copiado.
- Viewports 375 e 1440 para o menu.

## Arquivos afetados

- Novos: `public/js/interactions.js`, `resources/views/components/side-menu.blade.php`, `resources/views/components/toast.blade.php`, `tests/e2e/interactions.spec.ts`
- Alterados: `video.blade.php`, `home.blade.php`, `site-header.blade.php` (spec 01), `layout.blade.php`, `app/Data/FeaturedVideo.php`, `app/Data/Channel.php`, `VideoRepository.php`, `video.css`, `home.css`, `base.css`
