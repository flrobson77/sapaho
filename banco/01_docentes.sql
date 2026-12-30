-- SAPAHO: tabela docentes e visão vw_docentes.
-- Execute com a base já selecionada (USE sapaho; ou escolhendo a base no phpMyAdmin).

SET NAMES utf8mb4;

CREATE TABLE docentes (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,

  -- Identificação
  nome              VARCHAR(120) NOT NULL,
  nome_guerra       VARCHAR(60)  NOT NULL COMMENT 'Nome pelo qual o docente é conhecido na instituição',
  email             VARCHAR(120) NOT NULL,

  -- Vida funcional
  vinculo           ENUM('Efetivo','Substituto') NOT NULL DEFAULT 'Efetivo',
  data_posse        DATE         NOT NULL COMMENT 'Posse ou, para substituto, início do contrato',
  cargo             VARCHAR(60)  NOT NULL DEFAULT 'Professor EBTT',
  funcao            VARCHAR(40)  NULL     COMMENT 'Função exercida na escola: FCC, CEX, DAE...',
  status            ENUM('Ativo','Institucional','Capacitação','Saúde','Direção') NOT NULL DEFAULT 'Ativo',

  -- Formação e concurso
  titulacao         ENUM('Graduação','Especialista','Mestrado','Doutorado') NOT NULL,
  area_conhecimento VARCHAR(60)  NOT NULL,
  concurso          VARCHAR(60)  NOT NULL,
  tipo_aula         VARCHAR(10)  NOT NULL COMMENT 'Sigla das aulas que assume, conforme o concurso: INFAR, MAT...',

  -- Carga (sem UNSIGNED: o MariaDB não aceita subtrair colunas UNSIGNED em coluna gerada)
  regime            ENUM('20h','40h','RDE') NOT NULL,
  la                TINYINT      NOT NULL            COMMENT 'Máximo de aulas',
  ia                TINYINT      NOT NULL DEFAULT 0  COMMENT 'Incentivo: aulas descontadas do máximo',
  ar                TINYINT      GENERATED ALWAYS AS (la - ia) STORED COMMENT 'Aulas reais',

  -- Semestre
  atuando           TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = sim, 0 = não',
  dispensado_pit    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = sim, 0 = não',
  observacao        VARCHAR(255) NULL,

  -- Controle
  criado_em         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  UNIQUE KEY uk_docentes_email (email),
  UNIQUE KEY uk_docentes_guerra (nome_guerra),
  KEY idx_docentes_tipo_aula (tipo_aula),
  CONSTRAINT ck_docentes_ia CHECK (ia >= 0 AND ia <= la)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dias e situação mudam a cada dia, então são calculados na consulta e não gravados.
-- As faixas são as da planilha, com os dias 180 e 360 corrigidos (lá caíam em ÚLTIMA).
CREATE SQL SECURITY INVOKER VIEW vw_docentes AS
SELECT d.*,
       DATEDIFF(CURRENT_DATE, d.data_posse) AS dias,
       CASE
         WHEN d.vinculo = 'Efetivo' THEN
           CASE WHEN DATEDIFF(CURRENT_DATE, d.data_posse) > 1096 THEN 'EFETIVO' ELSE 'PROBATÓRIO' END
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 180 THEN 'NOVO'
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 360 THEN 'SEGUNDA'
         WHEN DATEDIFF(CURRENT_DATE, d.data_posse) < 540 THEN 'TERCEIRA'
         ELSE 'ÚLTIMA'
       END AS situacao
FROM docentes d;
