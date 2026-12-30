<?php
// Copie este arquivo para config.php, na mesma pasta, e preencha.
// O config.php está no .gitignore: a senha nunca vai para o GitHub.

return [
    'bd' => [
        'servidor' => 'localhost',
        'base'     => 'usuario_sapaho',   // no cPanel, o nome ganha o prefixo da conta
        'usuario'  => 'usuario_sapaho',
        'senha'    => '',
    ],
    'email' => [
        // Quem assina os e-mails com o código de acesso. Use uma conta que exista na hospedagem:
        // um remetente de outro domínio costuma cair no spam ou ser recusado.
        'remetente' => 'sapaho@exemplo.com.br',
        // Opcional: quem recebe os avisos de dado errado na ficha. Sem esta linha, é o remetente.
        // 'divergencias' => 'coordenacao@exemplo.com.br',
    ],
];
