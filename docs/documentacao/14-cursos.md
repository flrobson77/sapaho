# Cadastro de cursos

Os cursos do campus, com os campos do SUAP, base para os componentes curriculares e a atribuição.

## O que foi implementado

O item Cursos, no menu, abre a lista. Dela se chega à ficha, à inclusão e à alteração, como nos docentes.

| Campo | Regra |
|---|---|
| Código | O mesmo do SUAP, até 20 caracteres, sem repetir |
| Descrição | Nome do curso, até 150 caracteres |
| Modalidade de ensino | Técnico Integrado, Técnico Concomitante/Subsequente, Tecnologia, Licenciatura, Graduação, Bacharelado ou Especialização |
| Natureza de participação | Presencial ou EAD |
| Vagas ofertadas | Número inteiro de 1 a 999, em cada processo seletivo |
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
| Modalidade e natureza são texto no banco, com a lista em `app/cursos.php` | Nos docentes elas são ENUM. Aqui a lista pode mudar para acompanhar o SUAP, e assim basta atualizar o código, sem script de banco |
| Leitura e validação de formulário saíram de `app/docentes.php` para `app/campos.php` | O curso usa as mesmas regras, sem copiar código |
| O código que já foi de um curso excluído continua reservado | Evita dois cursos com o mesmo código se o antigo for restaurado |

## Arquivos

- `banco/08_cursos.sql`: a tabela `cursos` e o histórico estendido.
- `banco/09_vagas_cursos.sql`: a coluna das vagas. Fica vazia nos cursos cadastrados antes dela, até a próxima alteração, que a exige.
- `app/cursos.php`: campos, consultas, gravação e exclusão.
- `public/cursos.php`, `curso.php`, `curso-editar.php` e `curso-exclusao.php`: as telas.
