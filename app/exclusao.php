<?php
// Exclusão e restauração de docentes. A linha nunca sai do banco: excluido_em diz se está na lista.

declare(strict_types=1);

/** Exclui: tira da lista, encerra o acesso e retira os perfis. Devolve o problema, ou null se excluiu. */
function excluir_docente(int $docenteId, array $autor): ?string
{
    if ($docenteId === (int) $autor['id']) {
        return 'Você não pode excluir a si mesmo. Peça a outra pessoa com perfil de Diretor, Administrador ou Desenvolvedor.';
    }
    return mudar_exclusao($docenteId, $autor, true);
}

/** Devolve o docente à lista. O acesso não volta sozinho: é dado de novo em "Alterar perfil". */
function restaurar_docente(int $docenteId, array $autor): ?string
{
    return mudar_exclusao($docenteId, $autor, false);
}

function mudar_exclusao(int $docenteId, array $autor, bool $excluir): ?string
{
    $bd = bd();
    $bd->beginTransaction();
    try {
        // Mesma trava de gravar_acesso(): duas pessoas não conseguem excluir uma à outra
        if (!autor_ainda_altera_perfis((int) $autor['id'])) {
            $bd->rollBack();
            return 'Seu perfil mudou, e você não pode mais fazer isso. Nada foi gravado.';
        }

        if (!$excluir && ($outro = substituto_no_lugar_de($docenteId)) !== null) {
            $bd->rollBack();
            return "O titular desta pessoa já tem outro substituto: $outro. Encerre antes esse vínculo.";
        }

        $antes = valores_acesso(buscar_acesso($docenteId));
        $marca = $bd->prepare(
            $excluir ? 'UPDATE docentes SET excluido_em = NOW() WHERE id = ? AND excluido_em IS NULL'
                     : 'UPDATE docentes SET excluido_em = NULL WHERE id = ? AND excluido_em IS NOT NULL'
        );
        $marca->execute([$docenteId]);
        if ($marca->rowCount() !== 1) {
            $bd->rollBack();
            return 'Outra pessoa já fez isso. Volte para a lista para ver a situação atual.';
        }

        if ($excluir) {
            $bd->prepare('UPDATE usuarios SET ativo = 0 WHERE docente_id = ?')->execute([$docenteId]);
            $bd->prepare('DELETE FROM usuario_perfis WHERE docente_id = ?')->execute([$docenteId]);
        }
        registrar_alteracao(
            'docente', $docenteId, (int) $autor['id'], $excluir ? 'Exclusão' : 'Restauração',
            campos_acesso(), $antes, valores_acesso(buscar_acesso($docenteId))
        );
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}
