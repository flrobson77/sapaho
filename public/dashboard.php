<?php
// Dashboard da gestão: quantidade de docentes, titulação, áreas e aulas.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$dados = dados_do_dashboard();

$efetivos = $dados['efetivos'];
$substitutos = $dados['substitutos'];
$docentes = $efetivos + $substitutos;
$atividade = $dados['status']['Ativo'] + $substitutos;
$maxDocentes = max([0, ...array_column($dados['areas'], 'docentes')]);
$maxAulas = max([0, ...array_column($dados['areas'], 'aulas')]);
$posGraduados = $dados['titulacao']['Doutorado']['Efetivo'] + $dados['titulacao']['Mestrado']['Efetivo'];

topo_interno('Dashboard', $usuario, 'dashboard');
?>
        <h1>Dashboard</h1>
        <p class="apoio">Calculado agora, a partir do cadastro de docentes.</p>

        <dl class="numeros">
            <div><dt>Efetivos</dt><dd><?= $efetivos ?></dd></div>
            <div><dt>Substitutos</dt><dd><?= $substitutos ?></dd></div>
            <div><dt>Ativos e substitutos</dt><dd><?= $atividade ?></dd></div>
            <div><dt>Saldo</dt><dd><?= str_replace('-', '−', (string) ($atividade - $efetivos)) ?></dd></div>
            <div><dt>Total de aulas</dt><dd><?= $dados['aulas'] ?></dd></div>
        </dl>
        <p class="apoio">Saldo: ativos e substitutos, menos o total de efetivos. Negativo indica afastados sem substituto.</p>

        <h2 class="secao">Quantidade de docentes</h2>
        <div class="quadros">
            <table class="dados">
                <caption>Status dos efetivos</caption>
                <tr><th scope="col">Status</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach ($dados['status'] as $status => $quantos): ?>
                <tr><th scope="row"><?= e($status) ?></th><td><?= barra($quantos, $efetivos) ?></td><td><?= percentual($quantos, $efetivos) ?></td></tr>
<?php endforeach; ?>
            </table>
            <table class="dados">
                <caption>Efetivos e em estágio probatório</caption>
                <tr><th scope="col">Situação</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach ($dados['situacao'] as $situacao => $quantos): ?>
                <tr><th scope="row"><?= e($situacao) ?></th><td><?= barra($quantos, $efetivos) ?></td><td><?= percentual($quantos, $efetivos) ?></td></tr>
<?php endforeach; ?>
            </table>
        </div>

        <h2 class="secao">Titulação</h2>
        <p><strong><?= percentual($posGraduados, $efetivos) ?></strong> dos efetivos têm mestrado ou doutorado.</p>
        <div class="quadros">
<?php foreach (['Efetivo' => ['Efetivos', $efetivos], 'Substituto' => ['Substitutos', $substitutos]] as $vinculo => [$nome, $total]): ?>
            <table class="dados">
                <caption><?= $nome ?></caption>
                <tr><th scope="col">Titulação</th><th scope="col">Docentes</th><th scope="col">%</th></tr>
<?php foreach ($dados['titulacao'] as $titulacao => $quantos): ?>
                <tr><th scope="row"><?= e($titulacao) ?></th><td><?= barra($quantos[$vinculo], $total) ?></td><td><?= percentual($quantos[$vinculo], $total) ?></td></tr>
<?php endforeach; ?>
            </table>
<?php endforeach; ?>
        </div>

        <h2 class="secao" id="areas">Área de atuação e total de aulas</h2>
        <p>Efetivos e substitutos, pela sigla da área de contratação/atuação. As aulas são a soma do AR: LA menos IA.
            Clique em uma área para ver os docentes dela.</p>
<?php if ($dados['aulas_afastados'] > 0): ?>
        <p>O total inclui <?= $dados['aulas_afastados'] ?> aulas de efetivos com status diferente de Ativo
            (<?= $dados['afastados_com_aulas'] ?> <?= $dados['afastados_com_aulas'] === 1 ? 'docente' : 'docentes' ?>).</p>
<?php endif; ?>
        <table class="dados areas">
            <tr><th scope="col">Área</th><th scope="col">Docentes</th><th scope="col">%</th><th scope="col">Aulas</th></tr>
<?php foreach ($dados['areas'] as $sigla => $area): ?>
            <tr>
                <th scope="row"><a href="dashboard-area.php?sigla=<?= e(rawurlencode((string) $sigla)) ?>"><?= e((string) $sigla) ?><?php if (isset(AREAS[$sigla])): ?> <small><?= e(AREAS[$sigla]) ?></small><?php endif; ?></a></th>
                <td><?= barra($area['docentes'], $maxDocentes) ?></td>
                <td><?= percentual($area['docentes'], $docentes) ?></td>
                <td><?= barra($area['aulas'], $maxAulas) ?></td>
            </tr>
<?php endforeach; ?>
            <tr class="total"><th scope="row">Total</th><td><b><?= $docentes ?></b></td><td></td><td><b><?= $dados['aulas'] ?></b></td></tr>
        </table>
<?php
rodape();
