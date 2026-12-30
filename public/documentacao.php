<?php
// Documentação do sistema: a lista de assuntos ou, com ?pagina=, um deles.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_DOCUMENTACAO);
$textos = listar_textos('documentacao');

if (isset($_GET['pagina'])) {
    // Só vale nome que está na pasta: o endereço nunca vira caminho de arquivo
    $texto = is_string($_GET['pagina']) ? $textos[$_GET['pagina']] ?? null : null;
    if ($texto === null) {
        http_response_code(404);
    }
    $titulo = $texto['titulo'] ?? 'Página não encontrada';
    topo_interno($titulo, $usuario, 'documentacao');
    ?>
        <p class="voltar"><a href="documentacao.php">Voltar para a documentação</a></p>
        <article class="texto">
            <h1><?= e($titulo) ?></h1>
<?php if ($texto !== null): ?>
            <p class="resumo"><?= markdown_linha($texto['resumo']) ?></p>
            <?= markdown($texto['texto']) ?>
<?php endif; ?>
        </article>
<?php
} else {
    topo_interno('Documentação', $usuario, 'documentacao');
    ?>
        <h1>Documentação</h1>
        <p>O que foi implementado no SAPAHO, como funciona e o motivo de cada decisão.</p>
        <ol class="assuntos">
<?php foreach ($textos as $nome => $texto): ?>
            <li><a href="documentacao.php?pagina=<?= e(rawurlencode((string) $nome)) ?>"><?= e($texto['titulo']) ?></a>
                <p><?= markdown_linha($texto['resumo']) ?></p></li>
<?php endforeach; ?>
        </ol>
<?php
}
rodape();
