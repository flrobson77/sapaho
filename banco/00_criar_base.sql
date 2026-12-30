-- SAPAHO: criação da base.
-- Em hospedagem compartilhada, pule este arquivo: crie a base pelo painel
-- (o nome costuma ganhar um prefixo, como usuario_sapaho) e execute o 01 e o 02 dentro dela.

CREATE DATABASE IF NOT EXISTS sapaho
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;   -- existe no MySQL e no MariaDB; ignora acento e maiúscula ao comparar
