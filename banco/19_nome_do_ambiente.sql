-- SAPAHO: ambientes sem número, como a quadra, entram pelo nome, que é maior que um código.
-- Execute uma única vez, com a base já selecionada, depois do 18 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Os ambientes já cadastrados ficam como estão.
ALTER TABLE ambientes
  MODIFY COLUMN codigo VARCHAR(30) NOT NULL COMMENT 'Letra do prédio e número da sala, como F1, ou o nome, como Quadra',
  MODIFY COLUMN tipo   VARCHAR(40) NOT NULL COMMENT 'A lista fica em app/ambientes.php';
