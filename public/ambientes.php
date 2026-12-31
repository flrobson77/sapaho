<?php
// Lista das salas de aula, dos laboratórios e dos outros espaços. Cada linha abre a ficha. Com ?excluidos=1, lista os excluídos.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$excluidos = ($_GET['excluidos'] ?? '') === '1';
$usuario = exigir_login(...($excluidos ? PERFIS_ACESSO : PERFIS_GESTAO));
$podeExcluir = tem_perfil($usuario, PERFIS_ACESSO);
$grupos = listar_ambientes($excluidos);

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

$titulo = $excluidos ? 'Ambientes excluídos' : 'Salas e laboratórios';
topo_interno($titulo, $usuario, 'ambientes');
?>
<?php if ($excluidos): ?>
        <p class="voltar"><a href="ambientes.php">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($titulo) ?> <small><?= array_sum(array_map(count(...), $grupos)) ?></small></h1>
<?php if (!$excluidos): ?>
            <a class="botao" href="ambiente-editar.php">Incluir ambiente</a>
<?php endif; ?>
        </div>
<?php if ($grupos === []): ?>
        <p><?= $excluidos ? 'Nenhum ambiente excluído.' : 'Nenhuma sala ou laboratório cadastrado.' ?></p>
<?php endif; ?>
<?php foreach ($grupos as $grupo => $ambientes): ?>
        <h2 class="secao"><?= e($grupo) ?> <small><?= count($ambientes) ?></small></h2>
        <div class="lista ambientes<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Sala</span><span>Tipo</span><span>Lugares</span><span>Descrição</span></div>
            <ul>
<?php foreach ($ambientes as $ambiente): ?>
                <li><a class="linha" href="ambiente.php?id=<?= (int) $ambiente['id'] ?>">
                    <strong><?= e($ambiente['codigo']) ?></strong>
                    <span><?= e($ambiente['tipo']) ?><?php if (tipo_a_definir($ambiente)): ?> <b class="alerta">Escolher o tipo</b><?php endif; ?></span>
                    <span><b class="so-celular">Lugares:</b> <?= (int) $ambiente['lugares'] ?></span>
                    <span><?= e($ambiente['descricao']) ?></span>
                </a>
<?php if ($podeExcluir): ?>
                <a class="acao" href="ambiente-exclusao.php?id=<?= (int) $ambiente['id'] ?>"
                   aria-label="<?= $excluidos ? 'Restaurar' : 'Excluir' ?> <?= e($ambiente['codigo']) ?>"><?= $excluidos ? 'Restaurar' : 'Excluir' ?></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endforeach; ?>
<?php if ($podeExcluir && !$excluidos): ?>
        <p class="apoio"><a href="ambientes.php?excluidos=1">Ambientes excluídos</a></p>
<?php endif;
rodape();
