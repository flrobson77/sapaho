<?php
// Acesso e perfis de usuário de um docente.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_ACESSO);
$docente = docente_da_pagina($usuario);
$id = (int) $docente['id'];

$acesso = buscar_acesso($id);
$versao = versao_acesso($acesso);
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acesso = acesso_do_formulario();
    $versao = campo('versao');
    $erro = csrf_valido()
        ? gravar_acesso($id, $acesso, $versao, $usuario)
        : 'A página ficou aberta por muito tempo. Confira e salve de novo.';

    if ($erro === null) {
        $_SESSION['aviso'] = 'Perfil salvo.';
        redirecionar("docente.php?id=$id");
    }
}

$titulo = 'Perfil de ' . $docente['nome_guerra'];
topo_interno($titulo, $usuario, 'docentes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erro); ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
            <fieldset class="uma-coluna">
                <legend>Acesso</legend>
                <label class="opcao"><input type="checkbox" name="acesso" value="1"<?= $acesso['acesso'] ? ' checked' : '' ?>>
                    Pode entrar no SAPAHO
                    <small>Na primeira vez, a pessoa usa "Primeiro acesso" e recebe um código em <?= e($docente['email']) ?>.</small></label>
            </fieldset>
            <fieldset class="uma-coluna">
                <legend>Perfis além de Docente</legend>
<?php foreach (DESCRICAO_PERFIS as $perfil => $descricao): ?>
                <label class="opcao"><input type="checkbox" name="perfis[]" value="<?= e($perfil) ?>"<?= in_array($perfil, $acesso['perfis'], true) ? ' checked' : '' ?>>
                    <?= e($perfil) ?>
                    <small><?= e($descricao) ?></small></label>
<?php endforeach; ?>
                <p class="ajuda">Sem nenhum marcado, a pessoa é usuário comum: vê só a própria ficha.</p>
            </fieldset>
            <div class="acoes">
                <button type="submit">Salvar</button>
                <a href="docente.php?id=<?= $id ?>">Cancelar</a>
            </div>
        </form>
<?php
rodape();
