<?php
// Histórico de alterações dos docentes e dos cursos: gravação, consulta e exibição.

declare(strict_types=1);

const ULTIMAS_ALTERACOES = 10;    // quantas a página inicial mostra

// O que tem histórico: a coluna em alteracoes que aponta para ele. Tipo novo entra aqui e em campos_do_historico().
const ALVOS_HISTORICO = ['docente' => 'docente_id', 'curso' => 'curso_id'];

/**
 * Registra a gravação. $alvo é uma chave de ALVOS_HISTORICO, e $alvoId, o id do docente ou do curso.
 * Chame dentro da mesma transação que mudou os dados: assim ou as duas
 * coisas ficam gravadas, ou nenhuma. $campos diz o que comparar.
 * Uma alteração que não mudou nada não é registrada; na inclusão, $antes é null e só a ação fica.
 */
function registrar_alteracao(string $alvo, int $alvoId, int $autorId, string $acao, array $campos, ?array $antes, array $depois): void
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
    $bd->prepare('INSERT INTO alteracoes (' . ALVOS_HISTORICO[$alvo] . ', autor_id, acao, criado_em) VALUES (?, ?, ?, NOW())')
        ->execute([$alvoId, $autorId, $acao]);
    $alteracaoId = $bd->lastInsertId();

    $grava = $bd->prepare('INSERT INTO alteracao_campos (alteracao_id, campo, anterior, novo) VALUES (?, ?, ?, ?)');
    foreach ($mudancas as $campo => [$anterior, $novo]) {
        $grava->execute([$alteracaoId, $campo, $anterior, $novo]);
    }
}

/** Alterações da mais nova para a mais antiga, cada uma com seus campos. Sem $alvo, as de todos, com ou sem os docentes de teste. */
function buscar_alteracoes(?string $alvo, ?int $alvoId, ?int $limite = null, bool $comTeste = false): array
{
    $consulta = bd()->prepare(
        'SELECT a.id, a.docente_id, a.curso_id, a.acao, a.criado_em, q.nome_guerra AS autor,
                COALESCE(d.nome_guerra, c.descricao) AS nome, COALESCE(d.excluido_em, c.excluido_em) AS excluido_em
           FROM alteracoes a
           LEFT JOIN docentes d ON d.id = a.docente_id
           LEFT JOIN cursos c ON c.id = a.curso_id
           JOIN docentes q ON q.id = a.autor_id'
        . ($alvo !== null ? ' WHERE a.' . ALVOS_HISTORICO[$alvo] . ' = ?' : ($comTeste ? '' : ' WHERE (d.id IS NULL OR d.teste = 0)'))
        . ' ORDER BY a.id DESC'
        . ($limite === null ? '' : " LIMIT $limite")    // inteiro garantido pelo tipo do parâmetro
    );
    $consulta->execute($alvo === null ? [] : [$alvoId]);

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

/** Campos que o histórico de um docente ou de um curso sabe mostrar. */
function campos_do_historico(bool $curso): array
{
    return $curso ? campos_curso() + campos_dos_horarios(PERIODOS_OFERTA, true) : campos_docente() + campos_acesso() + campo_primeiro_acesso();
}

/** Mostra a lista de alterações. $comNome diz de quem é cada uma, quando a lista é de vários. */
function mostrar_alteracoes(array $alteracoes, bool $comNome): void
{
    if ($alteracoes === []) {
        echo "        <p>Nenhuma alteração registrada até agora.</p>\n";
        return;
    }
    echo "        <ol class=\"historico\">\n";
    foreach ($alteracoes as $alteracao) {
        $curso = $alteracao['curso_id'] !== null;
        $pagina = $curso ? "curso.php?id={$alteracao['curso_id']}" : "docente.php?id={$alteracao['docente_id']}";
        $quando = date('d/m/Y \à\s H:i', strtotime($alteracao['criado_em']));
        ?>
            <li>
                <p><?php if ($comNome && $alteracao['excluido_em'] !== null): ?><?= e($alteracao['nome']) ?>: <?php
                    elseif ($comNome): ?><a href="<?= e($pagina) ?>"><?= e($alteracao['nome']) ?></a>: <?php endif; ?>
                    <?= e($comNome ? mb_strtolower($alteracao['acao']) : $alteracao['acao']) ?> por <strong><?= e($alteracao['autor']) ?></strong>
                    <time datetime="<?= e($alteracao['criado_em']) ?>"><?= e($quando) ?></time></p>
<?php if ($alteracao['campos'] !== []): ?>
                <ul>
<?php foreach (array_intersect_key(campos_do_historico($curso), $alteracao['campos']) as $nome => $campo):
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
