-- SAPAHO: situação da oferta do curso.
-- Execute uma única vez, com a base já selecionada, depois do 12 e antes de atualizar o código.

SET NAMES utf8mb4;

-- NULL = ainda não informada, para os cursos cadastrados antes deste campo. O formulário a exige.
ALTER TABLE cursos
  ADD COLUMN situacao_oferta VARCHAR(20) NULL COMMENT 'Ativo, Em extinção ou Pausado; a lista fica em app/cursos.php' AFTER tipo_oferta;
