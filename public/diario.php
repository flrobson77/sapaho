<?php
// Diário do desenvolvimento: um texto por dia, do mais novo para o mais antigo.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_DOCUMENTACAO);
$dias = array_reverse(listar_textos('diario'), true);
$hoje = date('Y-m-d');

topo_interno('Diário', $usuario, 'diario');
?>
        <h1>Diário</h1>
        <p>O que foi feito no SAPAHO em cada dia.</p>
<?php foreach ($dias as $data => $dia): ?>
        <article class="texto dia">
            <h2 class="data"><?= $data === $hoje ? 'Hoje, ' : '' ?><?= e($dia['titulo']) ?></h2>
            <p class="resumo"><?= markdown_linha($dia['resumo']) ?></p>
            <?= markdown($dia['texto']) ?>
        </article>
<?php endforeach;
rodape();
