# Salas e laboratórios

Os ambientes do campus, com a quantidade de lugares, para depois dizer onde cada componente curricular acontece.

## O que foi implementado

O item Salas e laboratórios, no menu, abre a lista, separada em salas de aula, laboratórios e oficinas, e outros espaços. Dela se chega à ficha, à inclusão e à alteração, como nos cursos.

| Campo | Regra |
|---|---|
| Sala | Letra do prédio e número da sala, como F1, sem repetir. Oficina, quadra, auditório, biblioteca e refeitório podem entrar pelo nome |
| Tipo de ambiente | Um dos vinte e quatro tipos abaixo |
| Descrição | O que diferencia o ambiente, até 150 caracteres. Pode ficar vazia |
| Quantidade de lugares | Quantos estudantes cabem, de 1 a 999 |

| Grupo na lista | Tipos |
|---|---|
| Salas de aula | Sala de aula |
| Laboratórios e oficinas | Laboratórios de Informática, Elétrica, Instalações Elétricas, Energias Renováveis, Instalação e Configuração de Placas Solares, Eletrônica, Automação, CLP, Hidráulica e Pneumática, Robótica, Ciências da Natureza, Física, Matemática e Educação Matemática, Linguagens, Artes, Desenho Técnico, Projetos e Prototipação, e Maker; Oficina |
| Outros espaços | Quadra, Auditório, Biblioteca e Refeitório |

Na primeira versão havia só o tipo Laboratório. Quem foi cadastrado assim continua na lista, com o aviso "Escolher o tipo", e o formulário pede o tipo na próxima alteração.

Diretor, Administrador, Desenvolvedor e Coordenador consultam, incluem e alteram. Só os três primeiros excluem e restauram. O docente comum não vê o menu nem abre as páginas.

## Decisões

| Decisão | Motivo |
|---|---|
| O sistema escreve o código sempre do mesmo jeito | Na planilha, a mesma sala aparece como E7 e E07. Aqui as duas formas viram E7, e a segunda inclusão é recusada |
| O tipo é um campo, e não parte da descrição | A aula teórica usa sala de aula e a prática usa laboratório. O sistema vai precisar separar os dois, e saber qual laboratório serve para cada componente |
| A lista de tipos fica em `app/ambientes.php` | Um tipo novo, de até 80 caracteres, entra sem script de banco |
| Uma tabela só para salas e laboratórios | Os dados são os mesmos, e a regra de choque de horário também será |
| Código de ambiente excluído continua reservado | Evita duas salas iguais se a antiga for restaurada |

## Como vai ser usado

Um componente curricular pode usar mais de um ambiente no semestre ou no ano, às vezes dois ou três. Por isso a ligação entre eles será uma tabela própria, feita junto com o cadastro dos componentes, e não uma coluna aqui.

## Como funciona

- **Código comum aos cadastros:** cursos e ambientes abrem, gravam, excluem e restauram do mesmo jeito. Essa parte saiu de `app/cursos.php` para `app/cadastros.php`, e o próximo cadastro também vai usá-la.
- **Exclusão lógica:** o ambiente sai da lista e fica em "Ambientes excluídos", com o histórico.
- **Histórico:** a tabela `alteracoes` ganhou a coluna `ambiente_id`, e o banco continua exigindo que cada alteração seja de um só: docente, curso ou ambiente.
- **Ordem da lista:** é a natural, com F5 antes de F13. A ordem alfabética do banco faria o contrário.

## Arquivos

- `banco/18_ambientes.sql`: a tabela `ambientes` e o histórico estendido.
- `banco/19_nome_do_ambiente.sql`: aumenta o campo da sala para caber o nome.
- `banco/20_tipo_do_ambiente.sql`: aumenta o campo do tipo.
- `app/ambientes.php`: tipos, campos, validação do código e consulta.
- `app/cadastros.php`: o que cursos e ambientes têm em comum.
- `public/ambientes.php`, `ambiente.php`, `ambiente-editar.php` e `ambiente-exclusao.php`: as telas.
