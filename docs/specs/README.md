# Specs de melhorias

Uma spec para cada item da seção "Melhorias possíveis" do README (exceto a migração do catálogo para banco de dados, que ainda não tem spec).

| # | Spec | Depende de | Status |
| --- | --- | --- | --- |
| 01 | [Unificar cabeçalho e estilos](01-unificar-cabecalho-e-estilos.md) | — | Proposta |
| 02 | [Testes automatizados](02-testes-automatizados.md) | — (pode começar em paralelo à 01) | Proposta |
| 03 | [Botões interativos](03-botoes-interativos.md) | 01, 02 | Proposta |
| 04 | [Busca e filtros na página](04-busca-e-filtros.md) | 01, 02 | Proposta |
| 05 | [Carregamento e imagens alternativas](05-carregamento-e-fallback-de-imagens.md) | 06 (recomendado) | Proposta |
| 06 | [Desempenho e disponibilidade das dependências externas](06-dependencias-externas.md) | — | Proposta |
| 07 | [Acessibilidade](07-acessibilidade.md) | 01, 02 | Proposta |

## Ordem sugerida

1. **01 Unificar cabeçalho**: as specs 03 (menu), 04 (busca) e 07 (teclado) mexem no cabeçalho; unificá-lo antes evita fazer o mesmo trabalho duas vezes.
2. **02 Testes**: monta a base de testes de navegador (Playwright) que as outras specs usam nos critérios de aceitação.
3. **06 Dependências externas**: é uma avaliação; o resultado orienta as decisões da 05.
4. **03, 04, 05, 07**: podem ser feitas em qualquer ordem e em paralelo.

## Formato

Cada spec contém: contexto, objetivo, escopo e fora de escopo, requisitos, design técnico, critérios de aceitação, testes e arquivos afetados.
