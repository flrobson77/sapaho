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

/** Lê os docentes em uma só consulta, para todos os números saírem do mesmo instante, e soma. */
function dados_do_dashboard(): array
{
    $dados = [
        'efetivos'            => 0,
        'substitutos'         => 0,
        'status'              => array_fill_keys(['Ativo', 'Capacitação', 'Direção', 'Institucional', 'Saúde'], 0),
        'situacao'            => ['Efetivo' => 0, 'Probatório' => 0],
        'titulacao'           => [],
        'areas'               => [],
        'aulas'               => 0,
        'aulas_afastados'     => 0,
        'afastados_com_aulas' => 0,
    ];
    foreach (['Doutorado', 'Mestrado', 'Especialista', 'Graduação'] as $titulacao) {
        $dados['titulacao'][$titulacao] = ['Efetivo' => 0, 'Substituto' => 0];
    }

    $docentes = bd()->query(
        'SELECT vinculo, status, situacao, titulacao, tipo_aula, ar FROM vw_docentes WHERE excluido_em IS NULL'
    );
    foreach ($docentes as $docente) {
        $aulas = (int) $docente['ar'];
        if ($docente['vinculo'] === 'Efetivo') {
            $dados['efetivos']++;
            $dados['status'][$docente['status']]++;
            $dados['situacao'][$docente['situacao'] === 'EFETIVO' ? 'Efetivo' : 'Probatório']++;
            if ($docente['status'] !== 'Ativo' && $aulas > 0) {
                $dados['aulas_afastados'] += $aulas;
                $dados['afastados_com_aulas']++;
            }
        } else {
            $dados['substitutos']++;
        }
        $dados['titulacao'][$docente['titulacao']][$docente['vinculo']]++;

        $area = &$dados['areas'][$docente['tipo_aula']];
        $area ??= ['docentes' => 0, 'aulas' => 0];
        $area['docentes']++;
        $area['aulas'] += $aulas;
        unset($area);
        $dados['aulas'] += $aulas;
    }

    // Da área com mais aulas para a com menos; no empate, pela sigla
    ksort($dados['areas']);
    uasort($dados['areas'], fn(array $a, array $b): int => [$b['aulas'], $b['docentes']] <=> [$a['aulas'], $a['docentes']]);
    return $dados;
}

/** Docentes de uma área, pelas mesmas regras de dados_do_dashboard(), para os totais baterem. */
function docentes_da_area(string $sigla): array
{
    $consulta = bd()->prepare(
        'SELECT id, nome_guerra, vinculo, status, funcao, ar FROM docentes
          WHERE tipo_aula = ? AND excluido_em IS NULL
          ORDER BY nome_guerra'
    );
    $consulta->execute([$sigla]);
    return $consulta->fetchAll();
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
