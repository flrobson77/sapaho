<?php

declare(strict_types=1);

/** Devolve a conexão com o banco, aberta uma única vez por requisição. */
function bd(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $arquivo = __DIR__ . '/../config/config.php';
        if (!is_file($arquivo)) {
            throw new RuntimeException('Falta o config/config.php. Copie o config.exemplo.php e preencha.');
        }
        $bd = (require $arquivo)['bd'];

        $conexao = new PDO(
            "mysql:host={$bd['servidor']};dbname={$bd['base']};charset=utf8mb4",
            $bd['usuario'],
            $bd['senha'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Prepared statement de verdade: o SQL e os valores seguem separados até o servidor
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );

        // Sem o modo estrito, um valor fora do ENUM seria gravado como texto vazio, sem erro.
        // O fuso faz o CURRENT_DATE do banco virar o dia à meia-noite de Brasília.
        $conexao->exec(
            "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,"
            . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '-03:00'"
        );

        $pdo = $conexao;
    }

    return $pdo;
}
