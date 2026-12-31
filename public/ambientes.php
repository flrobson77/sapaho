<?php
// Lista das salas de aula e dos laboratórios. Cada linha abre a ficha. Com ?excluidos=1, lista os excluídos.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$excluidos = ($_GET['excluidos'] ?? '') === '1';
$usuario = exigir_login(...($excluidos ? PERFIS_ACESSO : PERFIS_GESTAO));
$podeExcluir = tem_perfil($usuario, PERFIS_ACESSO);
$ambientes = listar_ambientes($excluidos);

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
            <h1><?= e($titulo) ?> <small><?= count($ambientes) ?></small></h1>
<?php if (!$excluidos): ?>
            <a class="botao" href="ambiente-editar.php">Incluir ambiente</a>
<?php endif; ?>
        </div>
<?php if ($ambientes === []): ?>
        <p><?= $excluidos ? 'Nenhum ambiente excluído.' : 'Nenhuma sala ou laboratório cadastrado.' ?></p>
<?php endif; ?>
<?php foreach (TIPOS_AMBIENTE as $tipo => $plural):
    $doTipo = array_filter($ambientes, fn(array $ambiente): bool => $ambiente['tipo'] === $tipo);
    if ($doTipo === []) {
        continue;
    } ?>
        <h2 class="secao"><?= e($plural) ?> <small><?= count($doTipo) ?></small></h2>
        <div class="lista ambientes<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Sala</span><span>Lugares</span><span>Descrição</span></div>
            <ul>
<?php foreach ($doTipo as $ambiente): ?>
                <li><a class="linha" href="ambiente.php?id=<?= (int) $ambiente['id'] ?>">
                    <strong><?= e($ambiente['codigo']) ?></strong>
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
