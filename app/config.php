<?php

declare(strict_types=1);

/** Devolve uma seção do config/config.php, como 'bd' ou 'email'. */
function config(string $secao): array
{
    static $config = null;

    if ($config === null) {
        $arquivo = __DIR__ . '/../config/config.php';
        if (!is_file($arquivo)) {
            throw new RuntimeException('Falta o config/config.php. Copie o config.exemplo.php e preencha.');
        }
        $config = require $arquivo;
    }
    if (!isset($config[$secao])) {
        throw new RuntimeException("Falta a seção '$secao' no config/config.php. Veja o config.exemplo.php.");
    }

    return $config[$secao];
}
