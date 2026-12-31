<?php
// Dashboard de cursos: a referência da lei de criação, as vagas e a oferta.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$listas = listas_de_cursos();

$cursos = contar($listas['todos']);
$ofertados = contar($listas['ofertados']);
$vagas = somar_vagas($listas['ofertados']);
$incompletos = $listas['incompletos'];

/** Linha com nome, vagas por ano e percentual das vagas, ligada à lista que a confere. A barra cheia vale $maximo. */
$linhaDeVagas = function (string $nome, string $chave, int $maximo) use ($listas, $vagas): void {
    $lista = $listas[$chave];
    $soma = somar_vagas($lista);
    ?>
                <tr><th scope="row"><?= ligar($chave, $lista, e($nome)) ?></th><td><?= ligar($chave, $lista, barra($soma, $maximo), true) ?></td><td><?= percentual($soma, $vagas) ?></td></tr>
<?php
};
/** Linha com nome e quantidade de cursos. */
$linhaDeCursos = function (string $nome, string $chave, int $total) use ($listas): void {
    $lista = $listas[$chave];
    ?>
                <tr><th scope="row"><?= ligar($chave, $lista, e($nome)) ?></th><td><?= ligar($chave, $lista, barra(contar($lista), $total), true) ?></td><td><?= percentual(contar($lista), $total) ?></td></tr>
<?php
};

topo_interno('Dashboard de cursos', $usuario, 'dashboard-cursos');
?>
        <h1 id="totais">Dashboard de cursos</h1>
        <p class="apoio">Calculado agora, a partir do cadastro. Clique em um número ou em um nome para ver os cursos que ele conta.</p>

        <dl class="numeros">
            <div><dt>Cursos</dt><dd><?= ligar('todos', $listas['todos'], (string) $cursos) ?></dd></div>
            <div><dt>Com oferta ativa</dt><dd><?= ligar('ofertados', $listas['ofertados'], (string) $ofertados) ?></dd></div>
            <div><dt>Vagas por ano</dt><dd><?= ligar('ofertados', $listas['ofertados'], (string) $vagas) ?></dd></div>
            <div><dt>Sem coordenador</dt><dd><?= ligar('sem-coordenador', $listas['sem-coordenador'], (string) contar($listas['sem-coordenador'])) ?></dd></div>
            <div><dt>Sem horário</dt><dd><?= ligar('sem-horario', $listas['sem-horario'], (string) contar($listas['sem-horario'])) ?></dd></div>
        </dl>
        <p class="apoio">Vagas por ano: só cursos com oferta ativa. Na oferta semestral, as vagas de cada processo seletivo contam duas vezes.</p>
<?php if (contar($incompletos) > 0): ?>
        <p class="mensagem erro"><?= ligar('incompletos', $incompletos, contar($incompletos) === 1 ? '1 curso está' : contar($incompletos) . ' cursos estão') ?>
            fora das vagas abaixo, por falta de dados no cadastro.</p>
<?php endif; ?>

<?php if ($vagas === 0): ?>
        <p>Os gráficos de vagas aparecem quando houver curso com oferta ativa e vagas informadas.</p>
<?php else: ?>
        <h2 class="secao" id="lei">Lei de criação: distribuição das vagas</h2>
        <p>A Lei 11.892/2008, art. 8º, pede no mínimo 50% das vagas para a educação básica e 20% para as licenciaturas. Sobram até 30% para os outros cursos. O traço em cada barra marca essa referência.</p>
        <table class="dados vagas lei">
            <tr><th scope="col">Tipo de curso</th><th scope="col">Parte das vagas</th><th scope="col">Referência</th><th scope="col">Situação</th></tr>
<?php foreach (TIPOS_CURSO as $tipo):
    $chave = "tipo-$tipo";
    $lista = $listas[$chave];
    $soma = somar_vagas($lista);
    $minimo = MINIMOS_LEGAIS[$tipo] ?? null;
    $referencia = $minimo ?? 100 - array_sum(MINIMOS_LEGAIS);
    $faltam = $minimo === null ? 0 : vagas_que_faltam($soma, $vagas, $minimo);
    $acima = $minimo === null && $soma * 100 > $referencia * $vagas;
    ?>
            <tr>
                <th scope="row"><?= ligar($chave, $lista, e($tipo)) ?></th>
                <td><?= ligar($chave, $lista, barra_com_referencia($soma, $vagas, $referencia), true) ?></td>
                <td><?= ($minimo === null ? 'até ' : 'mínimo ') . $referencia ?>%</td>
                <td><?php if ($faltam > 0): ?><strong class="alerta"><?= $faltam === 1 ? 'Falta 1 vaga' : "Faltam $faltam vagas" ?></strong><?php
                    elseif ($acima): ?><strong class="alerta">Acima</strong><?php
                    else: ?>Atende<?php endif; ?></td>
            </tr>
<?php endforeach; ?>
        </table>
        <p class="apoio">Faltam: vagas novas por ano naquele tipo, se as dos outros não mudarem. A lei mede o Instituto inteiro, em aluno-equivalente. Aqui a conta é só do campus e em vagas, e serve de apoio à decisão.</p>

<?php foreach (['tipo' => ['Vagas por tipo de curso', 'Tipo de curso', TIPOS_CURSO], 'modalidade' => ['Vagas por modalidade', 'Modalidade', MODALIDADES_ENSINO]] as $prefixo => [$titulo, $coluna, $nomes]): ?>
        <h2 class="secao" id="vagas-<?= $prefixo ?>"><?= $titulo ?></h2>
        <table class="dados vagas">
            <tr><th scope="col"><?= $coluna ?></th><th scope="col">Vagas por ano</th><th scope="col">%</th></tr>
<?php
    $maximo = max(array_map(fn(string $nome): int => somar_vagas($listas["$prefixo-$nome"]), $nomes));
    foreach ($nomes as $nome) { $linhaDeVagas($nome, "$prefixo-$nome", $maximo); }
?>
        </table>
<?php endforeach; ?>

        <h2 class="secao" id="cursos">Vagas por curso</h2>
        <table class="dados areas">
            <tr><th scope="col">Curso</th><th scope="col">Vagas por ano</th><th scope="col">%</th></tr>
<?php
    $porVagas = $listas['ofertados']['itens'];
    usort($porVagas, fn(array $a, array $b): int => $b['vagas_ano'] <=> $a['vagas_ano']);    // empate segue a ordem alfabética
    foreach ($porVagas as $curso): ?>
            <tr><th scope="row"><a href="curso.php?id=<?= (int) $curso['id'] ?>"><?= e($curso['descricao']) ?></a></th><td><?= barra($curso['vagas_ano'], $porVagas[0]['vagas_ano']) ?></td><td><?= percentual($curso['vagas_ano'], $vagas) ?></td></tr>
<?php endforeach; ?>
        </table>
<?php endif; ?>

<?php if ($cursos > 0): ?>
        <h2 class="secao" id="oferta">Como os cursos são ofertados</h2>
        <div class="quadros">
            <table class="dados">
                <caption>Situação da oferta</caption>
                <tr><th scope="col">Situação</th><th scope="col">Cursos</th><th scope="col">%</th></tr>
<?php foreach (SITUACOES_OFERTA as $situacao) { $linhaDeCursos($situacao, "situacao-$situacao", $cursos); } ?>
            </table>
            <table class="dados">
                <caption>Período, nos cursos com oferta ativa</caption>
                <tr><th scope="col">Período</th><th scope="col">Cursos</th><th scope="col">%</th></tr>
<?php foreach (PERIODOS_OFERTA as $periodo) { $linhaDeCursos($periodo, "periodo-$periodo", $ofertados); } ?>
            </table>
            <table class="dados">
                <caption>Natureza de participação</caption>
                <tr><th scope="col">Natureza</th><th scope="col">Vagas por ano</th><th scope="col">%</th></tr>
<?php foreach (NATUREZAS_PARTICIPACAO as $natureza) { $linhaDeVagas($natureza, "natureza-$natureza", $vagas); } ?>
            </table>
        </div>
        <p class="apoio">O curso com mais de um período conta em cada um deles, e por isso a soma pode passar de 100%.</p>
<?php endif;
rodape();
