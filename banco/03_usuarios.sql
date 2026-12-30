-- SAPAHO: acesso ao sistema (contas, códigos por e-mail e tentativas de login).
-- Execute com a base já selecionada, depois do 01. Não altera a tabela docentes.

SET NAMES utf8mb4;

-- Quem pode entrar. Fica fora de docentes porque nem todo docente tem acesso e
-- nem toda pessoa da equipe é docente.
CREATE TABLE usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  docente_id    INT UNSIGNED NULL     COMMENT 'Preenchido quando a pessoa é docente',
  nome          VARCHAR(120) NOT NULL,
  email         VARCHAR(120) NOT NULL COMMENT 'E-mail institucional: é o usuário do login',
  perfil        ENUM('Equipe','Docente') NOT NULL DEFAULT 'Equipe' COMMENT 'Equipe = monta a atribuição e o horário',
  senha_hash    VARCHAR(255) NULL     COMMENT 'Hash da senha; NULL até o primeiro acesso',
  ativo         TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = acesso retirado',
  ultimo_acesso DATETIME     NULL,
  criado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_email (email),
  UNIQUE KEY uk_usuarios_docente (docente_id),
  CONSTRAINT fk_usuarios_docente FOREIGN KEY (docente_id) REFERENCES docentes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Códigos de 6 números enviados por e-mail, no primeiro acesso ou para trocar a senha.
CREATE TABLE codigos_acesso (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id  INT UNSIGNED NOT NULL,
  codigo_hash VARCHAR(255) NOT NULL,
  tentativas  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em   DATETIME     NOT NULL,
  expira_em   DATETIME     NOT NULL,
  usado_em    DATETIME     NULL,

  PRIMARY KEY (id),
  KEY idx_codigos_usuario (usuario_id, criado_em),
  CONSTRAINT fk_codigos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentativas de login que falharam, para frear quem tenta adivinhar senhas.
-- O próprio sistema apaga o que tem mais de um dia.
CREATE TABLE tentativas_login (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email     VARCHAR(120) NOT NULL COMMENT 'Como foi digitado; pode não existir em usuarios',
  ip        VARCHAR(45)  NOT NULL COMMENT '45 caracteres cabem um IPv6',
  criado_em DATETIME     NOT NULL,

  PRIMARY KEY (id),
  KEY idx_tentativas_email (email, criado_em),
  KEY idx_tentativas_ip (ip, criado_em),
  KEY idx_tentativas_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
