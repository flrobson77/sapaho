<?php
// Cadastro de ambientes: as salas de aula, os laboratórios e os outros espaços do campus.

declare(strict_types=1);

// Grupo na lista => tipos. Um tipo novo, de até 80 caracteres, entra só aqui, sem script de banco.
const TIPOS_AMBIENTE = [
    'Salas de aula'           => ['Sala de aula'],
    'Laboratórios e oficinas' => [
        'Laboratório de Informática', 'Laboratório de Elétrica', 'Laboratório de Instalações Elétricas', 'Laboratório de Energias Renováveis',
        'Laboratório de Instalação e Configuração de Placas Solares', 'Laboratório de Eletrônica', 'Laboratório de Automação',
        'Laboratório de CLP', 'Laboratório de Hidráulica e Pneumática', 'Laboratório de Robótica', 'Laboratório de Ciências da Natureza', 'Laboratório de Física',
        'Laboratório de Matemática e Educação Matemática',
        'Laboratório de Linguagens', 'Laboratório de Artes', 'Laboratório de Desenho Técnico',
        'Laboratório de Projetos e Prototipação', 'Laboratório Maker', 'Oficina',
    ],
    'Outros espaços'          => ['Quadra', 'Auditório', 'Biblioteca', 'Refeitório'],
];
const TIPOS_SEM_NUMERO = ['Oficina', ...TIPOS_AMBIENTE['Outros espaços']];    // podem entrar pelo nome
const LUGARES_MAXIMO = 999;    // trava contra erro de digitação

/** Campos da ficha e do formulário. Os tamanhos repetem os da tabela (banco/18 a 20). */
function campos_ambiente(): array
{
    return [
        'codigo'    => ['rotulo' => 'Sala', 'max' => 30,
                        'ajuda' => 'Letra do prédio e número da sala, por exemplo F1. A quadra e outros espaços sem número entram pelo nome. Não pode repetir.'],
        'tipo'      => ['rotulo' => 'Tipo de ambiente', 'opcoes' => opcoes(...array_merge(...array_values(TIPOS_AMBIENTE)))],
        'descricao' => ['rotulo' => 'Descrição', 'max' => 150, 'opcional' => true, 'ajuda' => 'O que diferencia este ambiente. Pode ficar vazia.'],
        'lugares'   => ['rotulo' => 'Quantidade de lugares', 'tipo' => 'number', 'minimo' => 1, 'maximo' => LUGARES_MAXIMO,
                        'ajuda' => 'Quantos estudantes cabem.'],
    ];
}

/** Ambientes da lista ou, com $excluidos, os que saíram dela: grupo => ambientes, na ordem dos tipos e, em cada um, F5 antes de F13. */
function listar_ambientes(bool $excluidos = false): array
{
    $ambientes = bd()->query(
        'SELECT id, codigo, tipo, descricao, lugares FROM ambientes WHERE excluido_em IS ' . ($excluidos ? 'NOT NULL' : 'NULL')
    )->fetchAll();
    $ordem = array_flip(array_keys(campos_ambiente()['tipo']['opcoes']));
    usort($ambientes, fn(array $a, array $b): int =>
        ($ordem[$a['tipo']] ?? -1) <=> ($ordem[$b['tipo']] ?? -1) ?: strnatcasecmp($a['codigo'], $b['codigo']));

    $grupos = [];
    foreach (TIPOS_AMBIENTE as $grupo => $tipos) {
        // "Laboratório" era o único tipo de laboratório antes desta lista; fica com eles até alguém escolher o tipo
        $grupos[$grupo] = array_filter($ambientes, fn(array $ambiente): bool =>
            in_array($ambiente['tipo'], $tipos, true) || ($grupo === 'Laboratórios e oficinas' && tipo_a_definir($ambiente)));
    }
    return array_filter($grupos);
}

/** Cadastrado como "Laboratório", sem dizer de quê. O formulário pede o tipo na próxima alteração. */
function tipo_a_definir(array $ambiente): bool
{
    return $ambiente['tipo'] === 'Laboratório';
}

/** Escreve o código sempre do mesmo jeito: "f 01" e "F-1" viram F1, para a mesma sala não entrar duas vezes. O nome fica como está. */
function codigo_do_ambiente(string $digitado): string
{
    return preg_match('/^([a-z])[ -]?0*(\d+)$/iD', $digitado, $partes) ? strtoupper($partes[1]) . $partes[2] : $digitado;
}

/** Problemas por campo: os comuns e o formato do código. */
function problemas_do_ambiente(array $dados): array
{
    $erros = problemas_dos_campos(campos_ambiente(), $dados);
    $aceitaNome = in_array($dados['tipo'], TIPOS_SEM_NUMERO, true);
    if (!isset($erros['codigo']) && !$aceitaNome && !preg_match('/^[A-Z][1-9]\d{0,2}$/D', $dados['codigo'])) {
        $erros['codigo'] = 'Use a letra do prédio e o número da sala, como F1.';
    }
    return $erros;
}
