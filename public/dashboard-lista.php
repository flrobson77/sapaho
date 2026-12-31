<?php
// Os docentes por trás de um número do dashboard de docentes. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$chave = is_string($_GET['lista'] ?? null) ? $_GET['lista'] : '';
$lista = listas_do_dashboard()[$chave] ?? null;

if ($lista === null) {
    http_response_code(404);
}
$titulo = $lista['titulo'] ?? 'Lista não encontrada';
$docentes = $lista['itens'] ?? [];
$colunas = $lista['colunas'] ?? [];

$mostrar = fn(array $docente, string $coluna): string => match ($coluna) {
    'data_posse' => date('d/m/Y', strtotime($docente['data_posse'])),
    'dias'       => mostrar_dias((int) $docente['dias']),
    default      => (string) $docente[$coluna],
};

topo_interno($titulo, $usuario, 'dashboard-docentes');
?>
        <p class="voltar"><a href="dashboard.php<?= $lista === null ? '' : "#{$lista['ancora']}" ?>">Voltar para o dashboard</a></p>
        <h1><?= e($titulo) ?><?php if ($lista !== null): ?> <small><?= count($docentes) ?></small><?php endif; ?></h1>
<?php if ($docentes === []): ?>
        <p>Nenhum docente nesta lista.</p>
<?php else: ?>
<?php if (in_array('substituto', $colunas, true)): $cobertos = count(array_filter(array_column($docentes, 'substituto'))); ?>
        <p>Com substituto: <strong><?= $cobertos ?></strong>. Sem substituto: <strong><?= count($docentes) - $cobertos ?></strong>.</p>
<?php endif; ?>
<?php if (in_array('ar', $colunas, true)): ?>
        <p>Total de aulas: <strong class="aulas"><?= somar_aulas($lista) ?></strong>.</p>
<?php endif; ?>
<?php if (in_array('dias', $colunas, true)): ?>
        <p>O estágio probatório termina quando a pessoa passa de 1.096 dias desde a posse.</p>
<?php endif; ?>
<?php mostrar_conferencia($docentes, 'nome_guerra', 'docente.php', $colunas, COLUNAS, $mostrar); ?>
<?php endif;
rodape();
