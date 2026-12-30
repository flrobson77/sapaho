<?php
// Ficha do docente, só para leitura. A alteração fica em docente-editar.php.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$docente = docente_da_pagina($usuario);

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
        <p class="voltar"><a href="docentes.php">Voltar para a lista</a></p>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($docente['nome_guerra']) ?></h1>
            <a class="botao" href="docente-editar.php?id=<?= (int) $docente['id'] ?>">Alterar dados</a>
        </div>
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
<?php endforeach;
rodape();
