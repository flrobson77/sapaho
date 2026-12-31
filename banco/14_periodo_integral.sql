-- SAPAHO: opção Integral no período da oferta.
-- Execute uma única vez, com a base já selecionada, depois do 13 e antes de atualizar o código.

SET NAMES utf8mb4;

-- A opção nova vai no fim da lista, e por isso os períodos já gravados não mudam.
ALTER TABLE cursos
  MODIFY COLUMN periodo_oferta SET('Matutino','Vespertino','Noturno','Integral') NULL
         COMMENT 'Um ou mais períodos em que o curso é oferecido; no EAD, o dos encontros';
