-- SAPAHO: tipo de curso, para as estatísticas.
-- Execute uma única vez, com a base já selecionada, depois do 11 e antes de atualizar o código.

SET NAMES utf8mb4;

-- NULL = ainda não informado, para os cursos cadastrados antes deste campo. O formulário o exige.
ALTER TABLE cursos
  ADD COLUMN tipo_curso VARCHAR(40) NULL COMMENT 'Agrupa os cursos nas estatísticas; a lista fica em app/cursos.php' AFTER apelido;
