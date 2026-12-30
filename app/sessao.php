<?php
// Sessão, proteção dos formulários e verificação de quem está conectado.

declare(strict_types=1);

const MINUTOS_PARADO = 60;

// Quem consulta, inclui e altera qualquer docente. Quem é só docente, o usuário comum, vê a própria ficha.
const PERFIS_GESTAO = ['Administrador', 'Desenvolvedor', 'Coordenador', 'Diretor'];

// Quem vê e altera o perfil de usuário dos outros. O Coordenador altera os dados, não os perfis.
const PERFIS_ACESSO = ['Administrador', 'Desenvolvedor', 'Diretor'];

// Quem lê a documentação e o diário do sistema
const PERFIS_DOCUMENTACAO = ['Administrador', 'Desenvolvedor'];

// Quem marca e vê os docentes de teste
const PERFIS_TESTE = ['Administrador', 'Desenvolvedor'];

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
    bd()->prepare('UPDATE usuarios SET ultimo_acesso = NOW() WHERE docente_id = ?')->execute([$usuario['id']]);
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

/** Devolve quem está conectado, com a lista de perfis, ou null. Consulta o banco para que retirar o acesso valha na hora. */
function usuario_atual(): ?array
{
    if (!isset($_SESSION['usuario_id'])) {
        return null;
    }
    $consulta = bd()->prepare(
        'SELECT d.id, d.nome, d.email, u.senha_hash
           FROM usuarios u JOIN docentes d ON d.id = u.docente_id
          WHERE u.docente_id = ? AND u.ativo = 1'
    );
    $consulta->execute([$_SESSION['usuario_id']]);
    $usuario = $consulta->fetch();

    if (!$usuario || !hash_equals($_SESSION['marca'], marca_da_senha((string) $usuario['senha_hash']))) {
        sair();
        return null;
    }
    unset($usuario['senha_hash']);

    $consulta = bd()->prepare('SELECT perfil FROM usuario_perfis WHERE docente_id = ? ORDER BY perfil');
    $consulta->execute([$usuario['id']]);
    $usuario['perfis'] = ['Docente', ...$consulta->fetchAll(PDO::FETCH_COLUMN)];
    return $usuario;
}

/**
 * Use no início de toda página interna. Basta ter um dos perfis informados, como em
 * exigir_login('Coordenador', 'Diretor'). Sem perfil informado, qualquer pessoa conectada entra.
 */
function exigir_login(string ...$perfis): array
{
    $usuario = usuario_atual();
    if ($usuario === null) {
        redirecionar('index.php');
    }
    if ($perfis !== [] && !tem_perfil($usuario, $perfis)) {
        acesso_restrito($usuario);
    }
    return $usuario;
}

function acesso_restrito(array $usuario): never
{
    http_response_code(403);
    topo_interno('Acesso restrito', $usuario);
    echo '<h1>Acesso restrito</h1><p>Seu perfil não tem acesso a esta página.</p>';
    rodape();
    exit;
}

function e_gestao(array $usuario): bool
{
    return tem_perfil($usuario, PERFIS_GESTAO);
}

/** Diz se a pessoa tem pelo menos um dos perfis. */
function tem_perfil(array $usuario, array $perfis): bool
{
    return array_intersect($perfis, $usuario['perfis']) !== [];
}
