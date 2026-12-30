-- SAPAHO: marca os docentes de teste, que não contam na lista nem no dashboard.
-- Execute uma única vez, com a base já selecionada, depois do 06 e antes de atualizar o código.

SET NAMES utf8mb4;

ALTER TABLE docentes
  ADD COLUMN teste TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = conta de teste, fora das contagens';

-- Mesma visão do 06. O MySQL troca d.* pela lista de colunas quando a visão é criada,
-- então ela só enxerga a coluna nova depois de recriada.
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
