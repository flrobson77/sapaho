<?php
// Acesso ao sistema e perfis de usuário de cada docente.

declare(strict_types=1);

/** O que cada perfil pode fazer, como aparece no formulário. */
const DESCRICAO_PERFIS = [
    'Coordenador'   => 'Consulta, inclui e altera docentes. Não altera perfis.',
    'Diretor'       => 'Tudo do Coordenador, e altera perfis.',
    'Administrador' => 'Tudo do Coordenador, e altera perfis.',
    'Desenvolvedor' => 'Tudo do Coordenador, e altera perfis.',
];

/** Campos de acesso, no mesmo formato dos de campos_docente(), para a ficha e o histórico. */
function campos_acesso(): array
{
    return [
        'acesso' => ['rotulo' => 'Acesso ao sistema', 'opcoes' => SIM_NAO],
        'perfis' => ['rotulo' => 'Perfis'],
    ];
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
        // Trava os perfis e confere o autor de novo. Se duas pessoas retirarem o perfil uma da outra ao
        // mesmo tempo, a segunda espera, já não tem o perfil e é recusada: nunca ficam as duas sem ele.
        $consulta = $bd->query('SELECT docente_id, perfil FROM usuario_perfis ORDER BY docente_id, perfil FOR UPDATE');
        $podem = [];
        foreach ($consulta->fetchAll() as $linha) {
            if (in_array($linha['perfil'], PERFIS_ACESSO, true)) {
                $podem[] = (int) $linha['docente_id'];
            }
        }
        if (!in_array($autorId, $podem, true)) {
            $bd->rollBack();
            return 'Seu perfil mudou, e você não pode mais alterar perfis. Nada foi gravado.';
        }

        $atual = buscar_acesso($docenteId);
        if (!hash_equals(versao_acesso($atual), $versao)) {
            $bd->rollBack();
            return 'Outra pessoa alterou este perfil enquanto você editava, e nada foi gravado. Abra a ficha de novo para ver a situação atual.';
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
            $docenteId, $autorId, campos_acesso(),
            valores_acesso($atual), valores_acesso(buscar_acesso($docenteId))
        );
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}
