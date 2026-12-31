<?php
// Horário das aulas de cada curso, um para cada período da oferta.

declare(strict_types=1);

const DIAS_SEMANA = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];    // os mesmos do SET no banco

// O código começa pelos minutos em sala, que são os da grade: ver minutos_em_sala()
const DURACOES_AULA = [
    '60'    => '60 minutos',
    '50+10' => '60 minutos: 50 em sala e 10 em atividade em local de livre escolha',
    '50'    => '50 minutos',
];

// O curso integral começa à tarde, no turno 1, e pode passar para estes: turno => hora da primeira aula
const TURNOS_SEGUINTES = [2 => '16:15', 3 => '19:00'];
const SEMESTRES_MAXIMO = 12;

/** Campos do horário de um período. Os nomes são as colunas de curso_horarios. */
function campos_do_periodo(string $periodo): array
{
    $campos = [
        'aulas_dia'      => ['rotulo' => 'Aulas por dia', 'tipo' => 'number', 'minimo' => 1, 'maximo' => 12],
        'duracao_aula'   => ['rotulo' => 'Duração da aula', 'opcoes' => DURACOES_AULA,
                             'ajuda' => 'Com 50 em sala e 10 em local de livre escolha, a grade conta 50 minutos por aula.'],
        'hora_inicio'    => ['rotulo' => 'Hora da primeira aula', 'tipo' => 'time'],
        'intervalo'      => ['rotulo' => 'Intervalo, em minutos', 'tipo' => 'number', 'maximo' => 120, 'ajuda' => 'Use 0 se não há intervalo.'],
        'intervalo_apos' => ['rotulo' => 'Intervalo depois de qual aula', 'tipo' => 'number', 'minimo' => 1, 'maximo' => 11, 'opcional' => true,
                             'ajuda' => 'Por exemplo, 2 para o intervalo entre a 2ª e a 3ª aula.'],
        'dias_semana'    => ['rotulo' => 'Dias da semana com aula', 'opcoes' => opcoes(...DIAS_SEMANA), 'varias' => true],
    ];
    if ($periodo === 'Integral') {
        $campos['hora_inicio']['ajuda'] = 'A do 1º semestre. O turno 1 começa às 14:20.';
        foreach (TURNOS_SEGUINTES as $turno => $hora) {
            $campos["semestre_turno$turno"] = [
                'rotulo' => "Semestre em que passa para o turno $turno ($hora)", 'tipo' => 'number',
                'minimo' => 2, 'maximo' => SEMESTRES_MAXIMO, 'opcional' => true,
                'ajuda' => "Deixe vazio se o curso não passa pelo turno $turno.",
            ];
        }
    }
    return $campos;
}

/** Os mesmos campos com o período no nome, como aulas_dia_Noturno, para o formulário e o histórico do curso. */
function campos_dos_horarios(array $periodos, bool $periodoNoRotulo = false): array
{
    $campos = [];
    foreach ($periodos as $periodo) {
        foreach (campos_do_periodo($periodo) as $nome => $campo) {
            if ($periodoNoRotulo) {
                $campo['rotulo'] .= " ($periodo)";
            }
            $campos["{$nome}_$periodo"] = $campo;
        }
    }
    return $campos;
}

/** Períodos marcados na ficha do curso. */
function periodos_do_curso(array $curso): array
{
    return array_filter(explode(',', $curso['periodo_oferta'] ?? ''));
}

/** No curso EAD, o horário diz quando pode haver aula; quem marca cada uma é o docente. */
function aula_agendada(array $curso): bool
{
    return $curso['natureza_participacao'] === 'EAD';
}

/** Horários gravados: período => colunas. Pode haver o de um período que a ficha deixou de marcar. */
function buscar_horarios(int $cursoId): array
{
    $consulta = bd()->prepare(
        "SELECT periodo, aulas_dia, duracao_aula, TIME_FORMAT(hora_inicio, '%H:%i') AS hora_inicio, intervalo, intervalo_apos, dias_semana,
                semestre_turno2, semestre_turno3
           FROM curso_horarios WHERE curso_id = ?"
    );
    $consulta->execute([$cursoId]);
    return $consulta->fetchAll(PDO::FETCH_UNIQUE);
}

/** Horários no formato de campos_dos_horarios(), com null no que ainda não foi informado. */
function dados_dos_horarios(array $periodos, array $horarios): array
{
    $dados = [];
    foreach ($periodos as $periodo) {
        foreach (campos_do_periodo($periodo) as $nome => $_) {
            $dados["{$nome}_$periodo"] = $horarios[$periodo][$nome] ?? null;
        }
    }
    return $dados;
}

/** Problemas por campo: os de cada campo e os que dependem de mais de um. */
function problemas_dos_horarios(array $periodos, array $dados): array
{
    $erros = problemas_dos_campos(campos_dos_horarios($periodos), $dados);
    foreach ($periodos as $periodo) {
        $campo = fn(string $nome): string => "{$nome}_$periodo";
        $valor = fn(string $nome): int => (int) $dados[$campo($nome)];
        if (array_intersect_key($erros, campos_dos_horarios([$periodo])) !== []) {
            continue;
        }
        $depoisDe = $dados[$campo('intervalo_apos')];
        $fim = fn(string $inicio): int => minutos($inicio) + $valor('aulas_dia') * minutos_em_sala($dados[$campo('duracao_aula')]) + $valor('intervalo');
        if ($valor('intervalo') > 0 && $depoisDe === '') {
            $erros[$campo('intervalo_apos')] = 'Diga depois de qual aula é o intervalo.';
        } elseif ($valor('intervalo') === 0 && $depoisDe !== '') {
            $erros[$campo('intervalo_apos')] = 'Deixe vazio, ou informe a duração do intervalo.';
        } elseif ($depoisDe !== '' && (int) $depoisDe >= $valor('aulas_dia')) {
            $erros[$campo('intervalo_apos')] = 'O intervalo precisa vir antes da última aula.';
        } elseif ($fim($dados[$campo('hora_inicio')]) >= 24 * 60) {
            $erros[$campo('hora_inicio')] = 'Com estes dados, a última aula passa da meia-noite.';
        } elseif ($periodo === 'Integral') {
            $erros += problemas_dos_turnos($dados, $fim);
        }
    }
    return $erros;
}

/** Cada turno do Integral vem depois do anterior, no semestre e na hora. $fim dá o minuto em que o dia termina, a partir da hora de início. */
function problemas_dos_turnos(array $dados, Closure $fim): array
{
    $erros = [];
    $semestreAnterior = 1;
    foreach (TURNOS_SEGUINTES as $turno => $hora) {
        $campo = "semestre_turno{$turno}_Integral";
        if ($dados[$campo] === '') {
            continue;
        }
        if ((int) $dados[$campo] <= $semestreAnterior) {
            $erros[$campo] = "O turno $turno precisa começar depois do {$semestreAnterior}º semestre, quando começa o turno anterior.";
        } elseif (minutos($dados['hora_inicio_Integral']) >= minutos($hora)) {
            $erros[$campo] = "O turno $turno começa às $hora, e a primeira aula do 1º semestre precisa ser antes disso.";
        } elseif ($fim($hora) >= 24 * 60) {
            $erros[$campo] = "No turno $turno, a última aula passaria da meia-noite.";
        }
        $semestreAnterior = (int) $dados[$campo];
    }
    return $erros;
}

/** Grava os horários dos períodos do curso, com histórico. Devolve o problema, ou null se gravou. */
function gravar_horarios(int $cursoId, array $dados, string $versao, array $autor): ?string
{
    $dados = array_map(fn(string $valor): ?string => $valor === '' ? null : $valor, $dados);
    $bd = bd();
    $bd->beginTransaction();
    try {
        // A trava na linha do curso vale também para os horários dele
        $curso = travar_registro('curso', $cursoId);
        $periodos = $curso === null ? [] : periodos_do_curso($curso);
        $campos = campos_dos_horarios($periodos);
        $antes = dados_dos_horarios($periodos, buscar_horarios($cursoId));
        if ($curso === null || $curso['excluido_em'] !== null || array_keys($campos) !== array_keys($dados)
            || !hash_equals(versao_dos_campos($campos, $antes), $versao)) {
            $bd->rollBack();
            return 'Outra pessoa alterou o horário ou os períodos deste curso enquanto você editava, e nada foi gravado. Abra o curso de novo para ver os dados atuais.';
        }

        foreach ($periodos as $periodo) {
            $colunas = array_keys(campos_do_periodo($periodo));
            $bd->prepare(
                'REPLACE INTO curso_horarios (curso_id, periodo, ' . implode(', ', $colunas) . ')
                 VALUES (?, ?' . str_repeat(', ?', count($colunas)) . ')'
            )->execute([$cursoId, $periodo, ...array_map(fn(string $coluna): ?string => $dados["{$coluna}_$periodo"], $colunas)]);
        }
        registrar_alteracao('curso', $cursoId, (int) $autor['id'], 'Alteração', $campos, $antes, dados_dos_horarios($periodos, buscar_horarios($cursoId)));
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}

/** Hora no formato 19:00 em minutos desde a meia-noite. */
function minutos(string $hora): int
{
    [$horas, $minutos] = explode(':', $hora);
    return (int) $horas * 60 + (int) $minutos;
}

/** Minutos que a aula ocupa na grade: 60, 50+10 e 50 dão 60, 50 e 50. */
function minutos_em_sala(string $duracao): int
{
    return (int) $duracao;    // o PHP lê até o primeiro caractere que não é número
}

/** Os turnos por que o curso passa: lista de [título, horário]. O título é null quando o horário vale para o curso todo. */
function turnos_do_horario(array $horario): array
{
    $inicios = [1 => [1, $horario['hora_inicio']]];    // turno => [semestre em que começa, hora da primeira aula]
    foreach (TURNOS_SEGUINTES as $turno => $hora) {
        if ($horario["semestre_turno$turno"] !== null) {
            $inicios[$turno] = [(int) $horario["semestre_turno$turno"], $hora];
        }
    }
    if (count($inicios) === 1) {
        return [[null, $horario]];
    }

    $turnos = [];
    $seguinte = null;    // semestre em que começa o turno seguinte; por isso a volta é do último para o primeiro
    foreach (array_reverse($inicios, true) as $turno => [$semestre, $hora]) {
        $quando = match (true) {
            $seguinte === null          => "a partir do {$semestre}º semestre",
            $seguinte === $semestre + 1 => "no {$semestre}º semestre",
            default                     => "do {$semestre}º ao " . ($seguinte - 1) . 'º semestre',
        };
        array_unshift($turnos, ["Turno $turno, $quando", ['hora_inicio' => $hora] + $horario]);
        $seguinte = $semestre;
    }
    return $turnos;
}

/** As aulas de um dia, na ordem: lista de [nome, início, fim], com o intervalo no lugar dele. */
function aulas_do_dia(array $horario): array
{
    $agora = minutos($horario['hora_inicio']);
    $partes = [];
    $acrescentar = function (string $nome, int $duracao) use (&$agora, &$partes): void {
        $hora = fn(int $minutos): string => sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
        $partes[] = [$nome, $hora($agora), $hora($agora + $duracao)];
        $agora += $duracao;
    };
    for ($aula = 1; $aula <= $horario['aulas_dia']; $aula++) {
        $acrescentar("{$aula}ª aula", minutos_em_sala($horario['duracao_aula']));
        if ($aula === (int) $horario['intervalo_apos']) {
            $acrescentar('Intervalo', (int) $horario['intervalo']);
        }
    }
    return $partes;
}

/** Quantas aulas por semana cada turma tem neste horário. */
function aulas_por_semana(array $horario): int
{
    return $horario['aulas_dia'] * count(explode(',', $horario['dias_semana']));
}
