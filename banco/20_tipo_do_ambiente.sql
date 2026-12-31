-- SAPAHO: aumenta o tipo de ambiente, para caber "Laboratório de Matemática e Educação Matemática".
-- Execute uma única vez, com a base já selecionada, depois do 19 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Os ambientes já cadastrados ficam como estão.
ALTER TABLE ambientes
  MODIFY COLUMN tipo VARCHAR(80) NOT NULL COMMENT 'A lista fica em app/ambientes.php';
