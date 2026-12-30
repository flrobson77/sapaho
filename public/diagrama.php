<?php
// Entrega um diagrama da documentação. O arquivo fica fora de public/, então só sai daqui, com login.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

exigir_login(...PERFIS_DOCUMENTACAO);
$arquivo = is_string($_GET['nome'] ?? null) ? arquivo_do_diagrama($_GET['nome']) : null;
if ($arquivo === null) {
    http_response_code(404);
    exit;
}

// Aberto sozinho, o SVG é uma página: nada de script nem de recurso externo, só os estilos do próprio desenho
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'");
header('Content-Type: image/svg+xml; charset=utf-8');
header('Content-Length: ' . filesize($arquivo));
readfile($arquivo);
