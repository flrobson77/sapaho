<?php
// Confirma a exclusão de um ambiente ou, se ele já está excluído, a restauração.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_ACESSO);
$ambiente = registro_da_pagina('ambiente', $usuario, true);
$id = (int) $ambiente['id'];
$excluido = $ambiente['excluido_em'] !== null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // O botão diz o que a pessoa viu: se a situação mudou nesse meio tempo, a função recusa
    $restaurar = campo('acao') === 'restaurar';
    $erro = csrf_valido()
        ? mudar_exclusao_registro('ambiente', $id, $usuario, !$restaurar)
        : 'A página ficou aberta por muito tempo. Confirme de novo.';
    if ($erro === null) {
        $_SESSION['aviso'] = $restaurar ? 'Ambiente de volta à lista.' : "{$ambiente['codigo']} saiu da lista.";
        redirecionar($restaurar ? "ambiente.php?id=$id" : 'ambientes.php');
    }
}

$titulo = ($excluido ? 'Restaurar ' : 'Excluir ') . $ambiente['codigo'];
topo_interno($titulo, $usuario, 'ambientes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erro); ?>
        <p><?= e($ambiente['tipo']) ?> com <?= (int) $ambiente['lugares'] ?> lugares<?= $ambiente['descricao'] === null ? '' : ': ' . e($ambiente['descricao']) ?></p>
<?php if ($excluido): ?>
        <p>O ambiente volta para a lista com os mesmos dados.</p>
<?php else: ?>
        <p>O ambiente sai da lista. A ficha e o histórico ficam guardados em "Ambientes excluídos", de onde ele pode ser restaurado.</p>
<?php endif; ?>
        <form method="post" class="acoes">
            <?= campo_csrf() ?>
            <button type="submit" name="acao" value="<?= $excluido ? 'restaurar' : 'excluir' ?>"<?= $excluido ? '' : ' class="perigo"' ?>><?= $excluido ? 'Restaurar ambiente' : 'Excluir ambiente' ?></button>
            <a href="<?= $excluido ? 'ambientes.php?excluidos=1' : 'ambientes.php' ?>">Cancelar</a>
        </form>
<?php
rodape();
