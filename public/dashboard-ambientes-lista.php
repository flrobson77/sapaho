<?php
// Os ambientes por trás de um número do dashboard de ambientes. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$chave = is_string($_GET['lista'] ?? null) ? $_GET['lista'] : '';
$lista = listas_de_ambientes()[$chave] ?? null;

if ($lista === null) {
    http_response_code(404);
}
$titulo = $lista['titulo'] ?? 'Lista não encontrada';
$ambientes = $lista['itens'] ?? [];
$mostrar = fn(array $ambiente, string $coluna): string => (string) $ambiente[$coluna];

topo_interno($titulo, $usuario, 'dashboard-ambientes');
?>
        <p class="voltar"><a href="dashboard-ambientes.php<?= $lista === null ? '' : "#{$lista['ancora']}" ?>">Voltar para o dashboard</a></p>
        <h1><?= e($titulo) ?><?php if ($lista !== null): ?> <small><?= count($ambientes) ?></small><?php endif; ?></h1>
<?php if ($ambientes === []): ?>
        <p>Nenhum ambiente nesta lista.</p>
<?php else: ?>
        <p>Total de lugares: <strong><?= somar_lugares($lista) ?></strong>.</p>
<?php mostrar_conferencia($ambientes, 'codigo', 'ambiente.php', $lista['colunas'], COLUNAS_AMBIENTES, $mostrar); ?>
<?php endif;
rodape();
