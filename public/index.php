<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

// Página provisória: confirma a instalação. Será trocada pela tela de login.
try {
    bd()->query('SELECT 1 FROM docentes LIMIT 1');
    $mensagem = 'Sistema instalado e conectado ao banco de dados.';
} catch (Throwable $erro) {
    error_log('SAPAHO: ' . $erro->getMessage());
    http_response_code(503);
    $mensagem = 'Sistema instalado, mas ainda sem acesso à tabela de docentes. O motivo está no log de erros.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>SAPAHO</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <main>
        <h1>SAPAHO</h1>
        <p>Atribuição de aulas e horários do IFSP Campus Guarulhos</p>
        <p><?= e($mensagem) ?></p>
    </main>
</body>
</html>
