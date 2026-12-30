<?php
// Lista de docentes. Cada linha abre a ficha. Com ?excluidos=1, lista os excluídos.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$excluidos = ($_GET['excluidos'] ?? '') === '1';
$usuario = exigir_login(...($excluidos ? PERFIS_ACESSO : PERFIS_GESTAO));
$podeExcluir = tem_perfil($usuario, PERFIS_ACESSO);
$docentes = listar_docentes($excluidos);

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

$titulo = $excluidos ? 'Docentes excluídos' : 'Docentes';
topo_interno($titulo, $usuario, 'docentes');
?>
<?php if ($excluidos): ?>
        <p class="voltar"><a href="docentes.php">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($titulo) ?> <small><?= count($docentes) ?></small></h1>
<?php if (!$excluidos): ?>
            <a class="botao" href="docente-editar.php">Incluir docente</a>
<?php endif; ?>
        </div>
<?php if ($docentes === []): ?>
        <p><?= $excluidos ? 'Nenhum docente excluído.' : 'Nenhum docente cadastrado.' ?></p>
<?php else: ?>
        <div class="lista<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><span>Função</span><span>E-mail</span></div>
            <ul>
<?php foreach ($docentes as $docente): ?>
                <li><a class="linha" href="docente.php?id=<?= (int) $docente['id'] ?>">
                    <strong><?= e($docente['nome_guerra']) ?></strong>
                    <span><?= e($docente['funcao'] ?? 'Sem função') ?></span>
                    <span><?= e($docente['email']) ?></span>
                </a>
<?php if ($podeExcluir && (int) $docente['id'] !== (int) $usuario['id']): ?>
                <a class="acao" href="docente-exclusao.php?id=<?= (int) $docente['id'] ?>"
                   aria-label="<?= $excluidos ? 'Restaurar' : 'Excluir' ?> <?= e($docente['nome_guerra']) ?>"><?= $excluidos ? 'Restaurar' : 'Excluir' ?></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>
<?php if ($podeExcluir && !$excluidos): ?>
        <p class="apoio"><a href="docentes.php?excluidos=1">Docentes excluídos</a></p>
<?php endif;
rodape();
