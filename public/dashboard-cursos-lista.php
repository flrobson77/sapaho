<?php
// Os cursos por trás de um número do dashboard de cursos. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$chave = is_string($_GET['lista'] ?? null) ? $_GET['lista'] : '';
$lista = listas_de_cursos()[$chave] ?? null;

if ($lista === null) {
    http_response_code(404);
}
$titulo = $lista['titulo'] ?? 'Lista não encontrada';
$cursos = $lista['itens'] ?? [];
$colunas = $lista['colunas'] ?? [];
$mostrar = fn(array $curso, string $coluna): string => $coluna === 'periodo_oferta'
    ? str_replace(',', ', ', (string) $curso[$coluna])
    : (string) $curso[$coluna];

topo_interno($titulo, $usuario, 'dashboard-cursos');
?>
        <p class="voltar"><a href="dashboard-cursos.php<?= $lista === null ? '' : "#{$lista['ancora']}" ?>">Voltar para o dashboard</a></p>
        <h1><?= e($titulo) ?><?php if ($lista !== null): ?> <small><?= count($cursos) ?></small><?php endif; ?></h1>
<?php if ($cursos === []): ?>
        <p>Nenhum curso nesta lista.</p>
<?php else: ?>
<?php if (in_array('vagas_ano', $colunas, true)): ?>
        <p>Total de vagas por ano: <strong class="total-vagas"><?= somar_vagas($lista) ?></strong>. Na oferta semestral, as vagas de cada seleção contam duas vezes.</p>
<?php endif; ?>
<?php mostrar_conferencia($cursos, 'descricao', 'curso.php', $colunas, COLUNAS_CURSOS, $mostrar); ?>
<?php endif;
rodape();
