<?php
// Partes de HTML comuns às páginas.

declare(strict_types=1);

/** Escapa um texto para o HTML. Use em todo valor que vier do banco ou do usuário. */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Abre a página. As telas de acesso ganham o painel lateral. */
function topo(string $titulo, bool $telaDeAcesso = true): void
{
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($titulo) ?> | SAPAHO</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
    <script src="assets/js/senha.js" defer></script>
</head>
<body class="<?= $telaDeAcesso ? 'acesso' : 'interna' ?>">
<?php if ($telaDeAcesso): ?>
    <header class="painel">
        <p class="marca">SAPAHO</p>
        <p class="lema">Atribuição de aulas e horários do IFSP Campus Guarulhos</p>
        <img src="assets/img/grade.svg" alt="" width="360" height="300">
    </header>
<?php endif; ?>
    <main>
<?php
}

function rodape(): void
{
    echo "    </main>\n</body>\n</html>\n";
}

/** Mostra uma mensagem acima do formulário; o leitor de tela a anuncia. */
function mensagem(?string $texto, string $tipo = 'erro'): void
{
    if ($texto !== null) {
        echo '<p class="mensagem ' . e($tipo) . '" role="alert">' . e($texto) . "</p>\n";
    }
}

function redirecionar(string $pagina): never
{
    // 303: o navegador busca a próxima página com GET, e recarregar não reenvia o formulário
    header("Location: $pagina", true, 303);
    exit;
}
