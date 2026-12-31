<?php
// Confirma a exclusão de um curso ou, se ele já está excluído, a restauração.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_ACESSO);
$curso = registro_da_pagina('curso', $usuario, true);
$id = (int) $curso['id'];
$excluido = $curso['excluido_em'] !== null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // O botão diz o que a pessoa viu: se a situação mudou nesse meio tempo, a função recusa
    $restaurar = campo('acao') === 'restaurar';
    $erro = csrf_valido()
        ? mudar_exclusao_registro('curso', $id, $usuario, !$restaurar)
        : 'A página ficou aberta por muito tempo. Confirme de novo.';
    if ($erro === null) {
        $_SESSION['aviso'] = $restaurar ? 'Curso de volta à lista.' : "{$curso['descricao']} saiu da lista de cursos.";
        redirecionar($restaurar ? "curso.php?id=$id" : 'cursos.php');
    }
}

$titulo = ($excluido ? 'Restaurar ' : 'Excluir ') . $curso['descricao'];
topo_interno($titulo, $usuario, 'cursos');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erro); ?>
        <p>Código <strong><?= e($curso['codigo']) ?></strong></p>
<?php if ($excluido): ?>
        <p>O curso volta para a lista com os mesmos dados.</p>
<?php else: ?>
        <p>O curso sai da lista. A ficha e o histórico ficam guardados em "Cursos excluídos", de onde ele pode ser restaurado.</p>
<?php endif; ?>
        <form method="post" class="acoes">
            <?= campo_csrf() ?>
            <button type="submit" name="acao" value="<?= $excluido ? 'restaurar' : 'excluir' ?>"<?= $excluido ? '' : ' class="perigo"' ?>><?= $excluido ? 'Restaurar curso' : 'Excluir curso' ?></button>
            <a href="<?= $excluido ? 'cursos.php?excluidos=1' : 'cursos.php' ?>">Cancelar</a>
        </form>
<?php
rodape();
