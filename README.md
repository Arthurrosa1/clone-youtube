<div align="center">

# YouTube Clone

Uma recriação de páginas do YouTube, feita para praticar HTML, CSS, JavaScript e Laravel.

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![HTML5](https://img.shields.io/badge/HTML5-estrutura-E34F26?logo=html5&logoColor=white)](https://developer.mozilla.org/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-estilos-1572B6?logo=css3&logoColor=white)](https://developer.mozilla.org/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-tema%20interativo-F7DF1E?logo=javascript&logoColor=111)](https://developer.mozilla.org/docs/Web/JavaScript)
[![Deploy na Vercel](https://img.shields.io/badge/Deploy-Vercel-000?logo=vercel&logoColor=white)](https://clone-youtube-khaki.vercel.app/)

[Abrir página inicial](https://arthurrosa1.github.io/clone-youtube/) ·
[Abrir página de vídeo](https://clone-youtube-khaki.vercel.app/)

</div>

## Sobre o projeto

Este projeto reproduz algumas partes da experiência visual do YouTube em duas páginas servidas pelo Laravel:

- **Página inicial**: menu lateral, busca, filtros por categoria e uma grade de recomendações com vídeos de NBA, programação, Dexter e *Breaking Bad*.
- **Página de vídeo**: player incorporado, informações do canal, descrição e uma lista de recomendações sobre NBA.

O foco é o estudo de interfaces responsivas, organização de páginas e interações simples no navegador — não é uma implementação completa dos serviços ou da API do YouTube.

## Funcionalidades atuais

- **Cabeçalho único** nas duas páginas, com estilos de base compartilhados (`base.css`).
- **Busca e filtros na própria página**: a busca ignora acentos e maiúsculas e procura em título, canal e resumo. Chips filtram por NBA, Programação e Séries. O resultado aparece enquanto se digita, a URL acompanha (`/?q=…&categoria=…`) e tudo funciona também sem JavaScript.
- **Botões interativos** na página de vídeo: gostei/não gostei, inscrição (com confirmação ao cancelar), compartilhar (compartilhamento do sistema, área de transferência ou caixa com o link) e download simulado. O estado fica salvo no `localStorage`.
- **Menu lateral** que recolhe em telas largas e vira gaveta em telas menores e na página de vídeo.
- **Miniaturas resilientes**: espaço reservado, carregamento sob demanda, animação enquanto carregam e imagem alternativa local se a do YouTube falhar.
- **Acessibilidade** (meta: WCAG 2.2 AA): link "Pular para o conteúdo", foco visível, navegação por teclado, `lang="pt-BR"`, aviso de links que abrem em nova aba e contraste revisado.
- **Tema claro e escuro**, com a escolha salva no `localStorage` e compartilhada entre as páginas; sem escolha salva, segue a preferência do sistema.
- **Roboto hospedada no próprio projeto** (`public/fonts`), sem depender do Google Fonts.
- Layout adaptável a telas a partir de 320 px.

## Como acessar

### Páginas publicadas

> A página inicial no GitHub Pages ainda é a versão estática anterior, já que o GitHub Pages não executa PHP. A Vercel roda a versão em Laravel (veja "Deploy na Vercel" abaixo).

- [Página inicial — GitHub Pages](https://arthurrosa1.github.io/clone-youtube/)
- [Página de vídeo — Vercel](https://clone-youtube-khaki.vercel.app/)

### Executar localmente

Requisitos: PHP 8.2+ e [Composer](https://getcomposer.org/). Não é necessário banco de dados; o Node.js só é usado nos testes de navegador.

```bash
git clone https://github.com/Arthurrosa1/clone-youtube.git
cd clone-youtube
composer setup      # instala dependências, cria o .env e gera a APP_KEY
composer dev        # inicia o servidor em http://127.0.0.1:8000
```

| Rota | Página |
| --- | --- |
| `/` | Página inicial com grade de vídeos |
| `/video` | Página do player e recomendações de NBA |

Os endereços antigos `/pi.html` e `/index.html` redirecionam para as novas rotas.

### Deploy na Vercel

A Vercel não executa PHP nativamente; o projeto usa o runtime comunitário [`vercel-php`](https://github.com/vercel-community/php):

- `api/index.php` encaminha as requisições para o `public/index.php` do Laravel.
- `vercel.json` serve `public/` como arquivos estáticos, envia as demais rotas para a função PHP e aponta caches e views compiladas para `/tmp` (o único diretório gravável).

Configuração no painel da Vercel:

1. **Settings → Build and Deployment → Root Directory**: deixar vazio (raiz do repositório).
2. **Framework Preset**: `Other`.
3. **Settings → Environment Variables**: criar `APP_KEY` com o valor de `php artisan key:generate --show`.

### Testes

Testes do servidor (HTML das páginas, links e catálogo de vídeos), com PHPUnit:

```bash
composer test
```

Testes de navegador (interface, navegação, tema, botões, busca, miniaturas, acessibilidade com [axe](https://github.com/dequelabs/axe-core-npm/tree/develop/packages/playwright) e screenshots), com [Playwright](https://playwright.dev/). O Node.js 20+ só é necessário para estes testes; o projeto em si continua rodando apenas com PHP.

```bash
npm install
npx playwright install --with-deps chromium   # uma vez; o WebKit é opcional
npm run test:e2e                              # sobe o servidor sozinho na porta 8123
npm run test:e2e:update                       # regenera os screenshots de referência
E2E_WEBKIT=1 npm run test:e2e                 # inclui o WebKit (sempre ativo no CI)
```

Os testes não acessam a internet: miniaturas, fontes e o player do YouTube são respondidos localmente. Os screenshots de referência ficam em `tests/e2e/__screenshots__` e dependem do sistema operacional e das fontes instaladas; se mudar de máquina, regenere-os.

O GitHub Actions (`.github/workflows/tests.yml`) roda as duas suítes a cada push e pull request: PHPUnit em PHP 8.2 e 8.4, e Playwright no Chromium e no WebKit.

O `composer.json` fixa a plataforma em PHP 8.2 (`config.platform.php`). Assim o `composer update` só escolhe versões de pacotes que funcionam no PHP mínimo suportado, mesmo rodando num PHP mais novo.

## Tecnologias

| Tecnologia | Uso |
| --- | --- |
| Laravel 12 (PHP) | Rotas, controllers e renderização das páginas |
| Blade | Layout, componentes e templates das páginas |
| CSS3 | Layout, responsividade, tipografia e temas |
| JavaScript | Tema, busca, botões interativos, menu e miniaturas |
| Roboto (fonte variável, licença OFL) | Tipografia da interface, servida de `public/fonts` |
| YouTube | Player incorporado, links e miniaturas externas |
| PHPUnit | Testes das páginas, rotas, links, busca e acessibilidade |
| Playwright | Testes de navegador: tema, navegação, botões, busca, miniaturas e screenshots |
| axe-core | Verificação automática de acessibilidade (WCAG 2.2 AA) nos testes de navegador |
| GitHub Actions | Execução dos testes a cada push e pull request |

## Estrutura do projeto

```text
clone-youtube/
├── app/
│   ├── Console/Commands/         # catalog:check-thumbnails
│   ├── Data/                     # Video, Channel, FeaturedVideo e Category
│   ├── Http/Controllers/         # HomeController e VideoController
│   └── Repositories/
│       └── VideoRepository.php   # Catálogo dos vídeos e busca
├── docs/
│   ├── specs/                    # Specs das melhorias
│   ├── desempenho/               # Relatório das dependências externas
│   └── acessibilidade/           # Roteiro e registro dos testes com leitores de tela
├── public/
│   ├── css/                      # base, home, video, theme, media, interactions e a11y
│   ├── js/                       # theme, search, interactions e media
│   ├── fonts/                    # Roboto (woff2) e licença OFL
│   └── images/                   # Ícones, logos e imagem alternativa das miniaturas
├── resources/views/
│   ├── components/               # Layout, cabeçalho, menu, cartões, miniatura, chips, aviso…
│   ├── home.blade.php            # Página inicial
│   └── video.blade.php           # Página do vídeo
├── routes/web.php                # Definição das rotas
├── tests/
│   ├── Unit/                     # Busca no repositório e formatação de números
│   ├── Feature/                  # Páginas, links, busca, interações, miniaturas, acessibilidade
│   └── e2e/                      # Testes de navegador (Playwright)
├── playwright.config.ts          # Configuração do Playwright
├── lighthouserc.json             # Orçamento de desempenho (Lighthouse CI)
└── .github/workflows/            # tests.yml (testes) e catalog.yml (miniaturas, semanal)
```

## Melhorias possíveis

Feitas (as specs estão em [`docs/specs`](docs/specs/README.md)):

- [x] Unificar o cabeçalho e os estilos das duas páginas.
- [x] Testes automatizados para a interface, os links e a persistência do tema.
- [x] Testes de navegador para os botões, a busca, as miniaturas e a acessibilidade (axe).
- [x] Botões de curtir, compartilhar, download, inscrição e menu interativos.
- [x] Busca e filtros de vídeos dentro da própria página.
- [x] Estados de carregamento e imagens alternativas para as miniaturas.
- [x] Avaliação de desempenho e disponibilidade das dependências externas.
- [x] Acessibilidade: navegação por teclado, foco visível, semântica e contraste.
- [x] CSS compartilhado reunido em `base.css` (miniaturas, acessibilidade e botões interativos).

Pendentes:

- [ ] Executar o roteiro com leitores de tela (NVDA, VoiceOver) e registrar os resultados em [`docs/acessibilidade`](docs/acessibilidade/testes-leitores-de-tela.md).
- [ ] Carregar o player do YouTube só ao clicar (a maior economia apontada no relatório de desempenho).
- [ ] Mover o catálogo de vídeos para um banco de dados.

## Observações

- As miniaturas, os links e o player incorporado dependem de serviços externos e de uma conexão com a internet; a fonte é servida pelo próprio projeto. A avaliação de desempenho e disponibilidade dessas dependências está em [`docs/desempenho/relatorio-dependencias.md`](docs/desempenho/relatorio-dependencias.md).
- `php artisan catalog:check-thumbnails` verifica se as miniaturas do catálogo ainda existem (vídeos removidos ou privados retornam 404); um workflow semanal roda o mesmo comando.
- A reprodução incorporada pode estar sujeita às permissões e restrições definidas pelo YouTube ou pelo vídeo.
- Este é um projeto de estudo independente e não é afiliado ao YouTube.
