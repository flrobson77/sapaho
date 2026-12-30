<?php
// Lista de docentes. Cada linha abre a ficha. Com ?excluidos=1, lista os excluídos.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$excluidos = ($_GET['excluidos'] ?? '') === '1';
$usuario = exigir_login(...($excluidos ? PERFIS_ACESSO : PERFIS_GESTAO));
$podeExcluir = tem_perfil($usuario, PERFIS_ACESSO);
$verTeste = tem_perfil($usuario, PERFIS_TESTE);
$docentes = $excluidos ? listar_docentes_excluidos($verTeste) : listar_docentes();
$substitutos = $excluidos ? [] : listar_substitutos();
$deTeste = $verTeste && !$excluidos ? listar_docentes_de_teste() : [];

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

$titulo = $excluidos ? 'Docentes excluídos' : 'Docentes';

/** Lista com status, função e e-mail, usada para os efetivos, os de teste e os excluídos. */
$mostrarLista = function (array $docentes) use ($usuario, $podeExcluir, $excluidos): void {
?>
        <div class="lista<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><span>Status</span><span>Função</span><span>E-mail</span></div>
            <ul>
<?php foreach ($docentes as $docente): ?>
                <li><a class="linha" href="docente.php?id=<?= (int) $docente['id'] ?>">
                    <strong><?= e($docente['nome_guerra']) ?></strong>
                    <span><?= e($docente['status']) ?></span>
                    <span><?= e($docente['funcao']) ?></span>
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
<?php
};

topo_interno($titulo, $usuario, 'docentes');
?>
<?php if ($excluidos): ?>
        <p class="voltar"><a href="docentes.php">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($titulo) ?> <small><?= count($docentes) + count($substitutos) ?></small></h1>
<?php if (!$excluidos): ?>
            <a class="botao" href="docente-editar.php">Incluir docente</a>
<?php endif; ?>
        </div>
<?php if ($substitutos !== []): ?>
        <h2 class="secao">Efetivos <small><?= count($docentes) ?></small></h2>
<?php endif; ?>
<?php if ($docentes === []): ?>
        <p><?= $excluidos ? 'Nenhum docente excluído.' : 'Nenhum docente cadastrado.' ?></p>
<?php else: ?>
<?php $mostrarLista($docentes); ?>
<?php endif; ?>
<?php if ($substitutos !== []): ?>
        <h2 class="secao">Substitutos <small><?= count($substitutos) ?></small></h2>
        <div class="lista substitutos<?= $podeExcluir ? ' com-acao' : '' ?>">
            <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><span>Titular</span><span>Situação</span><span>Próximo prazo</span><span>Limite de 2 anos</span></div>
            <ul>
<?php foreach ($substitutos as $docente): ?>
                <li><a class="linha" href="docente.php?id=<?= (int) $docente['id'] ?>">
                    <strong><?= e($docente['nome_guerra']) ?></strong>
                    <span><?php if ($docente['titular'] === null): ?><b class="alerta">Sem titular</b><?php
                        elseif ((int) $docente['titular_excluido'] === 1): ?><?= e($docente['titular']) ?> <b class="alerta">(excluído)</b><?php
                        elseif ($docente['titular_status'] === 'Ativo'): ?><?= e($docente['titular']) ?> <b class="alerta">(voltou: Ativo)</b><?php
                        else: ?><?= e("{$docente['titular']} ({$docente['titular_status']})") ?><?php endif; ?></span>
                    <span><?= e(mb_convert_case($docente['situacao'], MB_CASE_TITLE)) ?></span>
                    <span><b class="so-celular">Próximo prazo:</b> <?= e(mostrar_prazo($docente['prazo'])) ?></span>
                    <span><b class="so-celular">Limite:</b> <?= e(date('d/m/Y', strtotime($docente['limite_contrato']))) ?></span>
                </a>
<?php if ($podeExcluir && (int) $docente['id'] !== (int) $usuario['id']): ?>
                <a class="acao" href="docente-exclusao.php?id=<?= (int) $docente['id'] ?>"
                   aria-label="Excluir <?= e($docente['nome_guerra']) ?>">Excluir</a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>
<?php if ($verTeste && !$excluidos): ?>
        <h2 class="secao">Docentes de teste <small><?= count($deTeste) ?></small></h2>
        <p>Só Administrador e Desenvolvedor veem esta seção. Quem está aqui não conta na lista nem no dashboard.
            <a href="docente-editar.php?teste=1">Incluir docente de teste</a></p>
<?php if ($deTeste !== []) { $mostrarLista($deTeste); } ?>
<?php endif; ?>
<?php if ($podeExcluir && !$excluidos): ?>
        <p class="apoio"><a href="docentes.php?excluidos=1">Docentes excluídos</a></p>
<?php endif;
rodape();
