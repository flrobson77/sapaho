# Dashboard de ambientes

Quantos estudantes cabem no campus em um mesmo período, e onde estão esses lugares.

## O que foi implementado

O Dashboard, no menu, ganhou o item Ambientes, ao lado de Docentes e Cursos. Diretor, Administrador, Desenvolvedor e Coordenador o veem.

| Bloco | O que mostra |
|---|---|
| Números do topo | A ocupação máxima em um período e a quantidade de salas de aula, de laboratórios e oficinas, e de auditórios |
| Lugares por grupo | A parte de cada um desses três grupos na ocupação máxima |
| Lugares por tipo de laboratório | Os tipos cadastrados, do que tem mais lugares para o que tem menos |
| Lugares por prédio | A soma por letra do prédio, tirada do código da sala |

Como nos outros dashboards, os números e nomes são links para a lista dos ambientes que eles contam. A lista mostra os lugares de cada um e o total.

## Como a ocupação máxima é calculada

É a soma dos lugares de todas as salas de aula, laboratórios, oficinas e auditórios, como se todos estivessem cheios ao mesmo tempo. Com duas salas de 40, um laboratório de 20 e um auditório de 100, são 200 estudantes em um período.

- **Vale para um período.** De manhã, à tarde e à noite os lugares são os mesmos, e por isso o número não é multiplicado por três.
- **É um limite teórico.** Uma turma que está no laboratório deixa a sala dela vazia. A ocupação real vai depender da grade de horários.
- **São lugares cadastrados.** A lotação permitida pelos bombeiros é outra medida e não está aqui.

## Decisões

| Decisão | Motivo |
|---|---|
| Quadra, biblioteca e refeitório ficam fora da soma | A conta pedida é de salas de aula, laboratórios e auditórios. Um aviso no alto diz quantos ficaram fora e leva à lista |
| Só aparecem os tipos de laboratório cadastrados | São dezenove tipos possíveis, contando a oficina, e as linhas com zero esconderiam as que importam |
| Ambiente cadastrado pelo nome entra em "Sem prédio no código" | O prédio vem da letra do código, e o nome não a tem. Assim a soma por prédio fecha com o total |

## Arquivos

- `app/dashboard-ambientes.php`: as listas, a soma dos lugares e os grupos que contam, em `GRUPOS_DA_OCUPACAO`.
- `public/dashboard-ambientes.php` e `public/dashboard-ambientes-lista.php`: o dashboard e a conferência.
- `app/pagina.php`: o submenu.

Não há script de banco: tudo é calculado a partir do cadastro de salas e laboratórios.
