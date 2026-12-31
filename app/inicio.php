<?php
// Ponto de partida: toda página de public/ começa carregando este arquivo.

declare(strict_types=1);

// O erro vai para o log. Na tela, ele poderia revelar caminhos e dados do banco.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require __DIR__ . '/config.php';
require __DIR__ . '/bd.php';
require __DIR__ . '/pagina.php';
require __DIR__ . '/sessao.php';
require __DIR__ . '/acesso.php';
require __DIR__ . '/email.php';
require __DIR__ . '/campos.php';
require __DIR__ . '/docentes.php';
require __DIR__ . '/cadastros.php';
require __DIR__ . '/cursos.php';
require __DIR__ . '/ambientes.php';
require __DIR__ . '/horarios.php';
require __DIR__ . '/historico.php';
require __DIR__ . '/perfis.php';
require __DIR__ . '/exclusao.php';
require __DIR__ . '/substitutos.php';
require __DIR__ . '/documentacao.php';
require __DIR__ . '/dashboard.php';
require __DIR__ . '/dashboard-cursos.php';
require __DIR__ . '/dashboard-ambientes.php';

set_exception_handler(function (Throwable $erro): void {
    error_log('SAPAHO: ' . $erro->getMessage() . ' em ' . $erro->getFile() . ':' . $erro->getLine());
    // Depois que a resposta já saiu (envio de e-mail), só resta o log
    if (!headers_sent()) {
        http_response_code(503);
        topo('Sistema indisponível');
        echo '<h1>Sistema indisponível</h1><p>Tente de novo em alguns minutos. Se continuar, avise a equipe do SAPAHO.</p>';
        rodape();
    }
});

// Só aceita CSS, JavaScript e imagens do próprio site, e não deixa outro site exibir o SAPAHO em um quadro
header("Content-Security-Policy: default-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

iniciar_sessao();
