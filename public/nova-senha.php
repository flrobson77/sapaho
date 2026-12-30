<?php
// Passo 3 de 3: com o código conferido, a pessoa cria a senha e já entra.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

if (!isset($_SESSION['trocar_senha_de']) || time() > $_SESSION['trocar_senha_ate']) {
    unset($_SESSION['trocar_senha_de'], $_SESSION['trocar_senha_ate']);
    redirecionar('primeiro-acesso.php');
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha = campo('senha');

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta por muito tempo. Digite de novo.';
    } else {
        $erro = problema_da_senha($senha, campo('repetida'));
    }

    if ($erro === null) {
        $usuario = gravar_senha($_SESSION['trocar_senha_de'], $senha);
        unset($_SESSION['trocar_senha_de'], $_SESSION['trocar_senha_ate']);
        if ($usuario === null) {
            redirecionar('index.php');
        }
        entrar($usuario);
        redirecionar('painel.php');
    }
}

topo('Criar senha');
?>
        <h1>Crie sua senha</h1>
        <p>Use pelo menos <?= SENHA_MINIMO ?> caracteres. Uma frase curta é fácil de lembrar e difícil de adivinhar.</p>
        <?php mensagem($erro); ?>
        <form method="post">
            <?= campo_csrf() ?>
            <label for="senha">Nova senha</label>
            <input type="password" id="senha" name="senha" minlength="<?= SENHA_MINIMO ?>"
                   autocomplete="new-password" required autofocus>
            <label for="repetida">Repita a senha</label>
            <input type="password" id="repetida" name="repetida" autocomplete="new-password" required>
            <button type="submit">Salvar e entrar</button>
        </form>
<?php
rodape();
