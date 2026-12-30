<?php
// Sessão, proteção dos formulários e verificação de quem está conectado.

declare(strict_types=1);

const MINUTOS_PARADO = 60;

function iniciar_sessao(): void
{
    session_name('sapaho');
    session_set_cookie_params([
        'lifetime' => 0,                        // some ao fechar o navegador
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,                     // o JavaScript não lê o cookie
        'samesite' => 'Lax',                    // outro site não envia formulário com ele
    ]);
    ini_set('session.use_strict_mode', '1');    // recusa identificador que o servidor não criou
    ini_set('session.gc_maxlifetime', (string) (MINUTOS_PARADO * 60));
    session_start();

    if (time() - ($_SESSION['visto_em'] ?? time()) > MINUTOS_PARADO * 60) {
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION['visto_em'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Campo oculto que prova que o formulário saiu deste site (proteção contra CSRF). */
function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_valido(): bool
{
    return hash_equals($_SESSION['csrf'], campo('csrf'));
}

/** Lê um campo do formulário. Um campo enviado como lista vira texto vazio. */
function campo(string $nome): string
{
    $valor = $_POST[$nome] ?? '';
    return is_string($valor) ? $valor : '';
}

function entrar(array $usuario): void
{
    // Identificador novo a cada login: um que tenha vazado antes deixa de valer
    session_regenerate_id(true);
    $_SESSION = [
        'visto_em'   => time(),
        'csrf'       => bin2hex(random_bytes(32)),
        'usuario_id' => (int) $usuario['id'],
        'marca'      => marca_da_senha($usuario['senha_hash']),
    ];
    bd()->prepare('UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?')->execute([$usuario['id']]);
}

function sair(): void
{
    session_unset();
    session_regenerate_id(true);
}

/** Muda quando a senha muda, o que derruba as sessões abertas com a senha antiga. */
function marca_da_senha(string $senhaHash): string
{
    return hash('sha256', $senhaHash);
}

/** Devolve quem está conectado, ou null. Consulta o banco para que retirar o acesso valha na hora. */
function usuario_atual(): ?array
{
    if (!isset($_SESSION['usuario_id'])) {
        return null;
    }
    $consulta = bd()->prepare(
        'SELECT id, docente_id, nome, email, perfil, senha_hash FROM usuarios WHERE id = ? AND ativo = 1'
    );
    $consulta->execute([$_SESSION['usuario_id']]);
    $usuario = $consulta->fetch();

    if (!$usuario || !hash_equals($_SESSION['marca'], marca_da_senha((string) $usuario['senha_hash']))) {
        sair();
        return null;
    }
    unset($usuario['senha_hash']);
    return $usuario;
}

/** Use no início de toda página interna. Sem perfil informado, qualquer pessoa conectada entra. */
function exigir_login(string ...$perfis): array
{
    $usuario = usuario_atual();
    if ($usuario === null) {
        redirecionar('index.php');
    }
    if ($perfis !== [] && !in_array($usuario['perfil'], $perfis, true)) {
        http_response_code(403);
        topo('Acesso restrito', false);
        echo '<h1>Acesso restrito</h1><p>Seu perfil não tem acesso a esta página.</p>';
        rodape();
        exit;
    }
    return $usuario;
}
