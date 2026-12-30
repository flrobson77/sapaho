-- SAPAHO: exclusão de docentes sem perder o histórico.
-- Execute uma única vez, com a base já selecionada, depois do 04 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Exclusão lógica: a linha fica, marcada com a data, e some da lista. Apagar a linha deixaria o
-- histórico sem dono, inclusive o das alterações que essa pessoa fez em outras fichas.
ALTER TABLE docentes
  ADD COLUMN excluido_em DATETIME NULL COMMENT 'NULL = na lista; com data = excluído';

ALTER TABLE alteracoes_docente
  MODIFY acao ENUM('Inclusão','Alteração','Exclusão','Restauração') NOT NULL;
