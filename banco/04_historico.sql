-- SAPAHO: histórico de alterações dos docentes.
-- Execute com a base já selecionada, depois do 03. Só cria tabelas: os dados existentes não mudam.

SET NAMES utf8mb4;

-- Uma linha por gravação: quem fez, em qual docente e quando.
-- As chaves estrangeiras não têm ON DELETE CASCADE de propósito: o banco recusa apagar um docente
-- que tenha histórico, em vez de apagar o histórico junto.
CREATE TABLE alteracoes_docente (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  docente_id INT UNSIGNED NOT NULL COMMENT 'De quem é a ficha',
  autor_id   INT UNSIGNED NOT NULL COMMENT 'Quem gravou',
  acao       ENUM('Inclusão','Alteração') NOT NULL,
  criado_em  DATETIME     NOT NULL,

  PRIMARY KEY (id),
  KEY idx_alteracoes_docente (docente_id, id),
  CONSTRAINT fk_alteracoes_docente FOREIGN KEY (docente_id) REFERENCES docentes (id),
  CONSTRAINT fk_alteracoes_autor   FOREIGN KEY (autor_id)   REFERENCES docentes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma linha por campo que mudou naquela gravação, com o valor de antes e o de depois.
CREATE TABLE alteracao_campos (
  alteracao_id INT UNSIGNED NOT NULL,
  campo        VARCHAR(40)  NOT NULL COMMENT 'Nome da coluna em docentes',
  anterior     VARCHAR(255) NULL,
  novo         VARCHAR(255) NULL,

  PRIMARY KEY (alteracao_id, campo),
  CONSTRAINT fk_campos_alteracao FOREIGN KEY (alteracao_id) REFERENCES alteracoes_docente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
