<?php
// Acesso ao sistema e perfis de usuário de cada docente.

declare(strict_types=1);

/** O que cada perfil pode fazer, como aparece no formulário. */
const DESCRICAO_PERFIS = [
    'Coordenador'   => 'Consulta, inclui e altera docentes e cursos, e vê o dashboard. Não altera perfis nem exclui.',
    'Diretor'       => 'Tudo do Coordenador, e também exclui docentes e cursos e altera perfis.',
    'Administrador' => 'Tudo do Diretor, e também lê a documentação e o diário.',
    'Desenvolvedor' => 'Tudo do Diretor, e também lê a documentação e o diário.',
];

/** Campos de acesso, no mesmo formato dos de campos_docente(), para a ficha e o histórico. */
function campos_acesso(): array
{
    return [
        'acesso' => ['rotulo' => 'Acesso ao sistema', 'opcoes' => SIM_NAO],
        'perfis' => ['rotulo' => 'Perfis'],
    ];
}

/** Como a pessoa nova entra pela primeira vez: valor do formulário => texto do histórico. */
const PRIMEIRO_ACESSO = [
    'codigo' => 'Código por e-mail',
    'senha'  => 'Senha informada no cadastro',
];

/**
 * Cria a conta de um docente recém-incluído, só com o perfil Docente. Chame dentro da transação da
 * inclusão. Sem hash, a pessoa cria a própria senha em "Primeiro acesso", com o código por e-mail.
 */
function criar_conta(int $docenteId, ?string $senhaHash, int $autorId): void
{
    bd()->prepare('INSERT INTO usuarios (docente_id, senha_hash) VALUES (?, ?)')->execute([$docenteId, $senhaHash]);

    // O histórico guarda quem definiu a senha, nunca a senha
    $forma = PRIMEIRO_ACESSO[$senhaHash === null ? 'codigo' : 'senha'];
    registrar_alteracao(
        'docente', $docenteId, $autorId, 'Alteração', campos_acesso() + campo_primeiro_acesso(),
        valores_acesso(['acesso' => false, 'perfis' => ['Docente']]) + ['primeiro_acesso' => null],
        valores_acesso(buscar_acesso($docenteId)) + ['primeiro_acesso' => $forma]
    );
}

/** Aparece só no histórico: a ficha mostra a situação atual, e isto é como ela começou. */
function campo_primeiro_acesso(): array
{
    return ['primeiro_acesso' => ['rotulo' => 'Primeiro acesso']];
}

/** Situação atual: ['acesso' => bool, 'perfis' => ['Docente', ...]]. Sem conta é o mesmo que sem acesso. */
function buscar_acesso(int $docenteId): array
{
    $consulta = bd()->prepare('SELECT ativo FROM usuarios WHERE docente_id = ?');
    $consulta->execute([$docenteId]);
    $acesso = (int) $consulta->fetchColumn() === 1;

    $consulta = bd()->prepare('SELECT perfil FROM usuario_perfis WHERE docente_id = ? ORDER BY perfil');
    $consulta->execute([$docenteId]);
    return ['acesso' => $acesso, 'perfis' => ['Docente', ...$consulta->fetchAll(PDO::FETCH_COLUMN)]];
}

/** A situação em texto, para mostrar, comparar e guardar no histórico. */
function valores_acesso(array $acesso): array
{
    return ['acesso' => $acesso['acesso'] ? '1' : '0', 'perfis' => implode(', ', $acesso['perfis'])];
}

function versao_acesso(array $acesso): string
{
    return hash('sha256', implode('|', valores_acesso($acesso)));
}

/** Lê do formulário o acesso e os perfis, aceitando só os que existem. */
function acesso_do_formulario(): array
{
    $marcados = is_array($_POST['perfis'] ?? null) ? $_POST['perfis'] : [];
    return [
        'acesso' => campo('acesso') === '1',
        'perfis' => array_values(array_filter(
            array_keys(DESCRICAO_PERFIS),
            fn(string $perfil): bool => in_array($perfil, $marcados, true)
        )),
    ];
}

/**
 * Trava os perfis até o fim da transação e confere se o autor ainda pode alterá-los. Se duas pessoas
 * retirarem o perfil uma da outra ao mesmo tempo, a segunda espera, já não o tem e é recusada:
 * nunca ficam as duas sem ele.
 */
function autor_ainda_altera_perfis(int $autorId): bool
{
    $consulta = bd()->query('SELECT docente_id, perfil FROM usuario_perfis ORDER BY docente_id, perfil FOR UPDATE');
    foreach ($consulta->fetchAll() as $linha) {
        if ((int) $linha['docente_id'] === $autorId && in_array($linha['perfil'], PERFIS_ACESSO, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Grava o acesso e os perfis e registra no histórico. Devolve o problema, ou null se gravou.
 * A conta nasce aqui, sem senha: a pessoa a cria em "Primeiro acesso", com o código por e-mail.
 */
function gravar_acesso(int $docenteId, array $novo, string $versao, array $autor): ?string
{
    if (!$novo['acesso'] && $novo['perfis'] !== []) {
        return 'Para ter um perfil, a pessoa precisa de acesso ao sistema. Marque o acesso ou desmarque os perfis.';
    }
    $autorId = (int) $autor['id'];
    if ($docenteId === $autorId && array_intersect(PERFIS_ACESSO, $novo['perfis']) === []) {
        return 'Você não pode retirar de si o último perfil que altera perfis. Peça a outra pessoa com um desses perfis.';
    }

    $bd = bd();
    $bd->beginTransaction();
    try {
        if (!autor_ainda_altera_perfis($autorId)) {
            $bd->rollBack();
            return 'Seu perfil mudou, e você não pode mais alterar perfis. Nada foi gravado.';
        }

        $consulta = $bd->prepare('SELECT excluido_em IS NULL FROM docentes WHERE id = ? FOR UPDATE');
        $consulta->execute([$docenteId]);
        $naLista = (int) $consulta->fetchColumn() === 1;
        $atual = buscar_acesso($docenteId);
        if (!$naLista || !hash_equals(versao_acesso($atual), $versao)) {
            $bd->rollBack();
            return 'Outra pessoa alterou este perfil ou excluiu o docente enquanto você editava, e nada foi gravado. Abra a ficha de novo para ver a situação atual.';
        }

        if ($novo['acesso']) {
            $bd->prepare('INSERT INTO usuarios (docente_id, ativo) VALUES (?, 1) ON DUPLICATE KEY UPDATE ativo = 1')
                ->execute([$docenteId]);
        } else {
            $bd->prepare('UPDATE usuarios SET ativo = 0 WHERE docente_id = ?')->execute([$docenteId]);
        }
        $bd->prepare('DELETE FROM usuario_perfis WHERE docente_id = ?')->execute([$docenteId]);
        $inclui = $bd->prepare('INSERT INTO usuario_perfis (docente_id, perfil) VALUES (?, ?)');
        foreach ($novo['perfis'] as $perfil) {
            $inclui->execute([$docenteId, $perfil]);
        }

        registrar_alteracao(
            'docente', $docenteId, $autorId, 'Alteração', campos_acesso(),
            valores_acesso($atual), valores_acesso(buscar_acesso($docenteId))
        );
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}
