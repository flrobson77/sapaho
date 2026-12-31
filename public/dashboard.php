<?php
// Dashboard de docentes: quantidade de docentes, titulação, áreas e aulas.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$listas = listas_do_dashboard();

$efetivos = contar($listas['efetivos']);
$substitutos = contar($listas['substitutos']);
$emAtividade = contar($listas['em-atividade']);
$docentes = contar($listas['todos']);
$comAulas = $listas['afastados-com-aulas'];
$posGraduados = contar($listas['titulacao-Doutorado-efetivos']) + contar($listas['titulacao-Mestrado-efetivos']);

$siglas = areas_por_aulas($listas);
$areas = array_map(fn(string $sigla): array => $listas["area-$sigla"], $siglas);
$maxDocentes = max([0, ...array_map(contar(...), $areas)]);
$maxAulas = max([0, ...array_map(somar_aulas(...), $areas)]);

/** Linha de tabela com nome, quantidade e percentual, ligada à lista que a confere. */
$linha = function (string $nome, string $chave, int $total) use ($listas): void {
    $lista = $listas[$chave];
    $quantos = contar($lista);
    ?>
                <tr><th scope="row"><?= ligar($chave, $lista, e($nome)) ?></th><td><?= ligar($chave, $lista, barra($quantos, $total), true) ?></td><td><?= percentual($quantos, $total) ?></td></tr>
<?php
};

topo_interno('Dashboard de docentes', $usuario, 'dashboard-docentes');
?>
        <h1 id="totais">Dashboard de docentes</h1>
        <p class="apoio">Calculado agora, a partir do cadastro. Clique em um número ou em um nome para ver os docentes que ele conta.</p>

        <dl class="numeros">
            <div><dt>Efetivos</dt><dd><?= ligar('efetivos', $listas['efetivos'], (string) $efetivos) ?></dd></div>
            <div><dt>Substitutos</dt><dd><?= ligar('substitutos', $listas['substitutos'], (string) $substitutos) ?></dd></div>
            <div><dt>Ativos e substitutos</dt><dd><?= ligar('em-atividade', $listas['em-atividade'], (string) $emAtividade) ?></dd></div>
            <div><dt>Saldo</dt><dd><?= ligar('afastados', $listas['afastados'], str_replace('-', '−', (string) ($emAtividade - $efetivos))) ?></dd></div>
            <div><dt>Total de aulas</dt><dd><?= ligar('todos', $listas['todos'], (string) somar_aulas($listas['todos'])) ?></dd></div>
        </dl>
        <p class="apoio">Saldo: ativos e substitutos, menos o total de efetivos. Negativo indica afastados sem substituto.</p>

        <h2 class="secao" id="quantidade">Quantidade de docentes</h2>
        <div class="quadros">
            <table class="dados">
                <caption>Status dos efetivos</caption>
                <tr><th scope="col">Status</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach (STATUS as $status) { $linha($status, "status-$status", $efetivos); } ?>
            </table>
            <table class="dados">
                <caption>Efetivos e em estágio probatório</caption>
                <tr><th scope="col">Situação</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach (SITUACOES as $situacao) { $linha($situacao, "situacao-$situacao", $efetivos); } ?>
            </table>
        </div>

        <h2 class="secao" id="titulacao">Titulação</h2>
        <p><strong><?= percentual($posGraduados, $efetivos) ?></strong> dos efetivos têm mestrado ou doutorado.</p>
        <div class="quadros">
<?php foreach (['efetivos' => ['Efetivos', $efetivos], 'substitutos' => ['Substitutos', $substitutos]] as $vinculo => [$nome, $total]): ?>
            <table class="dados">
                <caption><?= $nome ?></caption>
                <tr><th scope="col">Titulação</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach (TITULACOES as $titulacao) { $linha($titulacao, "titulacao-$titulacao-$vinculo", $total); } ?>
            </table>
<?php endforeach; ?>
        </div>

        <h2 class="secao" id="areas">Área de atuação e total de aulas</h2>
        <p>Efetivos e substitutos, pela sigla da área de contratação/atuação. As aulas são a soma do AR: LA menos IA.</p>
<?php if (contar($comAulas) > 0): ?>
        <p>O total inclui <?= ligar('afastados-com-aulas', $comAulas, somar_aulas($comAulas) . ' aulas de ' . contar($comAulas)
            . (contar($comAulas) === 1 ? ' efetivo afastado' : ' efetivos afastados')) ?>, isto é, com status diferente de Ativo.</p>
<?php endif; ?>
        <table class="dados areas">
            <tr><th scope="col">Área</th><th scope="col">Docentes</th><th scope="col">%</th><th scope="col">Aulas</th></tr>
<?php foreach ($siglas as $sigla): $chave = "area-$sigla"; $area = $listas[$chave]; ?>
            <tr>
                <th scope="row"><?= ligar($chave, $area, e($sigla) . (isset(AREAS[$sigla]) ? ' <small>' . e(AREAS[$sigla]) . '</small>' : '')) ?></th>
                <td><?= ligar($chave, $area, barra(contar($area), $maxDocentes), true) ?></td>
                <td><?= percentual(contar($area), $docentes) ?></td>
                <td><?= ligar($chave, $area, barra(somar_aulas($area), $maxAulas), true) ?></td>
            </tr>
<?php endforeach; ?>
            <tr class="total"><th scope="row">Total</th><td><?= ligar('todos', $listas['todos'], (string) $docentes) ?></td><td></td><td><?= ligar('todos', $listas['todos'], (string) somar_aulas($listas['todos'])) ?></td></tr>
        </table>
<?php
rodape();
