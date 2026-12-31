# Horário das aulas

Quantas aulas o curso tem por dia, em quais dias e a que horas, para cada período da oferta. É a base da grade de horários.

## O que foi implementado

A ficha do curso ganhou a parte Horário das aulas, e dela se chega ao formulário. Quem altera o curso altera o horário.

| Campo | Regra |
|---|---|
| Aulas por dia | De 1 a 12 |
| Duração da aula | Um dos três formatos abaixo |
| Hora da primeira aula | A última aula precisa terminar antes da meia-noite |
| Intervalo | De 0 a 120 minutos; zero é sem intervalo |
| Intervalo depois de qual aula | Obrigatório quando há intervalo, e antes da última aula |
| Dias da semana com aula | Um ou mais, de segunda a sábado |

| Formato da aula | Na grade |
|---|---|
| 60 minutos | 60 minutos |
| 60 minutos: 50 em sala e 10 em atividade em local de livre escolha | 50 minutos |
| 50 minutos | 50 minutos |

A ficha mostra a hora de cada aula, calculada a partir desses dados, e o total de aulas por semana. É por ela que se confere o que foi digitado.

Exemplo: 4 aulas de 50 minutos a partir das 19:00, com intervalo de 15 minutos depois da 2ª.

| Aula | Horário |
|---|---|
| 1ª | 19:00 às 19:50 |
| 2ª | 19:50 às 20:40 |
| Intervalo | 20:40 às 20:55 |
| 3ª | 20:55 às 21:45 |
| 4ª | 21:45 às 22:35 |

## Turnos do curso integral

O curso integral começa à tarde e, a partir de certo semestre, passa para um turno mais tarde. Por isso o período Integral tem dois campos a mais, os dois opcionais:

| Turno | Primeira aula | Campo |
|---|---|---|
| 1 | 14:20 | É o do 1º semestre, na Hora da primeira aula |
| 2 | 16:15 | Semestre em que passa para o turno 2 |
| 3 | 19:00 | Semestre em que passa para o turno 3 |

Exemplo: com 5 no turno 3 e o turno 2 vazio, a ficha mostra duas grades, a do turno 1, do 1º ao 4º semestre, e a do turno 3, a partir do 5º.

O semestre vai de 2 a 12, e cada turno precisa começar depois do anterior. A quantidade de aulas, a duração, o intervalo e os dias são os mesmos em todos os turnos do curso.

## Cursos EAD

No curso presencial, o horário é o das aulas. No curso com natureza de participação EAD, a aula é agendada pelo docente, e o horário diz em quais dias e horas ele pode agendar. Os campos são os mesmos. A ficha avisa que a aula é agendada e mostra as quantidades por dia e por semana como o máximo.

O agendamento em si ainda não existe no sistema. Ele depende da atribuição, que diz qual docente dá cada componente.

No dashboard de cursos, Sem horário leva aos cursos em que falta o horário de algum período.

## Decisões

| Decisão | Motivo |
|---|---|
| Um horário para cada período, e não um por curso | O mesmo curso pode ter 6 aulas de manhã e 4 à noite, com horas e intervalos diferentes |
| Campo a mais: depois de qual aula é o intervalo | Sem ele não dá para calcular a hora das aulas. De manhã, o intervalo pode ser depois da 4ª; à noite, depois da 2ª |
| O formato 50 + 10 é uma opção própria, e não 50 minutos | As duas grades são iguais, mas a hora-aula é diferente, e o cadastro precisa dizer qual é a de cada curso |
| Um campo para cada turno de destino, e não um só com o semestre da mudança | Cabe o curso que vai direto do turno 1 para o 3 e o que passa pelos três |
| A hora do turno 1 continua editável | Há curso integral que começa em outra hora, como 13:10 |
| A hora dos turnos 2 e 3 fica no código, em `TURNOS_SEGUINTES` | É a mesma para todos os cursos. Repetida em cada um, poderia ficar diferente por engano |
| A hora de cada aula não é gravada | É consequência dos outros campos. Gravada, poderia discordar deles |
| Página separada da ficha do curso | O formulário do curso já tem onze campos, e o horário depende do período escolhido nele |

## Como funciona

- **Tabela própria:** `curso_horarios` tem uma linha por curso e período, e os dois juntos são a chave primária. No modelo conceitual, o horário é uma entidade fraca: só existe ligado a um curso.
- **Período desmarcado:** o horário dele deixa de aparecer, mas fica no banco e volta se o período for marcado de novo.
- **Histórico:** as mudanças entram no histórico do curso, com o período ao lado do campo.
- **Duas pessoas no mesmo horário:** a segunda gravação é recusada com aviso, como na ficha do curso. O mesmo acontece se os períodos do curso mudaram nesse meio tempo.

## Limites atuais

- O horário é igual em todos os dias marcados. Um curso com número diferente de aulas em algum dia, como no sábado, ainda não cabe no cadastro.
- O intervalo é depois da mesma aula em todos os turnos do curso integral.

## Arquivos

- `banco/15_horarios_cursos.sql`: a tabela.
- `banco/16_formato_da_aula.sql`: a duração passa a guardar o formato. Os horários já cadastrados com 50 ou 60 minutos continuam valendo.
- `banco/17_turnos_do_integral.sql`: os semestres em que o curso integral passa para os turnos 2 e 3.
- `app/horarios.php`: campos, validação, gravação e o cálculo das horas.
- `public/curso-horario.php`: o formulário. A grade aparece em `public/curso.php`.
