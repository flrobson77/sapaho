<?php
// Formulário do docente: com ?id= altera, sem ele inclui.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$docente = isset($_GET['id']) ? docente_da_pagina($usuario) : null;
$id = $docente === null ? null : (int) $docente['id'];

$dados = $docente ?? array_map(fn(array $campo): string => $campo['padrao'] ?? '', campos_docente());
$versao = $docente === null ? '' : versao_docente($docente);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = docente_do_formulario();
    $versao = campo('versao');    // a de quando a pessoa abriu o formulário, não a de agora

    $erros = csrf_valido()
        ? problemas_do_docente($dados)
        : ['geral' => 'A página ficou aberta por muito tempo. Confira os dados e salve de novo.'];

    if ($erros === []) {
        $resultado = gravar_docente($id, $dados, $versao, (int) $usuario['id']);
        if (isset($resultado['id'])) {
            $_SESSION['aviso'] = $id === null ? 'Docente incluído.' : 'Alterações salvas.';
            redirecionar('docente.php?id=' . $resultado['id']);
        }
        $erros = $resultado['erros'];
    }
}

$sugestoes = sugestoes_docente();
$titulo = $docente === null ? 'Incluir docente' : 'Alterar ' . $docente['nome_guerra'];
$cancelar = $docente === null ? 'docentes.php' : "docente.php?id=$id";

topo_interno($titulo, $usuario, 'docentes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erros['geral'] ?? ($erros === [] ? null : 'Nada foi gravado. Confira os campos marcados.')); ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
<?php foreach (grupos_docente() as $grupo => $campos): ?>
            <fieldset>
                <legend><?= e($grupo) ?></legend>
<?php foreach ($campos as $nome => $campo) {
    campo_formulario($nome, $campo, (string) $dados[$nome], $erros[$nome] ?? null, $sugestoes[$nome] ?? []);
} ?>
            </fieldset>
<?php endforeach; ?>
            <div class="acoes">
                <button type="submit">Salvar</button>
                <a href="<?= e($cancelar) ?>">Cancelar</a>
            </div>
        </form>
<?php
rodape();
