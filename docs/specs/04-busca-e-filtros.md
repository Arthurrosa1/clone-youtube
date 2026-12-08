# 04 — Busca e filtros de vídeos dentro da própria página

## Contexto

O formulário de busca (`.barra-pesquisa`) envia `search_query` para `https://www.youtube.com/results`; o usuário sai do site. A home mostra os 12 vídeos de `VideoRepository::homeFeed()`, de quatro "temas": NBA, programação (Augusto Galego), Dexter e Breaking Bad. Não existe nenhum filtro.

## Objetivo

Buscar e filtrar os vídeos do catálogo local na home, com resultado imediato enquanto se digita e URLs que podem ser compartilhadas.

## Escopo

- Busca textual no catálogo da home.
- Chips de filtro por categoria, acima da grade.
- Busca a partir da página de vídeo, que leva à home com o termo.

## Fora de escopo

- Buscar no YouTube via API.
- Filtros por duração/data (o feed não tem esses dados).
- Filtrar as recomendações da página de vídeo.

## Requisitos

### Dados

1. **R1** — `Channel` ganha `category` (`nba`, `programacao`, `series`). Dexter e Breaking Bad ficam em `series`. As categorias e seus rótulos ("NBA", "Programação", "Séries") ficam num único lugar (enum `App\Data\Category`).

### Servidor (funciona sem JS)

2. **R2** — `GET /?q=<termo>&categoria=<slug>` filtra no `HomeController` via um novo `VideoRepository::search(?string $q, ?Category $categoria)`.
3. **R3** — A busca é insensível a maiúsculas **e a acentos** (`Str::ascii` + `mb_strtolower`) e procura em título, nome do canal e resumo. Vários termos são combinados com E (`"top plays"` exige as duas palavras).
4. **R4** — `categoria` inválida é ignorada (sem erro 500 nem 404). `q` é cortado em 100 caracteres.
5. **R5** — O formulário do cabeçalho passa a ter `action="{{ route('home') }}"`, `name="q"` e o valor atual preenchido (`searchValue` da spec 01). Isso vale também na página de vídeo.

### Cliente (aprimoramento progressivo)

6. **R6** — Na home, digitar filtra os cartões em tempo real (debounce de 150 ms), escondendo-os com o atributo `hidden`; o servidor não é chamado.
7. **R7** — Os dados de busca ficam em `data-search` no `<article>` (texto já normalizado pelo servidor), então o JS não duplica a regra de normalização: ele só normaliza o termo digitado com `normalize('NFD').replace(/\p{Diacritic}/gu, '')`.
8. **R8** — A URL é atualizada com `history.replaceState` (`?q=…&categoria=…`), sem criar uma entrada de histórico a cada tecla.
9. **R9** — Enviar o formulário na home não recarrega a página quando o JS está ativo.

### Chips

10. **R10** — Linha de chips: "Tudo", "NBA", "Programação", "Séries". São links (`<a href="?categoria=nba">`) para funcionar sem JS; com JS, filtram no lugar.
11. **R11** — Chip ativo com `aria-current="true"`; seleção única; combina com a busca textual.
12. **R12** — Em telas estreitas, os chips rolam na horizontal sem quebrar o layout.

### Resultado

13. **R13** — Contador acessível: `<p role="status">` com "4 vídeos encontrados" (singular/plural correto). Fica visualmente oculto quando não há filtro.
14. **R14** — Sem resultados: mensagem "Nenhum vídeo encontrado para “termo”", botão "Limpar filtros" e link "Pesquisar “termo” no YouTube" (mantém a funcionalidade atual como saída).
15. **R15** — O termo é escapado no HTML (Blade `{{ }}`) e no JS (`textContent`, nunca `innerHTML`).

## Design técnico

```php
// VideoRepository
public function search(?string $query = null, ?Category $category = null): array
{
    return array_values(array_filter($this->homeFeed(), fn (Video $v) =>
        ($category === null || $v->channel->category === $category)
        && $this->matches($v, $query)));
}
```

- JS em `public/js/search.js` (`defer`), carregado só pela home via um `@push('scripts')` / `@stack('scripts')` no layout.
- O título da aba reflete a busca: "termo – YouTube".

## Critérios de aceitação

- [ ] `/?q=breaking` mostra 3 vídeos; `/?q=programacao` encontra os vídeos com "programação"; `/?categoria=series` mostra 6.
- [ ] `/?q=top&categoria=nba` combina os dois filtros.
- [ ] Com JS, digitar filtra sem recarregar e a URL acompanha; recarregar mostra o mesmo resultado.
- [ ] Sem JS, o formulário e os chips funcionam por navegação normal.
- [ ] Buscar na página de vídeo leva a `/?q=…`.
- [ ] `/?q=<script>alert(1)</script>` não executa nada.
- [ ] Leitor de tela anuncia o número de resultados.

## Testes

- PHPUnit: `VideoRepository::search` (acentos, maiúsculas, vários termos, categoria inválida, tamanho máximo) e `HomeController` com query string.
- Playwright: digitar e filtrar, chips, URL sincronizada, estado vazio, voltar/recarregar, JS desativado (`javaScriptEnabled: false`).

## Arquivos afetados

- Novos: `app/Data/Category.php`, `public/js/search.js`, `resources/views/components/filter-chips.blade.php`, `tests/Unit/VideoRepositorySearchTest.php`, `tests/e2e/search.spec.ts`
- Alterados: `app/Data/Channel.php`, `VideoRepository.php`, `HomeController.php`, `home.blade.php`, `video-card.blade.php`, `site-header.blade.php`, `layout.blade.php`, `home.css`
