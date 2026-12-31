-- SAPAHO: cadastro de cursos, e o histórico passa a servir também a eles.
-- Execute uma única vez, com a base já selecionada, depois do 07, e atualize o código em seguida:
-- entre um passo e outro, as páginas que mostram o histórico ficam indisponíveis.

SET NAMES utf8mb4;

-- Modalidade e natureza são VARCHAR, e não ENUM: a lista de opções fica em app/cursos.php, e
-- acrescentar uma não exige alterar a tabela.
CREATE TABLE cursos (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo                VARCHAR(20)  NOT NULL COMMENT 'Código do curso no SUAP',
  descricao             VARCHAR(150) NOT NULL,
  modalidade_ensino     VARCHAR(40)  NOT NULL,
  natureza_participacao VARCHAR(40)  NOT NULL,
  coordenador_id        INT UNSIGNED NULL     COMMENT 'Docente que coordena; NULL = sem coordenador',
  criado_em             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  excluido_em           DATETIME     NULL     COMMENT 'NULL = na lista; com data = excluído',

  PRIMARY KEY (id),
  UNIQUE KEY uk_cursos_codigo (codigo),
  CONSTRAINT fk_cursos_coordenador FOREIGN KEY (coordenador_id) REFERENCES docentes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O histórico era só dos docentes. Agora cada alteração é de um docente ou de um curso, nunca dos dois.
-- Uma coluna por tipo, em vez de "tipo + id", mantém a chave estrangeira valendo para todos.
RENAME TABLE alteracoes_docente TO alteracoes;

ALTER TABLE alteracoes
  MODIFY docente_id INT UNSIGNED NULL COMMENT 'De quem é a ficha, se for de docente',
  ADD COLUMN curso_id INT UNSIGNED NULL COMMENT 'Qual curso, se for de curso' AFTER docente_id,
  ADD KEY idx_alteracoes_curso (curso_id, id),
  ADD CONSTRAINT fk_alteracoes_curso FOREIGN KEY (curso_id) REFERENCES cursos (id),
  ADD CONSTRAINT ck_alteracoes_alvo CHECK ((docente_id IS NULL) <> (curso_id IS NULL));
