-- SAPAHO: salas de aula e laboratórios, com a quantidade de lugares, e o histórico deles.
-- Execute uma única vez, com a base já selecionada, depois do 17 e antes de atualizar o código.

SET NAMES utf8mb4;

-- O tipo é VARCHAR, e não ENUM: a lista de opções fica em app/ambientes.php.
CREATE TABLE ambientes (
  id            INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  codigo        VARCHAR(10)       NOT NULL COMMENT 'Letra do prédio e número da sala, por exemplo F1',
  tipo          VARCHAR(40)       NOT NULL COMMENT 'Sala de aula ou Laboratório',
  descricao     VARCHAR(150)      NULL     COMMENT 'Para que serve, por exemplo Laboratório de Redes',
  lugares       SMALLINT UNSIGNED NOT NULL COMMENT 'Quantos estudantes cabem',
  criado_em     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  excluido_em   DATETIME          NULL     COMMENT 'NULL = na lista; com data = excluído',

  PRIMARY KEY (id),
  UNIQUE KEY uk_ambientes_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada alteração passa a ser de um docente, de um curso ou de um ambiente, e de só um deles.
ALTER TABLE alteracoes DROP CONSTRAINT ck_alteracoes_alvo;

ALTER TABLE alteracoes
  ADD COLUMN ambiente_id INT UNSIGNED NULL COMMENT 'Qual ambiente, se for de ambiente' AFTER curso_id,
  ADD KEY idx_alteracoes_ambiente (ambiente_id, id),
  ADD CONSTRAINT fk_alteracoes_ambiente FOREIGN KEY (ambiente_id) REFERENCES ambientes (id),
  ADD CONSTRAINT ck_alteracoes_alvo CHECK ((docente_id IS NOT NULL) + (curso_id IS NOT NULL) + (ambiente_id IS NOT NULL) = 1);
