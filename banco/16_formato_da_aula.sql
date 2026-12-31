-- SAPAHO: a duração da aula passa de um número livre para um de três formatos.
-- Execute uma única vez, com a base já selecionada, depois do 15 e antes de atualizar o código.

SET NAMES utf8mb4;

-- Os horários já gravados não se perdem: 50 e 60 viram os textos '50' e '60', que são dois dos formatos.
ALTER TABLE curso_horarios
  MODIFY COLUMN duracao_aula VARCHAR(10) NOT NULL
         COMMENT '60, 50+10 (50 minutos em sala e 10 em local de livre escolha) ou 50; a lista fica em app/horarios.php';
