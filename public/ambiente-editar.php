<?php
// Inclui um ambiente ou, com ?id=, altera um existente.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$ambiente = isset($_GET['id']) ? registro_da_pagina('ambiente', $usuario) : null;
$id = $ambiente === null ? null : (int) $ambiente['id'];

$campos = campos_ambiente();
$dados = $ambiente ?? array_map(fn(array $campo): string => '', $campos);
$versao = $ambiente === null ? '' : versao_dos_campos($campos, $ambiente);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = campos_do_formulario($campos);
    $dados['codigo'] = codigo_do_ambiente($dados['codigo']);
    $versao = campo('versao');    // a de quando a pessoa abriu o formulário, não a de agora
    $erros = csrf_valido()
        ? problemas_do_ambiente($dados)
        : ['geral' => 'A página ficou aberta por muito tempo. Confira os dados e salve de novo.'];

    if ($erros === []) {
        $resultado = gravar_registro('ambiente', $id, $campos, $dados, $versao, $usuario, ['codigo' => 'código']);
        if (isset($resultado['id'])) {
            $_SESSION['aviso'] = $id === null ? 'Ambiente incluído.' : 'Alterações salvas.';
            redirecionar('ambiente.php?id=' . $resultado['id']);
        }
        $erros = $resultado['erros'];
    }
}

$titulo = $ambiente === null ? 'Incluir ambiente' : 'Alterar ' . $ambiente['codigo'];
$cancelar = $ambiente === null ? 'ambientes.php' : "ambiente.php?id=$id";

topo_interno($titulo, $usuario, 'ambientes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erros['geral'] ?? ($erros === [] ? null : 'Nada foi gravado. Confira os campos marcados.')); ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
            <fieldset>
                <legend>Dados do ambiente</legend>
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
