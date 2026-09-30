<div align="center">

# YouTube Clone

Uma recriação front-end de páginas do YouTube, feita para praticar HTML, CSS e JavaScript.

[![HTML5](https://img.shields.io/badge/HTML5-estrutura-E34F26?logo=html5&logoColor=white)](https://developer.mozilla.org/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-estilos-1572B6?logo=css3&logoColor=white)](https://developer.mozilla.org/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-tema interativo-F7DF1E?logo=javascript&logoColor=111)](https://developer.mozilla.org/docs/Web/JavaScript)
[![Deploy na Vercel](https://img.shields.io/badge/Deploy-Vercel-000?logo=vercel&logoColor=white)](https://clone-youtube-khaki.vercel.app/pi.html)

[Abrir página inicial](https://arthurrosa1.github.io/clone-youtube/) ·
[Abrir página de vídeo](https://clone-youtube-khaki.vercel.app/pi.html)

</div>

## Sobre o projeto

Este projeto reproduz algumas partes da experiência visual do YouTube em duas páginas estáticas:

- **Página inicial**: menu lateral e uma grade de recomendações com vídeos de NBA, programação, Dexter e *Breaking Bad*.
- **Página de vídeo**: player incorporado, informações do canal, descrição e uma lista de recomendações sobre NBA.

O foco é o estudo de interfaces responsivas, organização de páginas e interações simples no navegador — não é uma implementação completa dos serviços ou da API do YouTube.

## Funcionalidades atuais

- Layout adaptável a telas menores.
- Tipografia Roboto, carregada do Google Fonts.
- Alternância entre tema claro e escuro nas duas páginas.
- Preferência de tema salva no `localStorage` e compartilhada entre as páginas.
- Tema inicial baseado na preferência do sistema, quando não há uma escolha salva.
- Busca que encaminha a consulta ao YouTube.
- Links para os vídeos recomendados e player incorporado na página de vídeo.
- Miniaturas de vídeo carregadas do YouTube.

## Como acessar

### Páginas publicadas

- [Página inicial — GitHub Pages](https://arthurrosa1.github.io/clone-youtube/)
- [Página de vídeo — Vercel](https://clone-youtube-khaki.vercel.app/pi.html)

### Executar localmente

O projeto não precisa de instalação de dependências nem de etapa de build.

1. Clone o repositório:

   ```bash
   git clone https://github.com/Arthurrosa1/clone-youtube.git
   ```

2. Abra a pasta `src` no VS Code.
3. Inicie um servidor local, por exemplo, com a extensão **Live Server**.
4. Abra `src/pi.html` para a página inicial ou `src/index.html` para a página do vídeo.

Também é possível abrir esses arquivos diretamente no navegador. Usar um servidor local é recomendado para manter um contexto consistente ao navegar entre as páginas.

## Tecnologias

| Tecnologia | Uso |
| --- | --- |
| HTML5 | Estrutura e conteúdo das páginas |
| CSS3 | Layout, responsividade, tipografia e temas |
| JavaScript | Inicialização, alternância e persistência do tema |
| Google Fonts (Roboto) | Tipografia da interface |
| YouTube | Player incorporado, links e miniaturas externas |
| GitHub Pages e Vercel | Publicação das páginas |

## Estrutura do projeto

```text
clone-youtube/
├── README.md
└── src/
    ├── index.html       # Página do player e recomendações de NBA
    ├── pi.html          # Página inicial com grade de vídeos
    ├── style.css        # Estilos da página de vídeo
    ├── pi.css           # Estilos da página inicial
    ├── theme.js         # Alternância e persistência do tema
    └── images/          # Ícones, logos e imagens locais
```

## Melhorias possíveis

- Tornar interativos os botões de curtir, compartilhar, download, inscrição e menu.
- Implementar busca e filtros de vídeos dentro da própria página.
- Centralizar os dados dos vídeos em uma estrutura reutilizável para facilitar manutenção.
- Adicionar estados de carregamento e imagens alternativas se uma miniatura externa falhar.
- Melhorar acessibilidade com navegação por teclado e testes com leitores de tela.
- Avaliar o desempenho e a disponibilidade das dependências externas, como fontes e miniaturas.
- Adicionar testes automatizados para a interface, os links e a persistência do tema.
- Consolidar componentes visuais compartilhados entre as duas páginas.

## Observações

- A fonte, as miniaturas, os links e o player incorporado dependem de serviços externos e de uma conexão com a internet.
- A reprodução incorporada pode estar sujeita às permissões e restrições definidas pelo YouTube ou pelo vídeo.
- Este é um projeto de estudo independente e não é afiliado ao YouTube.
