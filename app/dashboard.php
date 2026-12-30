<?php
// Números do dashboard, iguais aos do "Relatório dos Docentes" da planilha.

declare(strict_types=1);

// Nome de cada sigla de área de contratação/atuação. Sigla nova aparece no dashboard mesmo sem estar aqui.
const AREAS = [
    'ADM'   => 'Administração',
    'ART'   => 'Artes',
    'AUT'   => 'Automação',
    'BIO'   => 'Biologia',
    'EFI'   => 'Educação Física',
    'ELE'   => 'Elétrica',
    'ELO'   => 'Eletrônica',
    'FIL'   => 'Filosofia',
    'FIS'   => 'Física',
    'GEO'   => 'Geografia',
    'HIS'   => 'História',
    'INFAR' => 'Arquitetura e Redes',
    'INFPB' => 'Programação, Banco de Dados e Informática Básica',
    'LETPE' => 'Letras: Português e Espanhol',
    'LETPI' => 'Letras: Português e Inglês',
    'LIB'   => 'Libras',
    'MAT'   => 'Matemática',
    'MEC'   => 'Mecânica',
    'PED'   => 'Pedagogia',
    'QUI'   => 'Química',
    'SOC'   => 'Sociologia',
];

const STATUS = ['Ativo', 'Capacitação', 'Direção', 'Institucional', 'Saúde'];
const SITUACOES = ['Efetivo', 'Probatório'];
const TITULACOES = ['Doutorado', 'Mestrado', 'Especialista', 'Graduação'];

// Rótulo de cada coluna das listas de conferência
const COLUNAS = [
    'vinculo'    => 'Vínculo',
    'status'     => 'Status',
    'funcao'     => 'Função',
    'tipo_aula'  => 'Área',
    'titular'    => 'Titular',
    'substituto' => 'Substituto',
    'data_posse' => 'Data da posse',
    'dias'       => 'Dias desde a posse',
    'ar'         => 'Aulas (AR)',
];

/**
 * Cada número do dashboard é o tamanho, ou a soma das aulas, de uma destas listas. A página de
 * conferência mostra a mesma lista, então o número e os nomes não têm como divergir.
 *
 * Devolve chave => ['titulo', 'ancora' da seção no dashboard, 'colunas', 'docentes'].
 */
function listas_do_dashboard(): array
{
    // Uma só consulta, para todos os números saírem do mesmo instante
    $docentes = bd()->query(
        "SELECT v.id, v.nome_guerra, v.vinculo, v.status, v.funcao, v.titulacao, v.tipo_aula, v.ar, v.data_posse, v.dias,
                IF(v.situacao = 'EFETIVO', 'Efetivo', 'Probatório') AS situacao,
                CONCAT(t.nome_guerra, IF(t.excluido_em IS NULL, '', ' (excluído)')) AS titular,
                (SELECT GROUP_CONCAT(s.nome_guerra ORDER BY s.nome_guerra SEPARATOR ', ')
                   FROM docentes s WHERE s.titular_id = v.id AND s.excluido_em IS NULL) AS substituto
           FROM vw_docentes v LEFT JOIN docentes t ON t.id = v.titular_id
          WHERE v.excluido_em IS NULL AND v.teste = 0
          ORDER BY v.nome_guerra"
    )->fetchAll();

    $listas = [];
    $criar = function (string $chave, string $titulo, string $ancora, array $colunas, callable $filtro) use (&$listas, $docentes): void {
        $listas[$chave] = [
            'titulo'   => $titulo,
            'ancora'   => $ancora,
            'colunas'  => $colunas,
            'docentes' => array_values(array_filter($docentes, $filtro)),
        ];
    };
    $efetivo = fn(array $d): bool => $d['vinculo'] === 'Efetivo';
    $afastado = fn(array $d): bool => $efetivo($d) && $d['status'] !== 'Ativo';

    $criar('todos', 'Efetivos e substitutos', 'totais', ['vinculo', 'status', 'tipo_aula', 'ar'], fn(): bool => true);
    $criar('efetivos', 'Efetivos', 'totais', ['status', 'funcao', 'tipo_aula', 'ar'], $efetivo);
    $criar('substitutos', 'Substitutos', 'totais', ['titular', 'tipo_aula', 'ar'], fn(array $d): bool => !$efetivo($d));
    $criar('em-atividade', 'Ativos e substitutos', 'totais', ['vinculo', 'funcao', 'tipo_aula', 'ar'], fn(array $d): bool => !$afastado($d));
    $criar('afastados', 'Efetivos afastados', 'totais', ['status', 'funcao', 'substituto', 'ar'], $afastado);
    $criar('afastados-com-aulas', 'Efetivos afastados com aulas', 'areas', ['status', 'tipo_aula', 'substituto', 'ar'], fn(array $d): bool => $afastado($d) && $d['ar'] > 0);

    foreach (STATUS as $status) {
        $criar(
            "status-$status",
            "Status: $status",
            'quantidade',
            $status === 'Ativo' ? ['funcao', 'tipo_aula', 'ar'] : ['substituto', 'funcao', 'tipo_aula', 'ar'],
            fn(array $d): bool => $efetivo($d) && $d['status'] === $status
        );
    }
    foreach (SITUACOES as $situacao) {
        $criar("situacao-$situacao", "Situação: $situacao", 'quantidade', ['data_posse', 'dias', 'status', 'funcao'], fn(array $d): bool => $efetivo($d) && $d['situacao'] === $situacao);
    }
    foreach (TITULACOES as $titulacao) {
        foreach (['Efetivo' => 'efetivos', 'Substituto' => 'substitutos'] as $vinculo => $nome) {
            $criar("titulacao-$titulacao-$nome", "$titulacao: $nome", 'titulacao', ['status', 'funcao', 'tipo_aula', 'ar'], fn(array $d): bool => $d['titulacao'] === $titulacao && $d['vinculo'] === $vinculo);
        }
    }
    foreach (array_unique(array_column($docentes, 'tipo_aula')) as $sigla) {
        $criar("area-$sigla", isset(AREAS[$sigla]) ? AREAS[$sigla] . " ($sigla)" : $sigla, 'areas', ['vinculo', 'status', 'funcao', 'ar'], fn(array $d): bool => $d['tipo_aula'] === $sigla);
    }
    return $listas;
}

/** Siglas das áreas, da que tem mais aulas para a que tem menos. */
function areas_por_aulas(array $listas): array
{
    $siglas = array_unique(array_column($listas['todos']['docentes'], 'tipo_aula'));
    sort($siglas);
    usort($siglas, fn(string $a, string $b): int => [somar_aulas($listas["area-$b"]), contar($listas["area-$b"])]
        <=> [somar_aulas($listas["area-$a"]), contar($listas["area-$a"])]);
    return $siglas;
}

function contar(array $lista): int
{
    return count($lista['docentes']);
}

function somar_aulas(array $lista): int
{
    return array_sum(array_column($lista['docentes'], 'ar'));
}

/** Endereço da lista que confere um número. */
function endereco_da_lista(string $chave): string
{
    return 'dashboard-lista.php?lista=' . rawurlencode($chave);
}

/** Conteúdo ligado à lista de docentes. Lista vazia fica sem link, porque não há o que mostrar. */
function ligar(string $chave, array $lista, string $html, bool $repetido = false): string
{
    if (contar($lista) === 0) {
        return $html;
    }
    // O segundo link da mesma linha é só para o mouse: o teclado e o leitor de tela já têm o primeiro
    $extra = $repetido ? ' tabindex="-1" aria-hidden="true"' : '';
    return '<a href="' . e(endereco_da_lista($chave)) . "\"$extra>$html</a>";
}

function percentual(int $parte, int $total): string
{
    return $total === 0 ? '0%' : number_format($parte / $total * 100, 1, ',', '.') . '%';
}

/** Número com uma barra proporcional a $maximo. O SVG aceita a largura sem estilo embutido, que a CSP proíbe. */
function barra(int $valor, int $maximo): string
{
    $largura = $maximo > 0 ? round(max($valor, 0) / $maximo * 100, 1) : 0;
    return "<span class=\"medida\"><b>$valor</b><svg aria-hidden=\"true\"><rect width=\"$largura%\" height=\"100%\" rx=\"3\"/></svg></span>";
}
