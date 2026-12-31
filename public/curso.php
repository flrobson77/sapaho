<?php
// Ficha do curso, só para leitura.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$curso = curso_da_pagina($usuario, tem_perfil($usuario, PERFIS_ACESSO));
$id = (int) $curso['id'];
$excluido = $curso['excluido_em'] !== null;

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

topo_interno($curso['descricao'], $usuario, 'cursos');
?>
        <p class="voltar"><a href="cursos.php<?= $excluido ? '?excluidos=1' : '' ?>">Voltar para a lista</a></p>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($curso['descricao']) ?></h1>
<?php if ($excluido): ?>
            <a class="botao" href="curso-exclusao.php?id=<?= $id ?>">Restaurar</a>
<?php else: ?>
            <a class="botao" href="curso-editar.php?id=<?= $id ?>">Alterar dados</a>
<?php endif; ?>
        </div>
<?php if ($excluido): ?>
        <p>Curso excluído em <?= e(date('d/m/Y \à\s H:i', strtotime($curso['excluido_em']))) ?>. A ficha está guardada só para consulta.</p>
<?php endif; ?>
        <section class="ficha">
            <h2>Dados do curso</h2>
            <dl>
<?php foreach (campos_curso() as $nome => $campo): ?>
                <div><dt><?= e($campo['rotulo']) ?></dt><dd><?= e(mostrar_campo($campo, $curso[$nome])) ?></dd></div>
<?php endforeach; ?>
            </dl>
        </section>
        <section class="ficha">
            <h2>Histórico de alterações</h2>
<?php mostrar_alteracoes(buscar_alteracoes('curso', $id), false); ?>
        </section>
<?php
rodape();
