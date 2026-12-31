<?php
// Ficha do ambiente, só para leitura.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$ambiente = registro_da_pagina('ambiente', $usuario, tem_perfil($usuario, PERFIS_ACESSO));
$id = (int) $ambiente['id'];
$excluido = $ambiente['excluido_em'] !== null;

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

topo_interno($ambiente['codigo'], $usuario, 'ambientes');
?>
        <p class="voltar"><a href="ambientes.php<?= $excluido ? '?excluidos=1' : '' ?>">Voltar para a lista</a></p>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($ambiente['codigo']) ?></h1>
<?php if ($excluido): ?>
            <a class="botao" href="ambiente-exclusao.php?id=<?= $id ?>">Restaurar</a>
<?php else: ?>
            <a class="botao" href="ambiente-editar.php?id=<?= $id ?>">Alterar dados</a>
<?php endif; ?>
        </div>
<?php if ($excluido): ?>
        <p>Ambiente excluído em <?= e(date('d/m/Y \à\s H:i', strtotime($ambiente['excluido_em']))) ?>. A ficha está guardada só para consulta.</p>
<?php endif; ?>
        <section class="ficha">
            <h2>Dados do ambiente</h2>
            <dl>
<?php foreach (campos_ambiente() as $nome => $campo): ?>
                <div><dt><?= e($campo['rotulo']) ?></dt><dd><?= e(mostrar_campo($campo, $ambiente[$nome])) ?></dd></div>
<?php endforeach; ?>
            </dl>
        </section>
        <section class="ficha">
            <h2>Histórico de alterações</h2>
<?php mostrar_alteracoes(buscar_alteracoes('ambiente', $id), false); ?>
        </section>
<?php
rodape();
