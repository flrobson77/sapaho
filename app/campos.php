<?php
// Leitura, validação e comparação de formulários descritos por campos, como os de campos_docente()
// e campos_curso(). Cada campo diz rótulo, tamanho, tipo ou opções. Com 'varias', a pessoa marca uma ou
// mais opções, e o valor é o texto delas separado por vírgula, como no tipo SET do MySQL.

declare(strict_types=1);

const SIM_NAO = ['1' => 'Sim', '0' => 'Não'];
const AULAS_MAXIMO = 40;    // trava contra erro de digitação, não é a norma de carga docente

/** Opções em que o valor gravado é o próprio texto mostrado. */
function opcoes(string ...$textos): array
{
    return array_combine($textos, $textos);
}

/** Lê do formulário só os campos conhecidos, sem espaços sobrando. */
function campos_do_formulario(array $campos): array
{
    $dados = [];
    foreach ($campos as $nome => $campo) {
        if (isset($campo['varias'])) {
            $marcadas = array_filter((array) ($_POST[$nome] ?? []), is_string(...));
            $dados[$nome] = implode(',', array_unique($marcadas));
            continue;
        }
        $dados[$nome] = trim(preg_replace('/\s+/u', ' ', campo($nome)) ?? '');
    }
    return $dados;
}

/** Devolve os problemas por campo; lista vazia quando está tudo certo. */
function problemas_dos_campos(array $campos, array $dados): array
{
    $erros = [];
    foreach ($campos as $nome => $campo) {
        $valor = $dados[$nome];
        $erro = match (true) {
            $valor === ''                    => isset($campo['opcional']) ? null : 'Preencha este campo.',
            isset($campo['varias'])          => array_diff(explode(',', $valor), array_keys($campo['opcoes'])) === []
                ? null : 'Escolha entre as opções.',
            isset($campo['opcoes'])          => isset($campo['opcoes'][$valor]) ? null : 'Escolha uma das opções.',
            ($campo['tipo'] ?? '') === 'number' => numero_no_limite($valor, $campo)
                ? null : 'Use um número inteiro de ' . ($campo['minimo'] ?? 0) . " a {$campo['maximo']}.",
            ($campo['tipo'] ?? '') === 'date'   => data_valida($valor) ? null : 'Confira a data.',
            ($campo['tipo'] ?? '') === 'time'   => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $valor) ? null : 'Confira a hora.',
            mb_strlen($valor) > $campo['max']   => "Use até {$campo['max']} caracteres.",
            ($campo['tipo'] ?? '') === 'email'  => email_valido($valor) ? null : 'Confira o e-mail.',
            default                          => null,
        };
        if ($erro !== null) {
            $erros[$nome] = $erro;
        }
    }
    return $erros;
}

function numero_no_limite(string $texto, array $campo): bool
{
    return ctype_digit($texto) && strlen($texto) <= strlen((string) $campo['maximo'])
        && (int) $texto >= ($campo['minimo'] ?? 0) && (int) $texto <= $campo['maximo'];
}

function data_valida(string $texto): bool
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    // O PHP aceita 2026-02-31 e avança para março; a volta ao texto revela a troca
    return $data !== false && $data->format('Y-m-d') === $texto
        && $texto >= '1950-01-01' && $data <= new DateTimeImmutable('+2 years');
}

/** Resumo dos dados que a pessoa tinha na tela, para perceber se alguém os alterou nesse meio tempo. */
function versao_dos_campos(array $campos, array $linha): string
{
    $valores = array_map(strval(...), array_intersect_key($linha, $campos));
    ksort($valores);
    return hash('sha256', serialize($valores));
}

/** Texto de um campo para a ficha: opção por extenso, data no formato brasileiro, traço quando vazio. */
function mostrar_campo(array $campo, mixed $valor): string
{
    $valor = (string) $valor;
    return match (true) {
        $valor === ''                     => '–',
        isset($campo['varias'])           => str_replace(',', ', ', $valor),
        isset($campo['opcoes'])           => $campo['opcoes'][$valor] ?? $valor,
        ($campo['tipo'] ?? '') === 'date' => date('d/m/Y', strtotime($valor)),
        default                           => $valor,
    };
}
