# Diagrama do banco de dados (MER)

As entidades do SAPAHO e como se relacionam, no modelo conceitual e no modelo lógico.

## Modelo conceitual

É o Modelo Entidade-Relacionamento na notação de Chen: mostra o assunto, sem falar em tabela. Só os atributos principais aparecem.

![Modelo conceitual na notação de Chen](../diagramas/mer-conceitual.svg)

| Símbolo | Significado |
|---|---|
| Retângulo | Entidade |
| Retângulo duplo | Entidade fraca: só existe ligada a outra |
| Losango | Relacionamento; o duplo é o que identifica a entidade fraca |
| Elipse | Atributo; o sublinhado é a chave |
| (mínimo, máximo) | De quantos relacionamentos daquele tipo a entidade ao lado participa |

Exemplo de leitura: um docente pode ter nenhuma ou uma conta, (0,1), e todo usuário é exatamente um docente, (1,1).

## Modelo lógico

São as nove tabelas como existem no banco, com colunas, tipos e chaves, na notação pé de galinha.

![Modelo lógico com as tabelas do banco](../diagramas/mer-logico.svg)

O círculo cheio marca coluna obrigatória. PK é chave primária, FK é chave estrangeira e UQ é valor único. Nas linhas, o traço quer dizer um, o círculo vazio quer dizer zero e o pé de galinha quer dizer muitos.

As chaves `id` e as que apontam para elas são INT UNSIGNED. A visão `vw_docentes` não aparece porque não guarda dados: ela calcula dias, situação e prazos a partir de `docentes`.

## Do conceitual ao lógico

- **Usuário** usa o `docente_id` como chave primária. É assim que o banco garante a relação de um para um.
- **Acumula**, de muitos para muitos, virou a tabela `usuario_perfis`. Perfil não tem tabela própria: a lista é fixa e está no ENUM.
- **Substitui** virou `titular_id`, que aponta para a própria tabela. É um autorrelacionamento.
- **Coordena** virou `coordenador_id`, em `cursos`. Um docente pode coordenar vários cursos, e um curso pode estar sem coordenador.
- **Segue** virou a tabela `curso_horarios`, com a chave formada pelo curso e pelo período. Cada curso tem um horário por período da oferta.
- **Sofre e faz** são duas chaves estrangeiras para `docentes`: de quem é a ficha e quem gravou. **Registra** é a mesma ideia para o curso, em `curso_id`, e **guarda**, para o ambiente, em `ambiente_id`. Cada alteração é de um só deles.
- **Tentativa de login** não se liga a ninguém de propósito, porque o e-mail digitado pode não existir.

## Regra que o banco não garante

Pelo banco, vários docentes poderiam ter o mesmo titular. A regra de um substituto por vez fica no PHP, que trava a linha do titular antes de conferir. Um índice único em `titular_id` não serviria, porque o substituto excluído continua ligado ao titular, para o histórico.
