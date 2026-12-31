<?php
// Horário das aulas do curso ?id=, um grupo de campos para cada período da oferta.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$curso = registro_da_pagina('curso', $usuario);
$id = (int) $curso['id'];
$periodos = periodos_do_curso($curso);

$campos = campos_dos_horarios($periodos);
$dados = dados_dos_horarios($periodos, buscar_horarios($id));
$versao = versao_dos_campos($campos, $dados);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $periodos !== []) {
    $dados = campos_do_formulario($campos);
    $versao = campo('versao');    // a de quando a pessoa abriu o formulário, não a de agora
    $erros = csrf_valido()
        ? problemas_dos_horarios($periodos, $dados)
        : ['geral' => 'A página ficou aberta por muito tempo. Confira os dados e salve de novo.'];

    if ($erros === []) {
        $problema = gravar_horarios($id, $dados, $versao, $usuario);
        if ($problema === null) {
            $_SESSION['aviso'] = 'Horário salvo.';
            redirecionar("curso.php?id=$id#horario");
        }
        $erros = ['geral' => $problema];
    }
}

$titulo = 'Horário das aulas: ' . $curso['descricao'];
topo_interno($titulo, $usuario, 'cursos');
?>
        <h1><?= e($titulo) ?></h1>
<?php if ($periodos === []): ?>
        <p>O curso ainda não tem período da oferta. <a href="curso-editar.php?id=<?= $id ?>">Informe o período</a> antes do horário.</p>
<?php else: ?>
        <?php mensagem($erros['geral'] ?? ($erros === [] ? null : 'Nada foi gravado. Confira os campos marcados.')); ?>
<?php if (aula_agendada($curso)): ?>
        <p>Curso EAD: informe os dias e horários em que o docente pode agendar as aulas.</p>
<?php endif; ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
<?php foreach ($periodos as $periodo): ?>
            <fieldset>
                <legend><?= e($periodo) ?></legend>
<?php foreach (campos_dos_horarios([$periodo]) as $nome => $campo) {
    campo_formulario($nome, $campo, (string) $dados[$nome], $erros[$nome] ?? null, []);
} ?>
            </fieldset>
<?php endforeach; ?>
            <div class="acoes">
                <button type="submit">Salvar</button>
                <a href="curso.php?id=<?= $id ?>">Cancelar</a>
            </div>
        </form>
<?php endif;
rodape();
