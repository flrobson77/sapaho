<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login();

topo('Início', false);
?>
        <div class="barra">
            <p class="marca">SAPAHO</p>
            <form method="post" action="sair.php">
                <?= campo_csrf() ?>
                <button type="submit" class="discreto">Sair</button>
            </form>
        </div>
        <h1>Olá, <?= e($usuario['nome']) ?></h1>
        <p>Você entrou como <strong><?= e($usuario['email']) ?></strong>.</p>
        <p>Perfis: <?= e(implode(', ', $usuario['perfis'])) ?>.</p>
        <p>As páginas de docentes, atribuição e horários vão aparecer aqui.</p>
<?php
rodape();
