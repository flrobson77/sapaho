<?php
// Docentes substitutos: quem substitui quem e até quando.

declare(strict_types=1);

/** Todos os docentes, id => nome de guerra, com aviso nos excluídos, para mostrar o titular na ficha e no histórico. */
function nomes_docentes(): array
{
    static $nomes = null;
    return $nomes ??= bd()->query("SELECT id, CONCAT(nome_guerra, IF(excluido_em IS NULL, '', ' (excluído)')) FROM docentes")->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Titulares que o formulário oferece: efetivos afastados (status diferente de Ativo) e ainda sem
 * substituto. O titular atual do docente continua na lista, mesmo que já tenha voltado.
 */
function titulares_disponiveis(?int $docenteId, ?int $titularAtual, bool $comTeste): array
{
    $consulta = bd()->prepare(
        "SELECT t.id, CONCAT(t.nome_guerra, ' (', IF(t.excluido_em IS NULL, t.status, 'excluído'), IF(t.teste = 1, ', teste', ''), ')')
           FROM docentes t
          WHERE t.id = ?
             OR (t.vinculo = 'Efetivo' AND t.status <> 'Ativo' AND t.excluido_em IS NULL"
        . ($comTeste ? '' : ' AND t.teste = 0') . "
                 AND NOT EXISTS (SELECT 1 FROM docentes s
                                  WHERE s.titular_id = t.id AND s.excluido_em IS NULL AND s.id <> ?))
          ORDER BY t.nome_guerra"
    );
    $consulta->execute([$titularAtual ?? 0, $docenteId ?? 0]);
    return $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Confere o titular escolhido. Chame dentro da transação que grava o substituto: a trava na linha do
 * titular impede que duas pessoas liguem dois substitutos a ele ao mesmo tempo.
 */
function problema_do_titular(int $titularId, ?int $docenteId, bool $teste): ?string
{
    $consulta = bd()->prepare('SELECT vinculo, status, excluido_em, teste FROM docentes WHERE id = ? FOR UPDATE');
    $consulta->execute([$titularId]);
    $titular = $consulta->fetch();
    if (!$titular || $titular['excluido_em'] !== null || $titular['vinculo'] !== 'Efetivo' || $titularId === $docenteId) {
        return 'O titular precisa ser um docente efetivo da lista.';
    }
    if (((int) $titular['teste'] === 1) !== $teste) {
        // Misturados, o substituto de teste tiraria o titular real da conta dos descobertos
        return 'Docente de teste só substitui docente de teste, e docente real só substitui docente real.';
    }
    if ($titular['status'] === 'Ativo') {
        return 'Este docente está Ativo. Só tem substituto quem está afastado: mude antes o status dele.';
    }
    $consulta = bd()->prepare(
        'SELECT nome_guerra FROM docentes WHERE titular_id = ? AND excluido_em IS NULL AND id <> ? LIMIT 1 FOR UPDATE'
    );
    $consulta->execute([$titularId, $docenteId ?? 0]);
    $outro = $consulta->fetchColumn();
    return $outro === false ? null : "Este titular já tem substituto: $outro.";
}

/** Substitutos da lista, do prazo mais próximo para o mais distante. */
function listar_substitutos(): array
{
    return bd()->query(
        "SELECT v.id, v.nome_guerra, v.situacao, COALESCE(v.renovacao, v.limite_contrato) AS prazo, v.limite_contrato,
                t.nome_guerra AS titular, t.status AS titular_status, t.excluido_em IS NOT NULL AS titular_excluido
           FROM vw_docentes v LEFT JOIN docentes t ON t.id = v.titular_id
          WHERE v.vinculo = 'Substituto' AND v.excluido_em IS NULL AND v.teste = 0
          ORDER BY prazo, v.nome_guerra"
    )->fetchAll();
}

/** Quem está no lugar deste titular agora, ou null. */
function substituto_de(int $titularId): ?array
{
    $consulta = bd()->prepare('SELECT id, nome_guerra FROM docentes WHERE titular_id = ? AND excluido_em IS NULL LIMIT 1');
    $consulta->execute([$titularId]);
    return $consulta->fetch() ?: null;
}

/**
 * Para restaurar um substituto: quem ocupou o lugar dele junto ao mesmo titular, ou null. Chame dentro
 * da transação: a trava no titular é a mesma de problema_do_titular(), e as duas não passam juntas.
 */
function substituto_no_lugar_de(int $docenteId): ?string
{
    bd()->prepare('SELECT t.id FROM docentes s JOIN docentes t ON t.id = s.titular_id WHERE s.id = ? FOR UPDATE')
        ->execute([$docenteId]);
    $consulta = bd()->prepare(
        'SELECT o.nome_guerra FROM docentes s JOIN docentes o ON o.titular_id = s.titular_id AND o.id <> s.id
          WHERE s.id = ? AND o.excluido_em IS NULL LIMIT 1 FOR UPDATE'
    );
    $consulta->execute([$docenteId]);
    return $consulta->fetchColumn() ?: null;
}

/** Data com o tempo que falta, como "06/02/2027 (em 38 dias)". */
function mostrar_prazo(?string $data): string
{
    if ($data === null) {
        return 'Sem renovação: último período';
    }
    $dias = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($data))->format('%r%a');
    return date('d/m/Y', strtotime($data)) . match (true) {
        $dias < 0   => ' (vencido)',
        $dias === 0 => ' (hoje)',
        $dias === 1 => ' (amanhã)',
        default     => " (em $dias dias)",
    };
}
