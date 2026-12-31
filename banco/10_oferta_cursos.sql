-- SAPAHO: apelido, período da oferta e tipo de oferta por curso.
-- Execute uma única vez, com a base já selecionada, depois do 09 e antes de atualizar o código.

SET NAMES utf8mb4;

-- NULL = ainda não informado, para os cursos cadastrados antes destes campos. O formulário os exige.
-- A chave única não impede vários cursos sem apelido, só dois com o mesmo.
ALTER TABLE cursos
  ADD COLUMN apelido VARCHAR(30) NULL COMMENT 'Nome curto pelo qual o curso é conhecido no campus' AFTER descricao,
  ADD COLUMN periodo_oferta SET('Matutino','Vespertino','Diurno','Noturno','EAD') NULL COMMENT 'Um ou mais períodos em que o curso é oferecido' AFTER natureza_participacao,
  ADD COLUMN tipo_oferta VARCHAR(20) NULL COMMENT 'Semestral ou Anual; a lista fica em app/cursos.php' AFTER periodo_oferta,
  ADD UNIQUE KEY uq_cursos_apelido (apelido);
