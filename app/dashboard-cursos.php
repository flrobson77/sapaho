<?php
// Números do dashboard de cursos: vagas por ano, a referência da lei de criação e a oferta.

declare(strict_types=1);

// Mínimos do art. 8º da Lei 11.892/2008, em % das vagas. O restante fica para os outros cursos.
const MINIMOS_LEGAIS = ['Educação Básica' => 50, 'Licenciatura' => 20];

// Quantas vezes por ano o curso abre as vagas da ficha, que são as de um processo seletivo
const OFERTAS_POR_ANO = ['Semestral' => 2, 'Anual' => 1];

const COLUNAS_CURSOS = [
    'descricao'             => 'Curso',
    'tipo_curso'            => 'Tipo de curso',
    'modalidade_ensino'     => 'Modalidade',
    'natureza_participacao' => 'Natureza',
    'periodo_oferta'        => 'Período',
    'tipo_oferta'           => 'Tipo de oferta',
    'situacao_oferta'       => 'Situação',
    'vagas'                 => 'Vagas por seleção',
    'vagas_ano'             => 'Vagas por ano',
    'coordenador'           => 'Coordenador',
    'falta'                 => 'Falta informar',
    'sem_horario'           => 'Períodos sem horário',
];

/**
 * As listas por trás dos números, como em listas_do_dashboard(). As de vagas só têm cursos com oferta ativa
 * e com os dados de que a conta precisa; os incompletos têm lista própria, para o dashboard avisar.
 */
function listas_de_cursos(): array
{
    $cursos = bd()->query(
        "SELECT c.id, c.descricao, c.tipo_curso, c.modalidade_ensino, c.natureza_participacao, c.periodo_oferta,
                c.tipo_oferta, c.situacao_oferta, c.vagas,
                (SELECT GROUP_CONCAT(h.periodo) FROM curso_horarios h WHERE h.curso_id = c.id) AS horarios,
                IF(d.excluido_em IS NULL, d.nome_guerra, NULL) AS coordenador
           FROM cursos c LEFT JOIN docentes d ON d.id = c.coordenador_id
          WHERE c.excluido_em IS NULL
          ORDER BY c.descricao"
    )->fetchAll();
    foreach ($cursos as &$curso) {
        $falta = array_filter(['tipo_curso', 'tipo_oferta', 'situacao_oferta', 'vagas'], fn(string $coluna): bool => $curso[$coluna] === null);
        $curso['falta'] = implode(', ', array_map(fn(string $coluna): string => campos_curso()[$coluna]['rotulo'], $falta));
        $curso['sem_horario'] = $curso['periodo_oferta'] === null ? 'Período não informado'
            : implode(', ', array_diff(periodos_do_curso($curso), explode(',', $curso['horarios'] ?? '')));
        $curso['vagas_ano'] = (int) $curso['vagas'] * (OFERTAS_POR_ANO[$curso['tipo_oferta']] ?? 0);
    }
    unset($curso);

    $listas = [];
    $criar = function (string $chave, string $titulo, string $ancora, array $colunas, callable $filtro) use (&$listas, $cursos): void {
        $listas[$chave] = [
            'titulo'  => $titulo,
            'ancora'  => $ancora,
            'colunas' => $colunas,
            'itens'   => array_values(array_filter($cursos, $filtro)),
            'pagina'  => 'dashboard-cursos-lista.php',
        ];
    };
    $ofertado = fn(array $c): bool => $c['falta'] === '' && $c['situacao_oferta'] === 'Ativo';
    $vagas = ['tipo_oferta', 'vagas', 'vagas_ano'];

    $criar('todos', 'Cursos', 'totais', ['tipo_curso', 'modalidade_ensino', 'situacao_oferta', 'coordenador'], fn(): bool => true);
    $criar('ofertados', 'Cursos com oferta ativa', 'totais', ['tipo_curso', ...$vagas], $ofertado);
    $criar('sem-coordenador', 'Cursos sem coordenador', 'totais', ['tipo_curso', 'modalidade_ensino', 'situacao_oferta'], fn(array $c): bool => $c['coordenador'] === null);
    $criar('sem-horario', 'Cursos sem horário das aulas', 'totais', ['modalidade_ensino', 'situacao_oferta', 'sem_horario'], fn(array $c): bool => $c['sem_horario'] !== '');
    $criar('incompletos', 'Cursos com dados a completar', 'totais', ['modalidade_ensino', 'falta'], fn(array $c): bool => $c['falta'] !== '');

    foreach (TIPOS_CURSO as $tipo) {
        $criar("tipo-$tipo", "Tipo de curso: $tipo", 'lei', ['modalidade_ensino', ...$vagas], fn(array $c): bool => $ofertado($c) && $c['tipo_curso'] === $tipo);
    }
    foreach (MODALIDADES_ENSINO as $modalidade) {
        $criar("modalidade-$modalidade", "Modalidade: $modalidade", 'vagas-modalidade', ['tipo_curso', ...$vagas], fn(array $c): bool => $ofertado($c) && $c['modalidade_ensino'] === $modalidade);
    }
    foreach (NATUREZAS_PARTICIPACAO as $natureza) {
        $criar("natureza-$natureza", "Natureza de participação: $natureza", 'oferta', ['periodo_oferta', ...$vagas], fn(array $c): bool => $ofertado($c) && $c['natureza_participacao'] === $natureza);
    }
    foreach (PERIODOS_OFERTA as $periodo) {
        $criar("periodo-$periodo", "Período da oferta: $periodo", 'oferta', ['natureza_participacao', 'periodo_oferta', 'tipo_oferta'], fn(array $c): bool => $ofertado($c) && in_array($periodo, explode(',', $c['periodo_oferta'] ?? ''), true));
    }
    foreach (SITUACOES_OFERTA as $situacao) {
        $criar("situacao-$situacao", "Situação da oferta: $situacao", 'oferta', ['tipo_curso', 'modalidade_ensino', 'coordenador'], fn(array $c): bool => $c['situacao_oferta'] === $situacao);
    }
    return $listas;
}

function somar_vagas(array $lista): int
{
    return array_sum(array_column($lista['itens'], 'vagas_ano'));
}

/** Vagas novas que faltam para o tipo chegar a $minimo % do total, se as dos outros tipos não mudarem. */
function vagas_que_faltam(int $vagas, int $total, int $minimo): int
{
    // As vagas novas também aumentam o total: (vagas + x) / (total + x) >= minimo / 100
    return max(0, (int) ceil(($minimo * $total - 100 * $vagas) / (100 - $minimo)));
}

/** Percentual com a barra de 0 a 100% e um traço na referência. */
function barra_com_referencia(int $parte, int $total, int $referencia): string
{
    $largura = $total > 0 ? round($parte / $total * 100, 1) : 0;
    return '<span class="medida"><b>' . percentual($parte, $total) . '</b><svg aria-hidden="true">'
        . "<rect width=\"$largura%\" height=\"100%\" rx=\"3\"/>"
        . "<rect class=\"alvo\" x=\"$referencia%\" y=\"-30%\" width=\"2\" height=\"160%\"/></svg></span>";
}
