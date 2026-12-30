<?php
// Passo 2 de 3: a pessoa digita o código recebido por e-mail.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

if (!isset($_SESSION['codigo_id'])) {
    redirecionar('primeiro-acesso.php');
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = preg_replace('/\D/', '', campo('codigo'));

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta por muito tempo. Envie de novo.';
    } elseif (strlen($codigo) !== 6) {
        $erro = 'O código tem 6 números.';
    } else {
        $usuarioId = conferir_codigo($_SESSION['codigo_id'], $codigo);
        if ($usuarioId !== null) {
            session_regenerate_id(true);
            unset($_SESSION['codigo_id'], $_SESSION['codigo_email']);
            $_SESSION['trocar_senha_de'] = $usuarioId;
            $_SESSION['trocar_senha_ate'] = time() + CODIGO_MINUTOS * 60;
            redirecionar('nova-senha.php');
        }
        $erro = 'Código incorreto ou vencido. Confira o número ou peça outro código.';
    }
}

topo('Código de acesso');
?>
        <h1>Digite o código</h1>
        <p>Se <strong><?= e($_SESSION['codigo_email']) ?></strong> tiver acesso ao SAPAHO, o código chega em
           instantes e vale por <?= CODIGO_MINUTOS ?> minutos.</p>
        <?php mensagem($erro); ?>
        <form method="post">
            <?= campo_csrf() ?>
            <label for="codigo">Código de 6 números</label>
            <input type="text" id="codigo" name="codigo" class="codigo" inputmode="numeric" maxlength="7"
                   pattern="[0-9]{3} ?[0-9]{3}" title="6 números" autocomplete="one-time-code" required autofocus>
            <button type="submit">Continuar</button>
        </form>
        <p class="apoio">Não chegou? Olhe a caixa de spam ou <a href="primeiro-acesso.php">peça outro código</a>.
           São até <?= CODIGOS_POR_HORA ?> por hora.</p>
<?php
rodape();
