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

$docente = docente_da_pagina($usuario, tem_perfil($usuario, PERFIS_ACESSO));
$excluido = $docente['excluido_em'] !== null;
$acesso = tem_perfil($usuario, PERFIS_ACESSO) ? buscar_acesso((int) $docente['id']) : null;
$alteracoes = buscar_alteracoes('docente', (int) $docente['id']);

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

// Calculados pelo banco: aparecem na ficha, mas não no formulário
$calculados = [
    'Vida funcional' => [
        'Dias desde a posse' => mostrar_dias((int) $docente['dias']),
        'Situação'           => mb_convert_case($docente['situacao'], MB_CASE_TITLE),
    ],
    'Substituição' => [
        'Próxima renovação' => mostrar_prazo($docente['renovacao']),
        'Limite de 2 anos'  => mostrar_prazo($docente['limite_contrato']),
    ],
    'Carga de aulas' => ['AR (aulas reais)' => $docente['ar']],
];
$substituto = substituto_de((int) $docente['id']);
if ($substituto !== null) {
    $calculados['Vida funcional']['Substituto'] = $substituto['nome_guerra'];
}
$coordena = cursos_coordenados((int) $docente['id']);
if ($coordena !== []) {
    $calculados['Vida funcional']['Coordena'] = implode('; ', $coordena);
}

topo_interno($docente['nome_guerra'], $usuario, 'docentes');
?>
<?php if ($gestao): ?>
        <p class="voltar"><a href="docentes.php<?= $excluido ? '?excluidos=1' : '' ?>">Voltar para a lista</a></p>
<?php endif; ?>
        <?php mensagem($aviso, 'certo'); ?>
        <div class="titulo">
            <h1><?= e($docente['nome_guerra']) ?></h1>
<?php if ($excluido): ?>
            <a class="botao" href="docente-exclusao.php?id=<?= (int) $docente['id'] ?>">Restaurar</a>
<?php elseif ($gestao): ?>
            <div class="acoes">
<?php if ($acesso !== null): ?>
                <a href="docente-perfil.php?id=<?= (int) $docente['id'] ?>">Alterar perfil</a>
<?php endif; ?>
                <a class="botao" href="docente-editar.php?id=<?= (int) $docente['id'] ?>">Alterar dados</a>
            </div>
<?php endif; ?>
        </div>
<?php if ($excluido): ?>
        <p>Docente excluído em <?= e(date('d/m/Y \à\s H:i', strtotime($docente['excluido_em']))) ?>. A ficha está guardada só para consulta.</p>
<?php endif; ?>
<?php if (!$gestao): ?>
        <p>Encontrou algum dado errado? <a href="<?= e(link_divergencia($docente)) ?>">Avise por e-mail</a>
           ou escreva para <?= e(email_divergencias()) ?>.</p>
<?php endif; ?>
<?php foreach (grupos_docente() as $grupo => $campos):
    if (($grupo === 'Substituição' && $docente['vinculo'] !== 'Substituto')
        || ($grupo === 'Teste' && !tem_perfil($usuario, PERFIS_TESTE))) {
        continue;
    } ?>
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
<?php if ($acesso !== null): ?>
        <section class="ficha">
            <h2>Perfil de usuário</h2>
            <dl>
<?php foreach (campos_acesso() as $nome => $campo): ?>
                <div><dt><?= e($campo['rotulo']) ?></dt><dd><?= e(mostrar_campo($campo, valores_acesso($acesso)[$nome])) ?></dd></div>
<?php endforeach; ?>
            </dl>
        </section>
<?php endif; ?>
        <section class="ficha">
            <h2>Histórico de alterações</h2>
<?php mostrar_alteracoes($alteracoes, false); ?>
        </section>
<?php
rodape();
