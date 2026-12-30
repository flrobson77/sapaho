<?php
// Passo 1 de 3: a pessoa informa o e-mail e recebe um código. Serve também para quem esqueceu a senha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$erro = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(campo('email'));

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta por muito tempo. Envie de novo.';
    } elseif (!email_valido($email)) {
        $erro = 'Confira o e-mail digitado.';
    } else {
        $novo = criar_codigo($email);

        // Só esta sessão pode usar o código. Sem acesso, o id 0 leva à mesma tela, e nenhum código serve.
        unset($_SESSION['trocar_senha_de'], $_SESSION['trocar_senha_ate']);
        $_SESSION['codigo_id'] = $novo['id'] ?? 0;
        $_SESSION['codigo_email'] = $email;

        header('Location: codigo.php', true, 303);
        encerrar_resposta();
        if ($novo !== null) {
            enviar_codigo($novo['usuario'], $novo['codigo']);
        }
        exit;
    }
}

topo('Primeiro acesso');
?>
        <h1>Primeiro acesso ou nova senha</h1>
        <p>Informe seu e-mail institucional. Você vai receber um código de 6 números para criar a senha.</p>
        <?php mensagem($erro); ?>
        <form method="post">
            <?= campo_csrf() ?>
            <label for="email">E-mail institucional</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="120"
                   autocomplete="username" placeholder="nome@ifsp.edu.br" required autofocus>
            <button type="submit">Enviar código</button>
        </form>
        <p class="apoio"><a href="index.php">Voltar para a entrada</a></p>
<?php
rodape();
