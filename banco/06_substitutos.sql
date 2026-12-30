-- SAPAHO: docente substituto ligado ao titular, com o controle do prazo do contrato.
-- Execute uma única vez, com a base já selecionada, depois do 05 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Um docente aponta para outro docente: chave estrangeira para a própria tabela.
ALTER TABLE docentes
  ADD COLUMN titular_id INT UNSIGNED NULL COMMENT 'Só para substituto: quem ele substitui',
  ADD CONSTRAINT fk_docentes_titular FOREIGN KEY (titular_id) REFERENCES docentes (id);

-- Na planilha, a observação do substituto é o nome de guerra do titular. Aproveita isso para ligar os dois.
UPDATE docentes s
  JOIN docentes t ON t.nome_guerra = s.observacao AND t.vinculo = 'Efetivo'
   SET s.titular_id = t.id
 WHERE s.vinculo = 'Substituto';

-- A visão ganha as datas do contrato e a situação FINAL.
-- Substituto: períodos de 180 dias, como na planilha, até o limite de 2 anos do início do contrato.
CREATE OR REPLACE SQL SECURITY INVOKER VIEW vw_docentes AS
SELECT d.*,
       DATEDIFF(CURRENT_DATE, d.data_posse) AS dias,
       CASE
         WHEN d.vinculo = 'Efetivo' THEN
           CASE WHEN DATEDIFF(CURRENT_DATE, d.data_posse) > 1096 THEN 'EFETIVO' ELSE 'PROBATÓRIO' END
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 180 THEN 'NOVO'
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 360 THEN 'SEGUNDA'
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 540 THEN 'TERCEIRA'
         WHEN CURRENT_DATE < DATE_ADD(d.data_posse, INTERVAL 2 YEAR) THEN 'ÚLTIMA'
         ELSE 'FINAL'
       END AS situacao,
       CASE
         WHEN d.vinculo = 'Efetivo' THEN NULL
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 180 THEN DATE_ADD(d.data_posse, INTERVAL 180 DAY)
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 360 THEN DATE_ADD(d.data_posse, INTERVAL 360 DAY)
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 540 THEN DATE_ADD(d.data_posse, INTERVAL 540 DAY)
         ELSE NULL
       END AS renovacao,
       CASE WHEN d.vinculo = 'Substituto' THEN DATE_ADD(d.data_posse, INTERVAL 2 YEAR) END AS limite_contrato
FROM docentes d;
