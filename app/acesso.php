<?php
// Regras de senha, de código por e-mail e de limite de tentativas.

declare(strict_types=1);

const JANELA_MINUTOS      = 15;
const FALHAS_EMAIL_IP     = 5;    // mesma pessoa, mesmo lugar
const FALHAS_EMAIL        = 30;   // mesma conta, atacada de vários endereços
const FALHAS_IP           = 50;   // folgado: o campus inteiro pode sair pelo mesmo IP
const CODIGO_MINUTOS      = 15;
const CODIGO_TENTATIVAS   = 5;
const CODIGOS_POR_HORA    = 3;
const CODIGOS_POR_DIA     = 10;
const SENHA_MINIMO        = 12;
const SENHA_MAXIMO_BYTES  = 72;   // o bcrypt ignora o que passa disso
const OPCOES_HASH         = ['cost' => 12];

// Hash de uma senha descartada. Conferir contra ele quando o e-mail não existe faz a resposta
// levar o mesmo tempo, e o tempo deixa de contar quais e-mails têm acesso.
const HASH_FALSO = '$2y$12$mIzJuJ72DirmzbofXHDHrO4OrULhZRRcrgpNK3vv19ak1M6/sT7c.';

function email_valido(string $email): bool
{
    return strlen($email) <= 120 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function buscar_usuario(string $email): ?array
{
    $consulta = bd()->prepare(
        'SELECT d.id, d.nome, d.email, u.senha_hash
           FROM usuarios u JOIN docentes d ON d.id = u.docente_id
          WHERE d.email = ? AND u.ativo = 1'
    );
    $consulta->execute([$email]);
    return $consulta->fetch() ?: null;
}

/** Confere e-mail e senha. Devolve o usuário, null se não conferem ou false se há tentativas demais. */
function autenticar(string $email, string $senha, string $ip): array|null|false
{
    if (!email_valido($email)) {
        return null;
    }

    // Registra antes de conferir: pedidos simultâneos já entram na conta
    $bd = bd();
    $bd->exec('DELETE FROM tentativas_login WHERE criado_em < NOW() - INTERVAL 1 DAY');
    $bd->prepare('INSERT INTO tentativas_login (email, ip, criado_em) VALUES (?, ?, NOW())')->execute([$email, $ip]);
    $tentativa = $bd->lastInsertId();

    if (tentativas_demais($email, $ip)) {
        // A tentativa barrada não conta, senão insistir adiaria a liberação
        $bd->prepare('DELETE FROM tentativas_login WHERE id = ?')->execute([$tentativa]);
        return false;
    }

    $usuario = buscar_usuario($email);
    $confere = password_verify($senha, $usuario['senha_hash'] ?? HASH_FALSO);
    if (!$confere || $usuario === null || $usuario['senha_hash'] === null) {
        return null;
    }

    $bd->prepare('DELETE FROM tentativas_login WHERE id = ? OR (email = ? AND ip = ?)')
        ->execute([$tentativa, $email, $ip]);
    return $usuario;
}

function tentativas_demais(string $email, string $ip): bool
{
    $consulta = bd()->prepare(
        'SELECT COALESCE(SUM(email = ? AND ip = ?), 0) AS email_ip,
                COALESCE(SUM(email = ?), 0) AS email,
                COALESCE(SUM(ip = ?), 0) AS ip
           FROM tentativas_login
          WHERE (email = ? OR ip = ?) AND criado_em > NOW() - INTERVAL ' . JANELA_MINUTOS . ' MINUTE'
    );
    $consulta->execute([$email, $ip, $email, $ip, $email, $ip]);
    $falhas = $consulta->fetch();

    return $falhas['email_ip'] > FALHAS_EMAIL_IP
        || $falhas['email'] > FALHAS_EMAIL
        || $falhas['ip'] > FALHAS_IP;
}

/**
 * Cria um código para o e-mail, se ele tiver acesso e não passou do limite de pedidos.
 * Devolve ['id', 'codigo', 'usuario'] ou null. Quem chama deve responder igual nos dois casos.
 */
function criar_codigo(string $email): ?array
{
    $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    // São só um milhão de códigos: um hash rápido seria revertido na hora por quem copiasse a tabela.
    // Calculado também para e-mail sem acesso, para a resposta levar o mesmo tempo.
    $hash = password_hash($codigo, PASSWORD_BCRYPT, OPCOES_HASH);

    $usuario = email_valido($email) ? buscar_usuario($email) : null;
    if ($usuario === null) {
        return null;
    }

    $bd = bd();
    $bd->beginTransaction();
    // A trava na linha do usuário faz pedidos simultâneos passarem um de cada vez pela contagem
    $bd->prepare('SELECT docente_id FROM usuarios WHERE docente_id = ? FOR UPDATE')->execute([$usuario['id']]);
    $bd->prepare('DELETE FROM codigos_acesso WHERE docente_id = ? AND criado_em < NOW() - INTERVAL 1 DAY')
        ->execute([$usuario['id']]);
    $consulta = $bd->prepare(
        'SELECT COUNT(*) AS dia, COALESCE(SUM(criado_em > NOW() - INTERVAL 1 HOUR), 0) AS hora
           FROM codigos_acesso WHERE docente_id = ?'
    );
    $consulta->execute([$usuario['id']]);
    $pedidos = $consulta->fetch();

    if ($pedidos['hora'] >= CODIGOS_POR_HORA || $pedidos['dia'] >= CODIGOS_POR_DIA) {
        $bd->commit();
        error_log("SAPAHO: limite de códigos atingido para o usuário {$usuario['id']}");
        return null;
    }

    $bd->prepare(
        'INSERT INTO codigos_acesso (docente_id, codigo_hash, criado_em, expira_em)
         VALUES (?, ?, NOW(), NOW() + INTERVAL ' . CODIGO_MINUTOS . ' MINUTE)'
    )->execute([$usuario['id'], $hash]);
    $id = (int) $bd->lastInsertId();
    $bd->commit();

    return ['id' => $id, 'codigo' => $codigo, 'usuario' => $usuario];
}

/** Confere o código. Devolve o id do usuário ou null. Cada código vale uma vez. */
function conferir_codigo(int $id, string $codigo): ?int
{
    // Conta a tentativa em uma só instrução: nem pedidos simultâneos passam do limite
    $conta = bd()->prepare(
        'UPDATE codigos_acesso SET tentativas = tentativas + 1
          WHERE id = ? AND tentativas < ' . CODIGO_TENTATIVAS . ' AND usado_em IS NULL AND expira_em > NOW()'
    );
    $conta->execute([$id]);
    $valido = $conta->rowCount() === 1;

    $consulta = bd()->prepare('SELECT docente_id, codigo_hash FROM codigos_acesso WHERE id = ?');
    $consulta->execute([$id]);
    $linha = $consulta->fetch();

    if (!password_verify($codigo, $linha['codigo_hash'] ?? HASH_FALSO) || !$valido) {
        return null;
    }
    $usa = bd()->prepare('UPDATE codigos_acesso SET usado_em = NOW() WHERE id = ? AND usado_em IS NULL');
    $usa->execute([$id]);
    return $usa->rowCount() === 1 ? (int) $linha['docente_id'] : null;
}

/** Devolve o problema da senha, ou null se ela serve. Tamanho protege mais do que exigir símbolos. */
function problema_da_senha(string $senha, string $repetida): ?string
{
    return match (true) {
        mb_strlen($senha) < SENHA_MINIMO         => 'Use pelo menos ' . SENHA_MINIMO . ' caracteres.',
        strlen($senha) > SENHA_MAXIMO_BYTES      => 'Senha longa demais. Use até ' . SENHA_MAXIMO_BYTES . ' caracteres, menos se houver acentos.',
        str_contains($senha, "\0")               => 'A senha tem um caractere que não é aceito.',
        count(array_unique(mb_str_split($senha))) < 5 => 'Use uma senha com caracteres mais variados.',
        $senha !== $repetida                     => 'As duas senhas estão diferentes. Digite de novo.',
        default                                  => null,
    };
}

/** Grava a senha, cancela os códigos pendentes e devolve o usuário, ou null se o acesso foi retirado. */
function gravar_senha(int $usuarioId, string $senha): ?array
{
    $bd = bd();
    $bd->prepare('UPDATE usuarios SET senha_hash = ? WHERE docente_id = ? AND ativo = 1')
        ->execute([password_hash($senha, PASSWORD_BCRYPT, OPCOES_HASH), $usuarioId]);
    $bd->prepare('UPDATE codigos_acesso SET usado_em = NOW() WHERE docente_id = ? AND usado_em IS NULL')
        ->execute([$usuarioId]);

    $consulta = $bd->prepare('SELECT docente_id AS id, senha_hash FROM usuarios WHERE docente_id = ? AND ativo = 1');
    $consulta->execute([$usuarioId]);
    return $consulta->fetch() ?: null;
}
