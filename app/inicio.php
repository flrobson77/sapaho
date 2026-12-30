<?php
// Ponto de partida: toda página de public/ começa carregando este arquivo.

declare(strict_types=1);

// O erro vai para o log. Na tela, ele poderia revelar caminhos e dados do banco.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require __DIR__ . '/bd.php';

/** Escapa um texto para o HTML. Use em todo valor que vier do banco ou do usuário. */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}
