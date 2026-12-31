<?php
// Partes de HTML comuns às páginas.

declare(strict_types=1);

/** Escapa um texto para o HTML. Use em todo valor que vier do banco ou do usuário. */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Início comum a todas as páginas, até a abertura do body. */
function cabeca(string $titulo, string $classe, string $script): void
{
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($titulo) ?> | SAPAHO</title>
    <link rel="stylesheet" href="<?= e(recurso('assets/css/estilo.css')) ?>">
    <script src="<?= e(recurso($script)) ?>" defer></script>
</head>
<body class="<?= e($classe) ?>">
<?php
}

/** Endereço de um arquivo com a data dele: depois de um git pull, o navegador não usa a cópia antiga. */
function recurso(string $caminho): string
{
    return $caminho . '?v=' . filemtime(__DIR__ . '/../public/' . $caminho);
}

/** Abre uma tela de acesso (login, código, senha), com o painel verde ao lado. */
function topo(string $titulo): void
{
    cabeca($titulo, 'acesso', 'assets/js/senha.js');
    ?>
    <header class="painel">
        <p class="marca">SAPAHO</p>
        <p class="lema">Atribuição de aulas e horários do IFSP Campus Guarulhos</p>
        <img src="assets/img/grade.svg" alt="" width="360" height="300">
    </header>
    <main>
<?php
}

/**
 * Itens do menu para esta pessoa: chave => [rótulo, página], ou [rótulo, itens do submenu]. Esconder o item é só conforto;
 * quem protege a página é o exigir_login() no início dela.
 */
function itens_do_menu(array $usuario): array
{
    $itens = [
        'docentes' => ['Docente', e_gestao($usuario) ? 'docentes.php' : 'docente.php?id=' . $usuario['id']],
    ];
    if (e_gestao($usuario)) {
        $itens['cursos'] = ['Cursos', 'cursos.php'];
        $itens['ambientes'] = ['Salas e laboratórios', 'ambientes.php'];
        $itens['dashboard'] = ['Dashboard', [
            'dashboard-docentes'  => ['Docentes', 'dashboard.php'],
            'dashboard-cursos'    => ['Cursos', 'dashboard-cursos.php'],
            'dashboard-ambientes' => ['Ambientes', 'dashboard-ambientes.php'],
        ]];
    }
    if (tem_perfil($usuario, PERFIS_DOCUMENTACAO)) {
        $itens['documentacao'] = ['Documentação', 'documentacao.php'];
        $itens['diario'] = ['Diário', 'diario.php'];
    }
    return $itens;
}

/** Abre uma página interna. $item é a chave do menu a destacar. */
function topo_interno(string $titulo, array $usuario, string $item = ''): void
{
    $itens = itens_do_menu($usuario);
    $fechado = ($_COOKIE['menu'] ?? '') === 'fechado';
    $classe = 'interna com-menu' . ($fechado ? ' menu-fechado' : '');
    cabeca($titulo, $classe, 'assets/js/menu.js');
    ?>
    <header class="barra">
        <button type="button" class="sanduiche" aria-label="Menu" aria-controls="menu"
                aria-expanded="<?= $fechado ? 'false' : 'true' ?>"><span></span></button>
        <a class="marca" href="painel.php">SAPAHO</a>
        <form method="post" action="sair.php">
            <?= campo_csrf() ?>
            <button type="submit" class="discreto">Sair</button>
        </form>
    </header>
    <nav id="menu" class="menu" aria-label="Principal">
<?php foreach ($itens as $chave => [$rotulo, $destino]): ?>
<?php if (is_array($destino)): ?>
        <div class="submenu" role="group" aria-labelledby="menu-<?= e($chave) ?>">
            <span id="menu-<?= e($chave) ?>"><?= e($rotulo) ?></span>
<?php foreach ($destino as $subchave => [$subrotulo, $pagina]) { link_do_menu($subrotulo, $pagina, $subchave === $item); } ?>
        </div>
<?php else: link_do_menu($rotulo, $destino, $chave === $item); endif; ?>
<?php endforeach; ?>
    </nav>
    <main>
<?php
}

function link_do_menu(string $rotulo, string $pagina, bool $atual): void
{
    echo '        <a href="' . e($pagina) . '"' . ($atual ? ' class="atual" aria-current="page"' : '') . '>' . e($rotulo) . "</a>\n";
}

function rodape(): void
{
    echo "    </main>\n</body>\n</html>\n";
}

/** Mostra uma mensagem acima do formulário; o leitor de tela a anuncia. */
function mensagem(?string $texto, string $tipo = 'erro'): void
{
    if ($texto !== null) {
        echo '<p class="mensagem ' . e($tipo) . '" role="alert">' . e($texto) . "</p>\n";
    }
}

/** Um campo de formulário com rótulo, ajuda e erro ligados a ele para o leitor de tela. */
function campo_formulario(string $nome, array $campo, string $valor, ?string $erro, array $sugestoes): void
{
    $varias = isset($campo['varias']);
    $descricao = trim((isset($campo['ajuda']) ? "$nome-ajuda " : '') . ($erro !== null ? "$nome-erro" : ''));
    $atributos = 'id="' . e($nome) . '" name="' . e($nome) . '"'
        . (isset($campo['opcional']) || $varias ? '' : ' required')
        . ($descricao !== '' ? ' aria-describedby="' . e($descricao) . '"' : '')
        . ($erro !== null ? ' aria-invalid="true"' : '');
    ?>
                <div class="campo">
<?php if ($varias): ?>
                    <span class="rotulo" id="<?= e($nome) ?>-rotulo"><?= e($campo['rotulo']) ?></span>
                    <div class="varias" id="<?= e($nome) ?>" role="group" aria-labelledby="<?= e($nome) ?>-rotulo"<?=
                        $descricao !== '' ? ' aria-describedby="' . e($descricao) . '"' : '' ?>>
<?php foreach ($campo['opcoes'] as $opcao => $rotulo): ?>
                        <label class="opcao"><input type="checkbox" name="<?= e($nome) ?>[]" value="<?= e((string) $opcao) ?>"<?=
                            in_array((string) $opcao, explode(',', $valor), true) ? ' checked' : '' ?>> <?= e($rotulo) ?></label>
<?php endforeach; ?>
                    </div>
<?php else: ?>
                    <label for="<?= e($nome) ?>"><?= e($campo['rotulo']) ?></label>
<?php endif; ?>
<?php if ($varias): ?>
<?php elseif (isset($campo['opcoes'])): ?>
                    <select <?= $atributos ?>>
<?php if (isset($campo['vazio']) || !isset($campo['opcoes'][$valor])): ?>
                        <option value=""><?= e($campo['vazio'] ?? 'Escolha') ?></option>
<?php endif; ?>
<?php foreach ($campo['opcoes'] as $opcao => $rotulo): ?>
                        <option value="<?= e((string) $opcao) ?>"<?= (string) $opcao === $valor ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach; ?>
                    </select>
<?php else: ?>
                    <input type="<?= e($campo['tipo'] ?? 'text') ?>" <?= $atributos ?> value="<?= e($valor) ?>" autocomplete="off"<?php
                        if (isset($campo['max'])) {
                            echo ' maxlength="' . (int) $campo['max'] . '"';
                        }
                        if (($campo['tipo'] ?? '') === 'number') {
                            echo ' min="' . (int) ($campo['minimo'] ?? 0) . '" max="' . (int) $campo['maximo'] . '"';
                        }
                        if ($sugestoes !== []) {
                            echo ' list="' . e($nome) . '-lista"';
                        }
                    ?>>
<?php if ($sugestoes !== []): ?>
                    <datalist id="<?= e($nome) ?>-lista">
<?php foreach ($sugestoes as $sugestao): ?>
                        <option value="<?= e($sugestao) ?>"></option>
<?php endforeach; ?>
                    </datalist>
<?php endif; ?>
<?php endif; ?>
<?php if ($erro !== null): ?>
                    <p class="erro-campo" id="<?= e($nome) ?>-erro"><?= e($erro) ?></p>
<?php endif; ?>
<?php if (isset($campo['ajuda'])): ?>
                    <p class="ajuda" id="<?= e($nome) ?>-ajuda"><?= e($campo['ajuda']) ?></p>
<?php endif; ?>
                </div>
<?php
}

function redirecionar(string $pagina): never
{
    // 303: o navegador busca a próxima página com GET, e recarregar não reenvia o formulário
    header("Location: $pagina", true, 303);
    exit;
}
