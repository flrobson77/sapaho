<?php

declare(strict_types=1);

/**
 * Entrega a página ao navegador e deixa o PHP trabalhando. O envio do e-mail vem depois,
 * para a demora dele não contar a quem pediu se o endereço tem acesso.
 */
function encerrar_resposta(): void
{
    session_write_close();
    if (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    } elseif (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
}

/** Envia o código pelo servidor de e-mail da própria hospedagem. */
function enviar_codigo(array $usuario, string $codigo): void
{
    $remetente = config('email')['remetente'];
    if (!email_valido($remetente)) {
        throw new RuntimeException('O remetente em config/config.php não é um e-mail válido.');
    }

    $texto = "Olá, {$usuario['nome']}.\n\n"
        . "Seu código de acesso ao SAPAHO é: $codigo\n\n"
        . 'Ele vale por ' . CODIGO_MINUTOS . " minutos, na mesma janela do navegador em que foi pedido.\n"
        . "Não repasse o código a ninguém: a equipe do SAPAHO nunca pede esse número.\n\n"
        . "Se você não fez esse pedido, ignore esta mensagem. Sua senha continua a mesma.\n";

    $cabecalhos = [
        'From'                      => "SAPAHO <$remetente>",
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64',
        'Auto-Submitted'            => 'auto-generated',   // evita resposta automática de férias
    ];
    $assunto = mb_encode_mimeheader('Código de acesso ao SAPAHO', 'UTF-8', 'B');

    // -f define o remetente do envelope, que o servidor de destino confere no SPF
    $enviado = mail(
        $usuario['email'],
        $assunto,
        chunk_split(base64_encode($texto)),
        $cabecalhos,
        '-f' . escapeshellarg($remetente)
    );
    if (!$enviado) {
        throw new RuntimeException("O servidor recusou o envio do código ao usuário {$usuario['id']}.");
    }
}
