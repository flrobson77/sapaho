# Dashboard de cursos

As vagas do campus diante da lei de criação dos Institutos Federais, e como os cursos são ofertados.

## O que foi implementado

O Dashboard, no menu, passou a ter dois itens: Docentes e Cursos. Diretor, Administrador, Desenvolvedor e Coordenador veem os dois.

| Bloco | O que mostra |
|---|---|
| Números do topo | Cursos, cursos com oferta ativa, vagas por ano, cursos sem coordenador e cursos sem horário das aulas |
| Lei de criação | A parte das vagas de cada tipo de curso, com um traço na referência de 50%, 20% e 30% |
| Vagas por tipo de curso | A quantidade de vagas por ano em cada tipo |
| Vagas por modalidade | A quantidade de vagas por ano em cada modalidade de ensino |
| Vagas por curso | Os cursos com oferta ativa, do que tem mais vagas para o que tem menos |
| Como os cursos são ofertados | Cursos por situação e por período, e vagas por natureza de participação |

Como no dashboard de docentes, os números e nomes são links para a lista dos cursos que eles contam.

## Como as vagas são contadas

- **Vagas por ano:** a ficha guarda as vagas de um processo seletivo. Na oferta anual, elas contam uma vez. Na semestral, duas.
- **Só oferta ativa:** curso em extinção ou pausado não soma vagas, mesmo que a ficha ainda tenha um número.
- **Dados que faltam:** sem tipo de curso, tipo de oferta, situação ou vagas, o curso não entra na conta. Um aviso no alto diz quantos são e leva à lista, que mostra o que falta em cada um.

## A referência da lei

A [Lei 11.892/2008](https://www.planalto.gov.br/ccivil_03/_ato2007-2010/2008/lei/l11892.htm), no art. 8º, pede em cada exercício no mínimo 50% das vagas para a educação profissional técnica de nível médio e 20% para a formação de professores. Os 30% dos outros cursos não estão na lei: são o que sobra quando os dois mínimos são cumpridos.

"Faltam N vagas" é quantas vagas novas por ano levariam o tipo ao mínimo, se as dos outros tipos não mudassem. Vaga nova também aumenta o total. Com 160 vagas de educação básica em 360, a metade é 180, mas faltam 40, e não 20: só 200 em 400 dão 50%.

A conta é uma referência para a gestão, e não a apuração oficial, por dois motivos:

- a lei mede o Instituto inteiro, e não cada campus;
- o parágrafo 1º do mesmo artigo manda usar o conceito de aluno-equivalente, e aqui são vagas.

## Decisões

| Decisão | Motivo |
|---|---|
| Por período, o dashboard conta cursos, e não vagas | A ficha tem um total de vagas por curso. Se ele é matutino e noturno, não há como saber quantas são de cada período |
| O gráfico da lei usa escala de 0 a 100%, e os de quantidade usam a maior barra como escala | No primeiro importa a distância até a referência; nos outros, a comparação entre as barras |
| Todas as modalidades aparecem, mesmo com zero | A falta de oferta também é informação para a gestão |

## Arquivos

- `app/dashboard-cursos.php`: as listas, os mínimos da lei em `MINIMOS_LEGAIS` e quantas vezes por ano cada oferta conta, em `OFERTAS_POR_ANO`.
- `public/dashboard-cursos.php` e `public/dashboard-cursos-lista.php`: o dashboard e a conferência.
- `app/dashboard.php`: o que os dois dashboards têm em comum.
- `app/pagina.php`: o submenu.

Não há script de banco: tudo é calculado a partir do cadastro.
