<?php
// Lista de cursos. Cada linha abre a ficha. Com ?excluidos=1, lista os excluídos.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$excluidos = ($_GET['excluidos'] ?? '') === '1';
$usuario = exigir_login(...($excluidos ? PERFIS_ACESSO : PERFIS_GESTAO));
$podeExcluir = tem_perfil($usuario, PERFIS_ACESSO);
$cursos = listar_cursos($excluidos);

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

$titulo = $excluidos ? 'Cursos excluídos' : 'Cursos';
topo_interno($titulo, $usuario, 'cursos');
?>
<?php if ($excluidos): ?>
        <p class="voltar"><a href="cursos.php">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($titulo) ?> <small><?= count($cursos) ?></small></h1>
<?php if (!$excluidos): ?>
            <a class="botao" href="curso-editar.php">Incluir curso</a>
<?php endif; ?>
        </div>
<?php if ($cursos === []): ?>
        <p><?= $excluidos ? 'Nenhum curso excluído.' : 'Nenhum curso cadastrado.' ?></p>
<?php else: ?>
        <div class="lista cursos<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Descrição</span><span>Apelido</span><span>Código</span><span>Modalidade</span><span>Oferta</span><span>Vagas</span><span>Coordenador</span></div>
            <ul>
<?php foreach ($cursos as $curso): ?>
                <li><a class="linha" href="curso.php?id=<?= (int) $curso['id'] ?>">
                    <strong><?= e($curso['descricao']) ?></strong>
                    <span><b class="so-celular">Apelido:</b> <?= e($curso['apelido'] ?? '–') ?></span>
                    <span><?= e($curso['codigo']) ?></span>
                    <span><?= e($curso['modalidade_ensino']) ?></span>
                    <span><?= e(resumo_da_oferta($curso)) ?><?php
                        if (!in_array($curso['situacao_oferta'], [null, 'Ativo'], true)): ?> <b class="alerta"><?= e($curso['situacao_oferta']) ?></b><?php endif; ?></span>
                    <span><b class="so-celular">Vagas:</b> <?= e((string) ($curso['vagas'] ?? '–')) ?></span>
                    <span><?php if ($curso['coordenador'] === null): ?><b class="alerta">Sem coordenador</b><?php
                        else: ?><b class="so-celular">Coordenador:</b> <?= e($curso['coordenador']) ?><?php
                            if ((int) $curso['coordenador_excluido'] === 1): ?> <b class="alerta">(excluído)</b><?php endif;
                        endif; ?></span>
                </a>
<?php if ($podeExcluir): ?>
                <a class="acao" href="curso-exclusao.php?id=<?= (int) $curso['id'] ?>"
                   aria-label="<?= $excluidos ? 'Restaurar' : 'Excluir' ?> <?= e($curso['descricao']) ?>"><?= $excluidos ? 'Restaurar' : 'Excluir' ?></a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>
<?php if ($podeExcluir && !$excluidos): ?>
        <p class="apoio"><a href="cursos.php?excluidos=1">Cursos excluídos</a></p>
<?php endif;
rodape();
