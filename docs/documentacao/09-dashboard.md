# Dashboard

Os números que ajudam a gestão: quantidade de docentes, titulação, áreas de atuação e aulas.

## O que foi implementado

O item Dashboard, no menu, reproduz o "Relatório dos Docentes" do final da aba Docentes. Diretor, Administrador, Desenvolvedor e Coordenador o veem.

| Bloco | O que mostra |
|---|---|
| Números do topo | Efetivos, substitutos, ativos e substitutos, saldo e total de aulas |
| Quantidade de docentes | Efetivos por status, e quantos estão em estágio probatório |
| Titulação | Efetivos e substitutos por titulação, e a parcela com mestrado ou doutorado |
| Área de atuação | Docentes e aulas de cada área do concurso, da que tem mais aulas para a que tem menos |

## Docentes de cada área

Um clique na área abre a lista dos docentes dela, com vínculo, status, função e aulas de cada um, e o total no alto. A linha abre a ficha. A lista usa a mesma regra do dashboard, então a quantidade e a soma das aulas são iguais às da tabela. É onde conferir de quem são as aulas de uma área.

A sigla vai no endereço (`dashboard-area.php?sigla=MAT`), e assim a lista pode ser guardada nos favoritos. Ela chega à consulta como parâmetro do prepared statement, nunca como parte do SQL.

## De onde vem cada número

- **Ativos e substitutos:** efetivos com status Ativo mais os substitutos.
- **Saldo:** ativos e substitutos, menos o total de efetivos. Zero quer dizer que cada afastado tem alguém no lugar.
- **Área:** é a sigla da área de contratação/atuação da ficha, que vem do concurso, como MAT ou INFAR. No banco, a coluna é `tipo_aula`.
- **Aulas:** soma do AR, que é LA menos IA, de efetivos e substitutos.

Nada é digitado nem guardado: a página calcula tudo a partir do cadastro cada vez que é aberta. Docentes excluídos não entram.

## Diferenças em relação à planilha

| Na planilha | No sistema | Motivo |
|---|---|---|
| Percentual por área dividido só pelos ativos | Dividido por efetivos mais substitutos | A contagem inclui todos, então a soma passava de 100% |
| Titulação dos substitutos para uma linha antes do fim | Conta todos os substitutos | A última pessoa ficava de fora |
| Afastamento por saúde só na observação, com status Ativo | Status Saúde, fora dos ativos | O saldo passa a contar esse afastamento |

## Ponto de atenção

O total de aulas segue a planilha e soma o AR de todos, mesmo de quem não está Ativo. Se um titular afastado mantém o AR e tem substituto, as aulas dos dois entram na soma. A página informa quantas aulas estão nesse caso, e a correção é ajustar o IA na ficha do titular.

## Como funciona

`dados_do_dashboard()`, em `app/dashboard.php`, lê os docentes em uma só consulta e soma no PHP. Com uma consulta por quadro, uma alteração feita no meio deixaria os totais diferentes entre si.

As barras são SVG gerado no servidor, sem biblioteca de gráficos nem JavaScript. O número fica sempre escrito ao lado da barra.

Uma sigla nova aparece sozinha. Para mostrar também o nome dela, basta acrescentar uma linha em `AREAS`, no mesmo arquivo.
