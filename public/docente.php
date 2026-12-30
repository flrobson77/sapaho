<?php
// Ficha do docente, só para leitura. Os perfis de gestão abrem qualquer uma e podem ir para a
// alteração, em docente-editar.php; o docente comum abre apenas a própria.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login();
$gestao = e_gestao($usuario);

// Confere antes de consultar: a resposta não revela nem se a outra ficha existe
if (!$gestao && ($_GET['id'] ?? '') !== (string) $usuario['id']) {
    acesso_restrito($usuario);
}

$docente = docente_da_pagina($usuario);
$alteracoes = buscar_alteracoes((int) $docente['id']);

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

// Calculados pelo banco: aparecem na ficha, mas não no formulário
$calculados = [
    'Vida funcional' => [
        'Dias desde a posse' => $docente['dias'],
        'Situação'           => mb_convert_case($docente['situacao'], MB_CASE_TITLE),
    ],
    'Carga de aulas' => ['AR (aulas reais)' => $docente['ar']],
];

topo_interno($docente['nome_guerra'], $usuario, 'docentes');
?>
<?php if ($gestao): ?>
        <p class="voltar"><a href="docentes.php">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($docente['nome_guerra']) ?></h1>
<?php if ($gestao): ?>
            <a class="botao" href="docente-editar.php?id=<?= (int) $docente['id'] ?>">Alterar dados</a>
<?php endif; ?>
        </div>
<?php if (!$gestao): ?>
        <p>Encontrou algum dado errado? <a href="<?= e(link_divergencia($docente)) ?>">Avise por e-mail</a>
           ou escreva para <?= e(email_divergencias()) ?>.</p>
<?php endif; ?>
<?php foreach (grupos_docente() as $grupo => $campos): ?>
        <section class="ficha">
            <h2><?= e($grupo) ?></h2>
            <dl>
<?php foreach ($campos as $nome => $campo): ?>
                <div><dt><?= e($campo['rotulo']) ?></dt><dd><?= e(mostrar_campo($campo, $docente[$nome])) ?></dd></div>
<?php endforeach; ?>
<?php foreach ($calculados[$grupo] ?? [] as $rotulo => $valor): ?>
                <div><dt><?= e($rotulo) ?></dt><dd><?= e((string) $valor) ?></dd></div>
<?php endforeach; ?>
            </dl>
        </section>
<?php endforeach; ?>
        <section class="ficha">
            <h2>Histórico de alterações</h2>
<?php mostrar_alteracoes($alteracoes, false); ?>
        </section>
<?php
rodape();
