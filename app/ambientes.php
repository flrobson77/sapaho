<?php
// Cadastro de ambientes: as salas de aula e os laboratórios do campus.

declare(strict_types=1);

const TIPOS_AMBIENTE = ['Sala de aula' => 'Salas de aula', 'Laboratório' => 'Laboratórios'];    // valor gravado => plural, para a lista
const LUGARES_MAXIMO = 999;    // trava contra erro de digitação

/** Campos da ficha e do formulário. Os tamanhos repetem os da tabela (banco/18). */
function campos_ambiente(): array
{
    return [
        'codigo'    => ['rotulo' => 'Sala', 'max' => 10, 'ajuda' => 'Letra do prédio e número da sala, por exemplo F1. Não pode repetir.'],
        'tipo'      => ['rotulo' => 'Tipo', 'opcoes' => opcoes(...array_keys(TIPOS_AMBIENTE)),
                        'ajuda' => 'A aula teórica usa sala de aula; a prática, laboratório.'],
        'descricao' => ['rotulo' => 'Descrição', 'max' => 150, 'opcional' => true, 'ajuda' => 'Para que serve, por exemplo Laboratório de Redes. Pode ficar vazia.'],
        'lugares'   => ['rotulo' => 'Quantidade de lugares', 'tipo' => 'number', 'minimo' => 1, 'maximo' => LUGARES_MAXIMO,
                        'ajuda' => 'Quantos estudantes cabem.'],
    ];
}

/** Ambientes da lista ou, com $excluidos, os que saíram dela. F5 vem antes de F13. */
function listar_ambientes(bool $excluidos = false): array
{
    $ambientes = bd()->query(
        'SELECT id, codigo, tipo, descricao, lugares FROM ambientes WHERE excluido_em IS ' . ($excluidos ? 'NOT NULL' : 'NULL')
    )->fetchAll();
    usort($ambientes, fn(array $a, array $b): int => strnatcasecmp($a['codigo'], $b['codigo']));
    return $ambientes;
}

/** Escreve o código sempre do mesmo jeito: "f 01" e "F-1" viram F1, para a mesma sala não entrar duas vezes. */
function codigo_do_ambiente(string $digitado): string
{
    $codigo = mb_strtoupper(str_replace([' ', '-'], '', $digitado));
    return preg_replace('/^([A-Z])0+(?=\d)/', '$1', $codigo);
}

/** Problemas por campo: os comuns e o formato do código. */
function problemas_do_ambiente(array $dados): array
{
    $erros = problemas_dos_campos(campos_ambiente(), $dados);
    if (!isset($erros['codigo']) && !preg_match('/^[A-Z][1-9]\d{0,2}$/D', $dados['codigo'])) {
        $erros['codigo'] = 'Use a letra do prédio e o número da sala, como F1.';
    }
    return $erros;
}
