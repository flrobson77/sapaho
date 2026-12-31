-- SAPAHO: quantidade de vagas ofertadas por curso.
-- Execute uma única vez, com a base já selecionada, depois do 08 e antes de atualizar o código.

SET NAMES utf8mb4;

-- NULL = ainda não informada, para os cursos cadastrados antes deste campo. O formulário a exige.
ALTER TABLE cursos
  ADD COLUMN vagas SMALLINT UNSIGNED NULL COMMENT 'Vagas ofertadas em cada processo seletivo' AFTER natureza_participacao;
