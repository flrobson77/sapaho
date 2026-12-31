<?php
// Números do dashboard de ambientes: quantos estudantes cabem no campus em um mesmo período.

declare(strict_types=1);

const COLUNAS_AMBIENTES = ['codigo' => 'Sala', 'tipo' => 'Tipo', 'descricao' => 'Descrição', 'lugares' => 'Lugares'];
const GRUPOS_DA_OCUPACAO = ['Salas de aula', 'Laboratórios e oficinas', 'Auditórios'];

/** As listas por trás dos números, como em listas_do_dashboard(). A ocupação só conta GRUPOS_DA_OCUPACAO. */
function listas_de_ambientes(): array
{
    $ambientes = [];
    foreach (listar_ambientes() as $grupo => $itens) {
        foreach ($itens as $ambiente) {
            $ambiente['grupo'] = $ambiente['tipo'] === 'Auditório' ? 'Auditórios' : $grupo;
            $ambiente['predio'] = predio_do_ambiente($ambiente['codigo']);
            $ambientes[] = $ambiente;
        }
    }

    $listas = [];
    $criar = function (string $chave, string $titulo, string $ancora, callable $filtro) use (&$listas, $ambientes): void {
        $listas[$chave] = [
            'titulo'  => $titulo,
            'ancora'  => $ancora,
            'colunas' => ['tipo', 'descricao', 'lugares'],
            'itens'   => array_values(array_filter($ambientes, $filtro)),
            'pagina'  => 'dashboard-ambientes-lista.php',
        ];
    };
    $conta = fn(array $a): bool => in_array($a['grupo'], GRUPOS_DA_OCUPACAO, true);

    $criar('ocupacao', 'Ocupação máxima em um período', 'totais', $conta);
    $criar('fora', 'Ambientes fora da ocupação máxima', 'totais', fn(array $a): bool => !$conta($a));
    foreach (GRUPOS_DA_OCUPACAO as $grupo) {
        $criar("grupo-$grupo", $grupo, 'grupos', fn(array $a): bool => $a['grupo'] === $grupo);
    }
    $laboratorios = $listas['grupo-Laboratórios e oficinas']['itens'];
    foreach (array_unique(array_column($laboratorios, 'tipo')) as $tipo) {
        $criar("tipo-$tipo", $tipo, 'laboratorios', fn(array $a): bool => $a['tipo'] === $tipo);
    }
    $predios = array_unique(array_column($listas['ocupacao']['itens'], 'predio'));
    usort($predios, fn(string $a, string $b): int => ($a === '') <=> ($b === '') ?: $a <=> $b);    // sem prédio, no fim
    foreach ($predios as $predio) {
        $criar("predio-$predio", $predio === '' ? 'Sem prédio no código' : "Prédio $predio", 'predios', fn(array $a): bool => $conta($a) && $a['predio'] === $predio);
    }
    return $listas;
}

/** Letra do prédio em um código como F1. Vazia no ambiente cadastrado pelo nome. */
function predio_do_ambiente(string $codigo): string
{
    return preg_match('/^[A-Z](?=\d+$)/D', $codigo, $partes) ? $partes[0] : '';
}

function somar_lugares(array $lista): int
{
    return array_sum(array_column($lista['itens'], 'lugares'));
}
