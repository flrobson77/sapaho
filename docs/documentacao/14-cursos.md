# Cadastro de cursos

Os cursos do campus, com os campos do SUAP, base para os componentes curriculares e a atribuição.

## O que foi implementado

O item Cursos, no menu, abre a lista. Dela se chega à ficha, à inclusão e à alteração, como nos docentes.

| Campo | Regra |
|---|---|
| Código | O mesmo do SUAP, até 20 caracteres, sem repetir |
| Descrição | Nome do curso, até 150 caracteres |
| Apelido | Nome curto pelo qual o curso é conhecido no campus, até 30 caracteres, sem repetir |
| Tipo de curso | Educação Básica, Licenciatura ou Outros. Vai agrupar os cursos nas estatísticas |
| Modalidade de ensino | Técnico Integrado, Técnico Concomitante/Subsequente, Tecnologia, Licenciatura, Graduação, Bacharelado ou Especialização |
| Natureza de participação | Presencial ou EAD |
| Período da oferta | Um ou mais: Matutino, Vespertino, Noturno e Integral. Nos cursos EAD, é o período dos encontros |
| Tipo de oferta | Semestral ou Anual |
| Situação da oferta | Ativo, Em extinção ou Pausado. A lista destaca as duas últimas |
| Vagas ofertadas | Número inteiro de 0 a 999, em cada processo seletivo. Zero é para o curso que não abre vagas novas |
| Coordenador | Um docente efetivo da lista; pode ficar vazio, e o curso aparece como "Sem coordenador" |

Diretor, Administrador, Desenvolvedor e Coordenador consultam, incluem e alteram. Só os três primeiros excluem e restauram. O docente comum não vê o menu nem abre as páginas.

## Coordenador do curso e perfil Coordenador

São coisas diferentes. O campo diz quem coordena aquele curso. O perfil diz o que a pessoa pode fazer no sistema. Indicar alguém como coordenador do curso não dá o perfil, porque só Diretor, Administrador e Desenvolvedor alteram perfis. Se desse, um Coordenador poderia dar acesso a outra pessoa por esse caminho.

O curso aparece na ficha de quem o coordena. Se essa pessoa for excluída, a página de exclusão avisa, e a lista de cursos passa a mostrar "(excluído)" ao lado do nome.

## Como funciona

- **Exclusão lógica:** o curso sai da lista e fica em "Cursos excluídos", com o histórico.
- **Histórico:** cada gravação entra no mesmo histórico dos docentes e aparece na página inicial da gestão.
- **Duas pessoas no mesmo curso:** vale o controle de versão da ficha do docente. A segunda gravação é recusada com aviso.

## Decisões

| Decisão | Motivo |
|---|---|
| O tipo de curso é informado, e não calculado pela modalidade | São classificações diferentes, e o campus decide em qual grupo cada curso conta |
| Situação da oferta não é exclusão | O curso em extinção ou pausado ainda tem turmas e componentes para atribuir, e por isso continua na lista |
| Tipo de curso, modalidade, natureza, tipo e situação da oferta são texto no banco, com a lista em `app/cursos.php` | Nos docentes elas são ENUM. Aqui a lista pode mudar para acompanhar o SUAP, e assim basta atualizar o código, sem script de banco |
| Leitura e validação de formulário saíram de `app/docentes.php` para `app/campos.php` | O curso usa as mesmas regras, sem copiar código |
| Código e apelido de um curso excluído continuam reservados | Evita dois cursos iguais se o antigo for restaurado |
| O apelido não repete | É ele que vai identificar o curso na atribuição, como a sigla faz na planilha |
| O período aceita mais de uma opção | O mesmo curso pode ter turmas em períodos diferentes, por exemplo quando muda de turno e as turmas antigas terminam no anterior |
| EAD é natureza de participação, e não período | Há cursos EAD com encontros à tarde e outros à noite. São duas informações, cada uma no seu campo |
| O período é do tipo SET do MySQL, e não uma tabela à parte | São poucas opções, que quase não mudam, e o banco recusa qualquer outra. Uma opção nova exige script de banco e a mesma mudança em `PERIODOS_OFERTA`. Se cada período precisar de dados próprios, como vagas, passa a ser uma tabela |

## Arquivos

- `banco/08_cursos.sql`: a tabela `cursos` e o histórico estendido.
- `banco/09_vagas_cursos.sql`: a coluna das vagas. Fica vazia nos cursos cadastrados antes dela, até a próxima alteração, que a exige.
- `banco/10_oferta_cursos.sql`: as colunas do apelido, do período e do tipo de oferta, também vazias nos cursos já cadastrados.
- `banco/11_periodos_cursos.sql`: retira Diurno e EAD dos períodos. Nos cursos já cadastrados, Diurno vira Matutino, e o período que era só EAD fica vazio.
- `banco/12_tipo_de_curso.sql`: a coluna do tipo de curso, vazia nos cursos já cadastrados.
- `banco/13_situacao_da_oferta.sql`: a coluna da situação, vazia nos cursos já cadastrados.
- `banco/14_periodo_integral.sql`: acrescenta Integral aos períodos.
- `app/cursos.php`: campos, consultas e gravação.
- `app/cadastros.php`: a gravação, a exclusão e a restauração, comuns aos cadastros.
- `public/cursos.php`, `curso.php`, `curso-editar.php` e `curso-exclusao.php`: as telas.
