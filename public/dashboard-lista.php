<?php
// Os docentes por trás de um número do dashboard. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$chave = is_string($_GET['lista'] ?? null) ? $_GET['lista'] : '';
$lista = listas_do_dashboard()[$chave] ?? null;

if ($lista === null) {
    http_response_code(404);
}
$titulo = $lista['titulo'] ?? 'Lista não encontrada';
$docentes = $lista['docentes'] ?? [];
$colunas = $lista['colunas'] ?? [];

$mostrar = fn(array $docente, string $coluna): string => match ($coluna) {
    'data_posse' => date('d/m/Y', strtotime($docente['data_posse'])),
    'dias'       => number_format((int) $docente['dias'], 0, ',', '.'),
    default      => (string) $docente[$coluna],
};

topo_interno($titulo, $usuario, 'dashboard');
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
        <div class="lista conferencia">
            <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><?php foreach ($colunas as $coluna): ?><span><?= COLUNAS[$coluna] ?></span><?php endforeach; ?></div>
            <ul>
<?php foreach ($docentes as $docente): ?>
                <li><a class="linha" href="docente.php?id=<?= (int) $docente['id'] ?>">
                    <strong><?= e($docente['nome_guerra']) ?></strong>
<?php foreach ($colunas as $coluna): $valor = $mostrar($docente, $coluna); ?>
                    <span><?php if ($valor !== ''): ?><b class="so-celular"><?= COLUNAS[$coluna] ?>:</b> <?= e($valor) ?><?php endif; ?></span>
<?php endforeach; ?>
                </a></li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif;
rodape();
