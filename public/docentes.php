<?php
// Lista de docentes. Cada linha abre a ficha.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_login(...PERFIS_GESTAO);
$docentes = listar_docentes();

topo_interno('Docentes', $usuario, 'docentes');
?>
        <div class="titulo">
            <h1>Docentes <small><?= count($docentes) ?></small></h1>
            <a class="botao" href="docente-editar.php">Incluir docente</a>
        </div>
<?php if ($docentes === []): ?>
        <p>Nenhum docente cadastrado.</p>
<?php else: ?>
        <div class="lista-cabecalho" aria-hidden="true"><span>Nome de guerra</span><span>Função</span><span>E-mail</span></div>
        <ul class="lista">
<?php foreach ($docentes as $docente): ?>
            <li><a href="docente.php?id=<?= (int) $docente['id'] ?>">
                <strong><?= e($docente['nome_guerra']) ?></strong>
                <span><?= e($docente['funcao'] ?? 'Sem função') ?></span>
                <span class="email"><?= e($docente['email']) ?></span>
            </a></li>
<?php endforeach; ?>
        </ul>
<?php endif;
rodape();
