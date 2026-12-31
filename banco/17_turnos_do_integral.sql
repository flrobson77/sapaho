-- SAPAHO: semestre em que o curso integral muda de turno.
-- Execute uma única vez, com a base já selecionada, depois do 16 e antes de atualizar o código.

SET NAMES utf8mb4;

-- NULL = o curso não passa por esse turno. Os horários já gravados ficam como estão.
ALTER TABLE curso_horarios
  ADD COLUMN semestre_turno2 TINYINT UNSIGNED NULL COMMENT 'Só no Integral: semestre em que passa para o turno 2; NULL = não passa',
  ADD COLUMN semestre_turno3 TINYINT UNSIGNED NULL COMMENT 'Só no Integral: semestre em que passa para o turno 3; NULL = não passa';
