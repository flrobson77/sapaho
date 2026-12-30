<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login();

// Cada docente vê o que mudou na própria ficha; os perfis de gestão, o que mudou em todas
$gestao = e_gestao($usuario);
$alteracoes = buscar_alteracoes($gestao ? null : (int) $usuario['id'], ULTIMAS_ALTERACOES, tem_perfil($usuario, PERFIS_TESTE));

topo_interno('Início', $usuario);
?>
        <h1>Olá, <?= e($usuario['nome']) ?></h1>
        <p>Você entrou como <strong><?= e($usuario['email']) ?></strong>.</p>
        <p>Perfis: <?= e(implode(', ', $usuario['perfis'])) ?>.</p>
        <section class="ficha">
            <h2><?= $gestao ? 'Últimas alterações nos docentes' : 'Últimas alterações na sua ficha' ?></h2>
<?php mostrar_alteracoes($alteracoes, $gestao); ?>
        </section>
<?php
rodape();
