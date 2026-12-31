-- SAPAHO: horário das aulas de cada curso, um para cada período da oferta.
-- Execute uma única vez, com a base já selecionada, depois do 14 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Uma linha por curso e período: o mesmo curso pode ter 6 aulas de manhã e 4 à noite.
-- A hora de cada aula não é gravada, porque se calcula a partir destas colunas.
CREATE TABLE curso_horarios (
  curso_id       INT UNSIGNED     NOT NULL,
  periodo        VARCHAR(20)      NOT NULL COMMENT 'Uma das opções de cursos.periodo_oferta',
  aulas_dia      TINYINT UNSIGNED NOT NULL COMMENT 'Quantas aulas por dia',
  duracao_aula   TINYINT UNSIGNED NOT NULL COMMENT 'Em minutos',
  dias_semana    SET('Segunda','Terça','Quarta','Quinta','Sexta','Sábado') NOT NULL,
  hora_inicio    TIME             NOT NULL COMMENT 'Início da primeira aula',
  intervalo      TINYINT UNSIGNED NOT NULL COMMENT 'Em minutos; 0 = sem intervalo',
  intervalo_apos TINYINT UNSIGNED NULL     COMMENT 'Depois de qual aula; NULL = sem intervalo',

  PRIMARY KEY (curso_id, periodo),
  CONSTRAINT fk_curso_horarios_curso FOREIGN KEY (curso_id) REFERENCES cursos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
