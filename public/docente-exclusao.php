<?php
// Confirma a exclusão de um docente ou, se ele já está excluído, a restauração.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_ACESSO);
$docente = docente_da_pagina($usuario, true);
$id = (int) $docente['id'];
$excluido = $docente['excluido_em'] !== null;
$erro = null;
$substituto = $excluido ? null : substituto_de($id);
$coordena = $excluido ? [] : cursos_coordenados($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // O botão diz o que a pessoa viu: se a situação mudou nesse meio tempo, a função recusa
    $restaurar = campo('acao') === 'restaurar';
    $erro = match (true) {
        !csrf_valido() => 'A página ficou aberta por muito tempo. Confirme de novo.',
        $restaurar     => restaurar_docente($id, $usuario),
        default        => excluir_docente($id, $usuario),
    };
    if ($erro === null) {
        $_SESSION['aviso'] = $restaurar
            ? 'Docente de volta à lista, sem acesso ao sistema. Se precisar, dê o acesso em "Alterar perfil".'
            : "{$docente['nome_guerra']} saiu da lista de docentes.";
        redirecionar($restaurar ? "docente.php?id=$id" : 'docentes.php');
    }
}

$titulo = ($excluido ? 'Restaurar ' : 'Excluir ') . $docente['nome_guerra'];
topo_interno($titulo, $usuario, 'docentes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erro); ?>
        <p><strong><?= e($docente['nome']) ?></strong>, <?= e($docente['email']) ?></p>
<?php if ($excluido): ?>
        <p>A pessoa volta para a lista com os mesmos dados. O acesso ao sistema não volta sozinho.</p>
<?php else: ?>
        <p>A pessoa sai da lista e perde na hora o acesso ao SAPAHO e os perfis. A ficha e o histórico ficam
           guardados em "Docentes excluídos", de onde ela pode ser restaurada.</p>
<?php if ($substituto !== null): ?>
        <p><strong><?= e($substituto['nome_guerra']) ?></strong> está no lugar desta pessoa e continua na lista de substitutos,
           com o aviso de titular excluído, até alguém encerrar o vínculo.</p>
<?php endif; ?>
<?php if ($coordena !== []): ?>
        <p>Esta pessoa coordena <strong><?= e(implode('; ', $coordena)) ?></strong>. O curso continua na lista,
           com o aviso de coordenador excluído, até alguém indicar outro.</p>
<?php endif; ?>
<?php endif; ?>
        <form method="post" class="acoes">
            <?= campo_csrf() ?>
            <button type="submit" name="acao" value="<?= $excluido ? 'restaurar' : 'excluir' ?>"<?= $excluido ? '' : ' class="perigo"' ?>><?= $excluido ? 'Restaurar docente' : 'Excluir docente' ?></button>
            <a href="<?= $excluido ? 'docentes.php?excluidos=1' : 'docentes.php' ?>">Cancelar</a>
        </form>
<?php
rodape();
