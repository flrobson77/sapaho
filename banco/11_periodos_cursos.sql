-- SAPAHO: o período da oferta passa a ser só Matutino, Vespertino e Noturno.
-- Execute uma única vez, com a base já selecionada, depois do 10 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Primeiro os dados, porque o banco recusa a mudança enquanto houver curso com opção retirada.
-- Diurno vira Matutino. EAD sai, porque já está na natureza de participação; se era a única opção,
-- o período fica vazio, e o formulário o exige na próxima alteração.
UPDATE cursos
   SET periodo_oferta = NULLIF(CONCAT_WS(',',
         IF(FIND_IN_SET('Matutino', periodo_oferta) OR FIND_IN_SET('Diurno', periodo_oferta), 'Matutino', NULL),
         IF(FIND_IN_SET('Vespertino', periodo_oferta), 'Vespertino', NULL),
         IF(FIND_IN_SET('Noturno', periodo_oferta), 'Noturno', NULL)), ''),
       atualizado_em = atualizado_em
 WHERE FIND_IN_SET('Diurno', periodo_oferta) OR FIND_IN_SET('EAD', periodo_oferta);

ALTER TABLE cursos
  MODIFY COLUMN periodo_oferta SET('Matutino','Vespertino','Noturno') NULL
         COMMENT 'Um ou mais períodos em que o curso é oferecido; no EAD, o dos encontros';
