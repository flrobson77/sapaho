<?php
// Docentes de uma área do dashboard. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$sigla = is_string($_GET['sigla'] ?? null) ? $_GET['sigla'] : '';
$docentes = docentes_da_area($sigla);

if ($docentes === []) {
    http_response_code(404);
}
$titulo = $docentes === [] ? 'Área sem docentes' : (AREAS[$sigla] ?? $sigla);
topo_interno($titulo, $usuario, 'dashboard');
?>
        <p class="voltar"><a href="dashboard.php#areas">Voltar para o dashboard</a></p>
        <h1><?= e($titulo) ?><?php if ($docentes !== []): ?> <small><?= count($docentes) ?></small><?php endif; ?></h1>
<?php if ($docentes === []): ?>
        <p>Nenhum docente está cadastrado com esta sigla.</p>
<?php else: ?>
        <p>Sigla <?= e($sigla) ?>. Total de aulas: <strong><?= array_sum(array_column($docentes, 'ar')) ?></strong>.</p>
        <div class="lista da-area">
            <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><span>Vínculo</span><span>Status</span><span>Função</span><span>Aulas (AR)</span></div>
            <ul>
<?php foreach ($docentes as $docente): ?>
                <li><a class="linha" href="docente.php?id=<?= (int) $docente['id'] ?>">
                    <strong><?= e($docente['nome_guerra']) ?></strong>
                    <span><?= e($docente['vinculo']) ?></span>
                    <span><?= e($docente['status']) ?></span>
                    <span><?= e($docente['funcao']) ?></span>
                    <span><b class="so-celular">Aulas:</b> <?= (int) $docente['ar'] ?></span>
                </a></li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif;
rodape();
