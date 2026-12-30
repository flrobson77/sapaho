-- SAPAHO: acesso ao sistema (contas, perfis, códigos por e-mail e tentativas de login).
-- Execute com a base já selecionada, depois do 01. Não altera a tabela docentes.

SET NAMES utf8mb4;

-- Quem pode entrar. Todo usuário é docente: a conta usa o id do docente como chave, e o nome e o
-- e-mail do login vêm da tabela docentes, sem cópia aqui. Ter cadastro não dá acesso; ter conta, sim.
CREATE TABLE usuarios (
  docente_id    INT UNSIGNED NOT NULL,
  senha_hash    VARCHAR(255) NULL     COMMENT 'Hash da senha; NULL até o primeiro acesso',
  ativo         TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = acesso retirado',
  ultimo_acesso DATETIME     NULL,
  criado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (docente_id),
  CONSTRAINT fk_usuarios_docente FOREIGN KEY (docente_id) REFERENCES docentes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Perfis além de docente, que todo usuário já é. Tabela à parte porque a pessoa pode ter mais de um.
CREATE TABLE usuario_perfis (
  docente_id INT UNSIGNED NOT NULL,
  perfil     ENUM('Coordenador','Diretor','Administrador','Desenvolvedor') NOT NULL,

  PRIMARY KEY (docente_id, perfil),
  CONSTRAINT fk_perfis_usuario FOREIGN KEY (docente_id) REFERENCES usuarios (docente_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Códigos de 6 números enviados por e-mail, no primeiro acesso ou para trocar a senha.
CREATE TABLE codigos_acesso (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  docente_id  INT UNSIGNED NOT NULL,
  codigo_hash VARCHAR(255) NOT NULL,
  tentativas  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em   DATETIME     NOT NULL,
  expira_em   DATETIME     NOT NULL,
  usado_em    DATETIME     NULL,

  PRIMARY KEY (id),
  KEY idx_codigos_docente (docente_id, criado_em),
  CONSTRAINT fk_codigos_usuario FOREIGN KEY (docente_id) REFERENCES usuarios (docente_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentativas de login que falharam, para frear quem tenta adivinhar senhas.
-- O próprio sistema apaga o que tem mais de um dia.
CREATE TABLE tentativas_login (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email     VARCHAR(120) NOT NULL COMMENT 'Como foi digitado; pode não ter conta',
  ip        VARCHAR(45)  NOT NULL COMMENT '45 caracteres cabem um IPv6',
  criado_em DATETIME     NOT NULL,

  PRIMARY KEY (id),
  KEY idx_tentativas_email (email, criado_em),
  KEY idx_tentativas_ip (ip, criado_em),
  KEY idx_tentativas_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
