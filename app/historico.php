<?php
// Histórico de alterações dos docentes: gravação, consulta e exibição.

declare(strict_types=1);

const ULTIMAS_ALTERACOES = 10;    // quantas a página inicial mostra

/**
 * Registra a gravação. Chame dentro da mesma transação que mudou o docente: assim ou as duas
 * coisas ficam gravadas, ou nenhuma. $campos diz o que comparar.
 * Uma alteração que não mudou nada não é registrada; na inclusão, $antes é null e só a ação fica.
 */
function registrar_alteracao(int $docenteId, int $autorId, string $acao, array $campos, ?array $antes, array $depois): void
{
    $mudancas = [];
    foreach ($antes === null ? [] : array_keys($campos) as $campo) {
        if ((string) $antes[$campo] !== (string) $depois[$campo]) {
            $mudancas[$campo] = [$antes[$campo], $depois[$campo]];
        }
    }
    if ($acao === 'Alteração' && $mudancas === []) {
        return;
    }

    $bd = bd();
    $bd->prepare('INSERT INTO alteracoes_docente (docente_id, autor_id, acao, criado_em) VALUES (?, ?, ?, NOW())')
        ->execute([$docenteId, $autorId, $acao]);
    $alteracaoId = $bd->lastInsertId();

    $grava = $bd->prepare('INSERT INTO alteracao_campos (alteracao_id, campo, anterior, novo) VALUES (?, ?, ?, ?)');
    foreach ($mudancas as $campo => [$anterior, $novo]) {
        $grava->execute([$alteracaoId, $campo, $anterior, $novo]);
    }
}

/** Alterações da mais nova para a mais antiga, cada uma com seus campos. Sem $docenteId, as de todos, com ou sem os de teste. */
function buscar_alteracoes(?int $docenteId, ?int $limite = null, bool $comTeste = false): array
{
    $consulta = bd()->prepare(
        'SELECT a.id, a.docente_id, a.acao, a.criado_em, d.nome_guerra AS docente, d.excluido_em, q.nome_guerra AS autor
           FROM alteracoes_docente a
           JOIN docentes d ON d.id = a.docente_id
           JOIN docentes q ON q.id = a.autor_id'
        . ($docenteId !== null ? ' WHERE a.docente_id = ?' : ($comTeste ? '' : ' WHERE d.teste = 0'))
        . ' ORDER BY a.id DESC'
        . ($limite === null ? '' : " LIMIT $limite")    // inteiro garantido pelo tipo do parâmetro
    );
    $consulta->execute($docenteId === null ? [] : [$docenteId]);

    $alteracoes = [];
    foreach ($consulta->fetchAll() as $linha) {
        $alteracoes[$linha['id']] = $linha + ['campos' => []];
    }
    if ($alteracoes !== []) {
        // Uma consulta para todos os campos, em vez de uma por alteração
        $consulta = bd()->prepare(
            'SELECT alteracao_id, campo, anterior, novo FROM alteracao_campos
              WHERE alteracao_id IN (' . implode(', ', array_fill(0, count($alteracoes), '?')) . ')'
        );
        $consulta->execute(array_keys($alteracoes));
        foreach ($consulta->fetchAll() as $linha) {
            $alteracoes[$linha['alteracao_id']]['campos'][$linha['campo']] = $linha;
        }
    }
    return $alteracoes;
}

/** Mostra a lista de alterações. $comDocente diz de quem é cada ficha, quando a lista é de vários. */
function mostrar_alteracoes(array $alteracoes, bool $comDocente): void
{
    if ($alteracoes === []) {
        echo "        <p>Nenhuma alteração registrada até agora.</p>\n";
        return;
    }
    echo "        <ol class=\"historico\">\n";
    foreach ($alteracoes as $alteracao) {
        $quando = date('d/m/Y \à\s H:i', strtotime($alteracao['criado_em']));
        ?>
            <li>
                <p><?php if ($comDocente && $alteracao['excluido_em'] !== null): ?><?= e($alteracao['docente']) ?>: <?php
                    elseif ($comDocente): ?><a href="docente.php?id=<?= (int) $alteracao['docente_id'] ?>"><?= e($alteracao['docente']) ?></a>: <?php endif; ?>
                    <?= e($comDocente ? mb_strtolower($alteracao['acao']) : $alteracao['acao']) ?> por <strong><?= e($alteracao['autor']) ?></strong>
                    <time datetime="<?= e($alteracao['criado_em']) ?>"><?= e($quando) ?></time></p>
<?php if ($alteracao['campos'] !== []): ?>
                <ul>
<?php foreach (array_intersect_key(campos_docente() + campos_acesso() + campo_primeiro_acesso(), $alteracao['campos']) as $nome => $campo):
    ['anterior' => $anterior, 'novo' => $novo] = $alteracao['campos'][$nome]; ?>
                    <li><?= e($campo['rotulo']) ?>: de <del><?= e(texto_do_historico($campo, $anterior)) ?></del>
                        para <ins><?= e(texto_do_historico($campo, $novo)) ?></ins></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </li>
<?php
    }
    echo "        </ol>\n";
}

function texto_do_historico(array $campo, ?string $valor): string
{
    return $valor === null ? 'em branco' : mostrar_campo($campo, $valor);
}
