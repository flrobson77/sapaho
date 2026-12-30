<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login();

topo_interno('Início', $usuario);
?>
        <h1>Olá, <?= e($usuario['nome']) ?></h1>
        <p>Você entrou como <strong><?= e($usuario['email']) ?></strong>.</p>
        <p>Perfis: <?= e(implode(', ', $usuario['perfis'])) ?>.</p>
<?php if (itens_do_menu($usuario) !== []): ?>
        <p>Use o menu à esquerda ou vá direto para a <a href="docentes.php">lista de docentes</a>.</p>
<?php else: ?>
        <p>As páginas de atribuição e horários vão aparecer aqui.</p>
<?php endif; ?>
<?php
rodape();
