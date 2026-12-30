<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

if (usuario_atual() !== null) {
    redirecionar('painel.php');
}

$email = '';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(campo('email'));

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta por muito tempo. Digite a senha de novo.';
    } else {
        $usuario = autenticar($email, campo('senha'), $_SERVER['REMOTE_ADDR']);
        if (is_array($usuario)) {
            entrar($usuario);
            redirecionar('painel.php');
        }
        // A mesma mensagem para e-mail sem acesso e senha errada: não revela quem tem conta
        $erro = $usuario === false
            ? 'Foram muitas tentativas. Aguarde ' . JANELA_MINUTOS . ' minutos e tente de novo.'
            : 'E-mail ou senha não conferem.';
    }
}

topo('Entrar');
?>
        <h1>Entrar</h1>
        <?php mensagem($erro); ?>
        <form method="post">
            <?= campo_csrf() ?>
            <label for="email">E-mail institucional</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="120"
                   autocomplete="username" placeholder="nome@ifsp.edu.br" required <?= $email === '' ? 'autofocus' : '' ?>>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" autocomplete="current-password" required
                   <?= $email !== '' ? 'autofocus' : '' ?>>

            <button type="submit">Entrar</button>
        </form>
        <p class="apoio"><a href="primeiro-acesso.php">Primeiro acesso ou esqueci a senha</a></p>
<?php
rodape();
