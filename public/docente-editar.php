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

// O link "Incluir docente de teste" da lista já traz a opção marcada
$marcaTeste = tem_perfil($usuario, PERFIS_TESTE);
if ($docente === null && $marcaTeste && ($_GET['teste'] ?? '') === '1') {
    $dados['teste'] = '1';
}

// Dar acesso é de quem altera perfis: o Coordenador inclui o docente, mas sem conta
$criaConta = $docente === null && tem_perfil($usuario, PERFIS_ACESSO);
$primeiroAcesso = 'codigo';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = docente_do_formulario();
    if (!$marcaTeste) {
        $dados['teste'] = (string) ($docente['teste'] ?? '0');    // ignora o que vier do navegador
    }
    $versao = campo('versao');    // a de quando a pessoa abriu o formulário, não a de agora

    $erros = csrf_valido()
        ? problemas_do_docente($dados)
        : ['geral' => 'A página ficou aberta por muito tempo. Confira os dados e salve de novo.'];

    $conta = null;
    if ($criaConta) {
        $primeiroAcesso = campo('primeiro_acesso');
        if (!isset(PRIMEIRO_ACESSO[$primeiroAcesso])) {
            $primeiroAcesso = 'codigo';
            $erros['primeiro_acesso'] = 'Escolha uma das opções.';
        } elseif ($primeiroAcesso === 'senha') {
            $problema = problema_da_senha(campo('senha'), campo('repetida'));
            if ($problema !== null) {
                $erros['senha'] = $problema;
            }
        }
        if ($erros === []) {
            $conta = ['senha_hash' => $primeiroAcesso === 'senha'
                ? password_hash(campo('senha'), PASSWORD_BCRYPT, OPCOES_HASH) : null];
        }
    }

    if ($erros === []) {
        $resultado = gravar_docente($id, $dados, $versao, $usuario, $conta);
        if (isset($resultado['id'])) {
            $_SESSION['aviso'] = match (true) {
                $id !== null                => 'Alterações salvas.',
                $conta === null             => 'Docente incluído, ainda sem acesso ao sistema.',
                $primeiroAcesso === 'senha' => 'Docente incluído. A pessoa já pode entrar com a senha informada.',
                default                     => "Docente incluído. Para entrar, a pessoa usa \"Primeiro acesso\" e recebe o código em {$dados['email']}.",
            };
            redirecionar('docente.php?id=' . $resultado['id']);
        }
        $erros = $resultado['erros'];
    }
}

$sugestoes = sugestoes_docente();
$titulares = titulares_disponiveis($id, $docente['titular_id'] ?? null, $marcaTeste);
$titulo = $docente === null ? 'Incluir docente' : 'Alterar ' . $docente['nome_guerra'];
$cancelar = $docente === null ? 'docentes.php' : "docente.php?id=$id";

topo_interno($titulo, $usuario, 'docentes');
?>
        <h1><?= e($titulo) ?></h1>
        <?php mensagem($erros['geral'] ?? ($erros === [] ? null : 'Nada foi gravado. Confira os campos marcados.')); ?>
        <form method="post" class="formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="versao" value="<?= e($versao) ?>">
<?php foreach (grupos_docente() as $grupo => $campos):
    if ($grupo === 'Teste' && !$marcaTeste) {
        continue;
    }
    if (isset($campos['titular_id'])) {
        $campos['titular_id']['opcoes'] = $titulares;
    } ?>
            <fieldset<?= $grupo === 'Substituição' ? ' class="so-substituto"' : '' ?>>
                <legend><?= e($grupo) ?></legend>
<?php foreach ($campos as $nome => $campo) {
    campo_formulario($nome, $campo, (string) $dados[$nome], $erros[$nome] ?? null, $sugestoes[$nome] ?? []);
} ?>
            </fieldset>
<?php endforeach; ?>
<?php if ($criaConta): ?>
            <fieldset class="uma-coluna primeiro-acesso">
                <legend>Primeiro acesso</legend>
<?php if (isset($erros['primeiro_acesso'])): ?>
                <p class="erro-campo"><?= e($erros['primeiro_acesso']) ?></p>
<?php endif; ?>
                <label class="opcao"><input type="radio" name="primeiro_acesso" value="codigo"<?= $primeiroAcesso === 'codigo' ? ' checked' : '' ?>>
                    Enviar código por e-mail
                    <small>A pessoa abre "Primeiro acesso", recebe o código no e-mail da ficha e cria a própria senha.</small></label>
                <label class="opcao"><input type="radio" name="primeiro_acesso" value="senha"<?= $primeiroAcesso === 'senha' ? ' checked' : '' ?>>
                    Informar uma senha agora
                    <small>Você define a senha e a entrega à pessoa, que pode trocá-la em "Esqueci a senha".</small></label>
                <div class="senha-manual">
                    <div class="campo">
                        <label for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" autocomplete="new-password"
                               aria-describedby="senha-ajuda<?= isset($erros['senha']) ? ' senha-erro' : '' ?>"<?= isset($erros['senha']) ? ' aria-invalid="true"' : '' ?>>
<?php if (isset($erros['senha'])): ?>
                        <p class="erro-campo" id="senha-erro"><?= e($erros['senha']) ?></p>
<?php endif; ?>
                        <p class="ajuda" id="senha-ajuda">Pelo menos <?= SENHA_MINIMO ?> caracteres. Uma frase curta serve.</p>
                    </div>
                    <div class="campo">
                        <label for="repetida">Repita a senha</label>
                        <input type="password" id="repetida" name="repetida" autocomplete="new-password">
                    </div>
                </div>
            </fieldset>
            <script src="<?= e(recurso('assets/js/senha.js')) ?>" defer></script>
<?php endif; ?>
            <div class="acoes">
                <button type="submit">Salvar</button>
                <a href="<?= e($cancelar) ?>">Cancelar</a>
            </div>
        </form>
<?php
rodape();
