# Dashboard de docentes

Os números que ajudam a gestão: quantidade de docentes, titulação, áreas de atuação e aulas.

## O que foi implementado

No menu, Dashboard e depois Docentes. A página reproduz o "Relatório dos Docentes" do final da aba Docentes. Diretor, Administrador, Desenvolvedor e Coordenador o veem.

| Bloco | O que mostra |
|---|---|
| Números do topo | Efetivos, substitutos, ativos e substitutos, saldo e total de aulas |
| Quantidade de docentes | Efetivos por status, e quantos estão em estágio probatório |
| Titulação | Efetivos e substitutos por titulação, e a parcela com mestrado ou doutorado |
| Área de atuação | Docentes e aulas de cada área do concurso, da que tem mais aulas para a que tem menos |

## Conferência dos números

Todo número é um link para a lista dos docentes que ele conta, e a linha de cada docente abre a ficha. Assim, qualquer total pode ser conferido em dois cliques.

| Clique em | A lista mostra |
|---|---|
| Efetivos, Substitutos, Ativos e substitutos, Total de aulas | Todos os docentes do total; nos substitutos, também o titular |
| Saldo | Os efetivos afastados, com o substituto de cada um |
| Um status | Os efetivos nesse status; em Capacitação, Direção, Institucional e Saúde, também o substituto |
| Efetivo ou Probatório | Data da posse e dias desde a posse |
| Uma titulação | Status, função, área e aulas |
| Uma área | Vínculo, status, função e aulas |

O campo Substituto em branco quer dizer que ninguém está ligado àquele titular. O alto da lista resume quantos têm e quantos não têm.

## De onde vem cada número

- **Ativos e substitutos:** efetivos com status Ativo mais os substitutos.
- **Saldo:** ativos e substitutos, menos o total de efetivos. Clique nele para ver quem está sem substituto: se um titular voltou a Ativo e o vínculo do substituto continua aberto, o saldo sobe e pode esconder uma falta.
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

`listas_do_dashboard()`, em `app/dashboard.php`, faz uma só consulta e separa os docentes em listas. Os dashboards de cursos e de ambientes usam a mesma ideia e as mesmas funções de contagem, link e barra. O número na tela é o tamanho da lista, ou a soma das aulas dela. A página de conferência, `dashboard-lista.php`, mostra a mesma lista. Como número e nomes têm a mesma origem, não podem divergir. É o princípio da fonte única da verdade.

A lista pedida no endereço precisa ser uma das que essa função criou. Qualquer outro valor responde 404 e nunca chega ao SQL.

As barras são SVG gerado no servidor, sem biblioteca de gráficos nem JavaScript. O número fica sempre escrito ao lado da barra.

Uma sigla nova aparece sozinha. Para mostrar também o nome dela, basta acrescentar uma linha em `AREAS`, no mesmo arquivo.
