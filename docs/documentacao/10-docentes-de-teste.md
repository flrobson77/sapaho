# Docentes de teste

Contas para experimentar o sistema, vistas só por Administrador e Desenvolvedor e fora de todas as contagens.

## O que foi implementado

Todo usuário do SAPAHO é um docente. Por isso, uma conta criada só para testar o login aparecia na lista e mudava os números do dashboard. Agora a ficha tem o campo Docente de teste.

- Na lista de docentes, a seção Docentes de teste mostra essas contas e traz o link para incluir outra.
- Para marcar quem já está cadastrado, abra a ficha, clique em Alterar dados e escolha Sim em Docente de teste. Com Não, a pessoa volta à lista e às contagens.
- A conta de teste entra no sistema como qualquer outra, com os perfis que receber.

## Quem vê

| Lugar | Administrador e Desenvolvedor | Coordenador e Diretor |
|---|---|---|
| Lista de docentes | Em seção separada, fora do total | Não aparece |
| Dashboard e suas listas | Não conta | Não conta |
| Ficha | Abre | Página não encontrada, salvo a própria |
| Últimas alterações e excluídos | Aparece | Não aparece |

A própria ficha a pessoa sempre vê, mesmo sendo de teste.

## Regras

- Docente de teste só substitui docente de teste, e docente real só substitui docente real. Se os dois se misturassem, um substituto de teste faria um titular real parecer coberto no dashboard.
- Pela mesma razão, quem tem substituto só muda a marcação depois de encerrado o vínculo.
- A mudança do campo fica no histórico, como a de qualquer outro.

## Como funciona

A tabela docentes ganhou a coluna `teste`, com 0 para todos os cadastros existentes. A visão `vw_docentes` precisou ser recriada: o MySQL troca `d.*` pela lista de colunas no momento em que a visão é criada, e ela não enxerga colunas novas.

Esconder o campo no formulário não basta, porque o navegador pode enviar o que quiser. Quando quem grava não é Administrador nem Desenvolvedor, o servidor ignora o valor recebido e mantém o que está no banco.

## Cuidado para quem programa

Toda consulta nova que conte ou liste docentes deve filtrar `teste = 0`, além de `excluido_em IS NULL`.

## Arquivos

- `banco/07_docentes_de_teste.sql`: a coluna e a visão. Deve ser executado antes de atualizar o código.
- `app/sessao.php`: `PERFIS_TESTE`, os perfis que veem e marcam.
- `app/docentes.php`: o campo, as listas e o acesso à ficha.
- `app/substitutos.php`, `app/dashboard.php` e `app/historico.php`: os filtros.
