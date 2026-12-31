<?php
// Dashboard de ambientes: a ocupação máxima em um período, por grupo, tipo de laboratório e prédio.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$listas = listas_de_ambientes();
$ocupacao = $listas['ocupacao'];
$fora = $listas['fora'];

/** Tabela com uma linha por lista, cada uma ligada aos ambientes que ela conta. A maior barra é a da maior soma. */
$tabela = function (string $coluna, array $chaves) use ($listas): void {
    $maximo = max(array_map(fn(string $chave): int => somar_lugares($listas[$chave]), $chaves));
    ?>
        <table class="dados vagas espacos">
            <tr><th scope="col"><?= $coluna ?></th><th scope="col">Lugares</th><th scope="col">Ambientes</th></tr>
<?php foreach ($chaves as $chave): $lista = $listas[$chave]; ?>
            <tr><th scope="row"><?= ligar($chave, $lista, e($lista['titulo'])) ?></th><td><?= ligar($chave, $lista, barra(somar_lugares($lista), $maximo), true) ?></td><td><?= contar($lista) ?></td></tr>
<?php endforeach; ?>
        </table>
<?php
};
$chaves = fn(string $prefixo): array => array_values(array_filter(array_keys($listas), fn(string $chave): bool => str_starts_with($chave, $prefixo)));

topo_interno('Dashboard de ambientes', $usuario, 'dashboard-ambientes');
?>
        <h1 id="totais">Dashboard de ambientes</h1>
        <p class="apoio">Calculado agora, a partir do cadastro. Clique em um número ou em um nome para ver os ambientes que ele conta.</p>

        <dl class="numeros">
            <div><dt>Ocupação máxima em um período</dt><dd><?= ligar('ocupacao', $ocupacao, (string) somar_lugares($ocupacao)) ?></dd></div>
<?php foreach (GRUPOS_DA_OCUPACAO as $grupo): $lista = $listas["grupo-$grupo"]; ?>
            <div><dt><?= $grupo ?></dt><dd><?= ligar("grupo-$grupo", $lista, (string) contar($lista)) ?></dd></div>
<?php endforeach; ?>
        </dl>
        <p class="apoio">Ocupação máxima: quantos estudantes cabem ao mesmo tempo, com todas as salas de aula, laboratórios, oficinas e auditórios cheios.</p>
<?php if (contar($fora) > 0): ?>
        <p class="apoio">Fora da conta: <?= ligar('fora', $fora, contar($fora) === 1 ? '1 ambiente' : contar($fora) . ' ambientes') ?>, entre quadra, biblioteca e refeitório.</p>
<?php endif; ?>

<?php if (contar($ocupacao) === 0): ?>
        <p>Os gráficos aparecem quando houver sala de aula, laboratório ou auditório cadastrado.</p>
<?php else: ?>
        <h2 class="secao" id="grupos">Lugares por grupo</h2>
<?php $tabela('Grupo', $chaves('grupo-')); ?>
<?php
    $tipos = $chaves('tipo-');
    if ($tipos !== []):
        usort($tipos, fn(string $a, string $b): int => somar_lugares($listas[$b]) <=> somar_lugares($listas[$a]));
?>

        <h2 class="secao" id="laboratorios">Lugares por tipo de laboratório</h2>
<?php $tabela('Tipo', $tipos); ?>
<?php endif; ?>

        <h2 class="secao" id="predios">Lugares por prédio</h2>
<?php $tabela('Prédio', $chaves('predio-')); ?>
<?php endif;
rodape();
