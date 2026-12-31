<?php
// Inclui um curso ou, com ?id=, altera um existente.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$curso = isset($_GET['id']) ? registro_da_pagina('curso', $usuario) : null;
$id = $curso === null ? null : (int) $curso['id'];

$campos = campos_curso();
$dados = $curso ?? array_map(fn(array $campo): string => '', $campos);
$versao = $curso === null ? '' : versao_dos_campos($campos, $curso);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = campos_do_formulario($campos);
    $versao = campo('versao');    // a de quando a pessoa abriu o formulário, não a de agora
    $erros = csrf_valido()
        ? problemas_dos_campos($campos, $dados)
        : ['geral' => 'A página ficou aberta por muito tempo. Confira os dados e salve de novo.'];

    if ($erros === []) {
        $resultado = gravar_curso($id, $dados, $versao, $usuario);
        if (isset($resultado['id'])) {
            $_SESSION['aviso'] = $id === null ? 'Curso incluído.' : 'Alterações salvas.';
            redirecionar('curso.php?id=' . $resultado['id']);
        }
        $erros = $resultado['erros'];
    }
}

$campos['coordenador_id']['opcoes'] = coordenadores_disponiveis($curso['coordenador_id'] ?? null);
$titulo = $curso === null ? 'Incluir curso' : 'Alterar ' . $curso['descricao'];
$cancelar = $curso === null ? 'cursos.php' : "curso.php?id=$id";

topo_interno($titulo, $usuario, 'cursos');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erros['geral'] ?? ($erros === [] ? null : 'Nada foi gravado. Confira os campos marcados.')); ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
            <fieldset>
                <legend>Dados do curso</legend>
<?php foreach ($campos as $nome => $campo) {
    campo_formulario($nome, $campo, (string) $dados[$nome], $erros[$nome] ?? null, []);
} ?>
            </fieldset>
            <div class="acoes">
                <button type="submit">Salvar</button>
                <a href="<?= e($cancelar) ?>">Cancelar</a>
            </div>
        </form>
<?php
rodape();
