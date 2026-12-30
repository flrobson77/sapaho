# Documentação e diário

Estas páginas: como são feitas e como acrescentar conteúdo.

## O que foi implementado

O menu ganhou os itens Documentação e Diário, visíveis só para Administrador e Desenvolvedor. A Documentação tem uma página por implementação. O Diário conta o que foi feito em cada dia, com o dia de hoje em primeiro lugar.

## Como funciona

O conteúdo são arquivos de texto em Markdown, guardados com o código:

- `docs/documentacao/`, um arquivo por assunto, na ordem do número no nome;
- `docs/diario/`, um arquivo por dia, com a data no nome, como `2026-12-30.md`.

Para acrescentar uma página, basta criar o arquivo. A primeira linha, com `#`, é o título, e o primeiro parágrafo é o resumo que aparece na lista.

A função `markdown()`, em `app/documentacao.php`, converte o texto em HTML. Ela entende títulos, parágrafos, listas, tabelas, blocos de código, negrito, código e links.

## Decisões

| Decisão | Motivo |
|---|---|
| Texto em arquivo, e não no banco | A documentação muda no mesmo commit que o código, e o Git guarda cada versão |
| O texto é escapado antes da conversão | Nenhum HTML do arquivo chega ao navegador |
| O nome pedido no endereço precisa estar na lista da pasta | Impede ler outros arquivos do servidor, falha conhecida como path traversal |

## Cuidado

O repositório é público, então estes textos também são. Eles não devem ter nomes, e-mails de docentes nem senhas.
