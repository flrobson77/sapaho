<?php
// Ficha do curso, só para leitura.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$curso = registro_da_pagina('curso', $usuario, tem_perfil($usuario, PERFIS_ACESSO));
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
        <section class="ficha" id="horario">
            <h2>Horário das aulas</h2>
<?php $horarios = buscar_horarios($id); ?>
<?php if (aula_agendada($curso)): ?>
            <p>Curso EAD: o docente agenda as aulas nos dias e horários abaixo.</p>
<?php endif; ?>
            <div class="quadros">
<?php foreach (periodos_do_curso($curso) as $periodo): $horario = $horarios[$periodo] ?? null; ?>
                <div>
                    <h3><?= e($periodo) ?></h3>
<?php if ($horario === null): ?>
                    <p>Horário ainda não informado.</p>
<?php else: ?>
                    <p><?= e(mostrar_campo(campos_do_periodo($periodo)['dias_semana'], $horario['dias_semana'])) ?>.
                        <?= aula_agendada($curso) ? 'Até ' : '' ?><?= (int) $horario['aulas_dia'] === 1 ? '1 aula' : (int) $horario['aulas_dia'] . ' aulas' ?> por dia, <?= aulas_por_semana($horario) ?> por semana.</p>
                    <p>Aula de <?= e(mostrar_campo(campos_do_periodo($periodo)['duracao_aula'], $horario['duracao_aula'])) ?>.<?=
                        $horario['duracao_aula'] === '50+10' ? ' A grade abaixo conta os 50 minutos em sala.' : '' ?></p>
<?php foreach (turnos_do_horario($horario) as [$turno, $doTurno]): ?>
                    <table class="dados">
<?php if ($turno !== null): ?>
                        <caption><?= e($turno) ?></caption>
<?php endif; ?>
<?php foreach (aulas_do_dia($doTurno) as [$nome, $inicio, $fim]): ?>
                        <tr<?= $nome === 'Intervalo' ? ' class="intervalo"' : '' ?>><th scope="row"><?= $nome ?></th><td><?= $inicio ?> às <?= $fim ?></td></tr>
<?php endforeach; ?>
                    </table>
<?php endforeach; ?>
<?php endif; ?>
                </div>
<?php endforeach; ?>
            </div>
<?php if (!$excluido): ?>
            <p><a href="curso-horario.php?id=<?= $id ?>"><?= $horarios === [] ? 'Informar horário' : 'Alterar horário' ?></a></p>
<?php endif; ?>
        </section>
        <section class="ficha">
            <h2>Histórico de alterações</h2>
<?php mostrar_alteracoes(buscar_alteracoes('curso', $id), false); ?>
        </section>
<?php
rodape();
