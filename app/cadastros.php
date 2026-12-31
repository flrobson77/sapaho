<?php
// O que é igual nos cadastros de cursos e de ambientes: abrir pelo ?id=, gravar com histórico, excluir e restaurar.

declare(strict_types=1);

// Cadastro => nome na tela, no singular e no plural. A tabela, a página da lista e o item do menu têm o mesmo nome.
const CADASTROS = [
    'curso'    => ['nome' => 'curso', 'plural' => 'cursos', 'tabela' => 'cursos'],
    'ambiente' => ['nome' => 'ambiente', 'plural' => 'ambientes', 'tabela' => 'ambientes'],
];

/** Registro do ?id= da página. Responde 404 e encerra se ele não existe, ou se foi excluído e a página não aceita. */
function registro_da_pagina(string $cadastro, array $usuario, bool $aceitaExcluido = false): array
{
    ['nome' => $nome, 'plural' => $plural, 'tabela' => $tabela] = CADASTROS[$cadastro];
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $registro = false;
    if (is_int($id)) {
        $consulta = bd()->prepare("SELECT * FROM $tabela WHERE id = ?");
        $consulta->execute([$id]);
        $registro = $consulta->fetch();
    }
    if (!$registro || ($registro['excluido_em'] !== null && !$aceitaExcluido)) {
        $titulo = ucfirst($nome) . ' não encontrado';
        http_response_code(404);
        topo_interno($titulo, $usuario, $tabela);
        echo '<h1>' . e($titulo) . '</h1><p><a href="' . e($tabela) . '.php">Voltar para a lista de ' . e($plural) . '</a></p>';
        rodape();
        exit;
    }
    return $registro;
}

/** Lê o registro e o trava até o fim da transação. */
function travar_registro(string $cadastro, int $id): ?array
{
    $consulta = bd()->prepare('SELECT * FROM ' . CADASTROS[$cadastro]['tabela'] . ' WHERE id = ? FOR UPDATE');
    $consulta->execute([$id]);
    return $consulta->fetch() ?: null;
}

/**
 * Inclui o registro ($id null) ou altera um existente, e registra no histórico. Devolve ['id' => ...] quando gravou,
 * ou ['erros' => [...]]; a chave 'geral' é o erro que não pertence a um campo.
 * $unicos são as colunas que não repetem, com o nome delas na mensagem. $conferir recebe a linha atual, já travada,
 * e devolve os erros que dependem do banco.
 */
function gravar_registro(string $cadastro, ?int $id, array $campos, array $dados, string $versao, array $autor, array $unicos, ?Closure $conferir = null): array
{
    ['nome' => $nome, 'tabela' => $tabela] = CADASTROS[$cadastro];
    $dados = array_map(fn(string $valor): ?string => $valor === '' ? null : $valor, $dados);
    $colunas = array_keys($dados);    // vêm da definição dos campos, nunca do navegador
    $bd = bd();
    $bd->beginTransaction();
    $atual = null;

    try {
        if ($id !== null) {
            // A trava na linha faz a comparação e a gravação valerem como um passo só
            $atual = travar_registro($cadastro, $id);
            if ($atual === null || $atual['excluido_em'] !== null || !hash_equals(versao_dos_campos($campos, $atual), $versao)) {
                $bd->rollBack();
                return ['erros' => ['geral' => "Outra pessoa alterou ou excluiu este $nome enquanto você editava, e nada foi gravado. Abra o $nome de novo para ver os dados atuais."]];
            }
        }
        $erros = $conferir === null ? [] : $conferir($atual);
        if ($erros !== []) {
            $bd->rollBack();
            return ['erros' => $erros];
        }

        if ($id === null) {
            $bd->prepare(
                "INSERT INTO $tabela (" . implode(', ', $colunas) . ')
                 VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')'
            )->execute(array_values($dados));
            $id = (int) $bd->lastInsertId();
        } else {
            $bd->prepare("UPDATE $tabela SET " . implode(' = ?, ', $colunas) . ' = ? WHERE id = ?')
                ->execute([...array_values($dados), $id]);
        }
        registrar_alteracao($cadastro, $id, (int) $autor['id'], $atual === null ? 'Inclusão' : 'Alteração', $campos, $atual, travar_registro($cadastro, $id));
        $bd->commit();
        return ['id' => $id];
    } catch (PDOException $erro) {
        $bd->rollBack();
        // 1062: chave única repetida. Deixar o banco decidir evita a corrida entre consultar e gravar.
        if (($erro->errorInfo[1] ?? null) !== 1062) {
            throw $erro;
        }
        return ['erros' => problemas_de_repeticao($cadastro, $id, $dados, $unicos)];
    }
}

/** Diz qual campo único já pertence a outro registro. */
function problemas_de_repeticao(string $cadastro, ?int $id, array $dados, array $unicos): array
{
    ['nome' => $nome, 'plural' => $plural, 'tabela' => $tabela] = CADASTROS[$cadastro];
    $erros = [];
    foreach ($unicos as $coluna => $campo) {
        $consulta = bd()->prepare("SELECT excluido_em IS NOT NULL FROM $tabela WHERE $coluna = ? AND id <> ?");
        $consulta->execute([$dados[$coluna], $id ?? 0]);
        $excluido = $consulta->fetchColumn();
        if ($excluido !== false) {
            $erros[$coluna] = (int) $excluido === 1
                ? "Um $nome excluído tem este $campo. Restaure-o em \"" . ucfirst($plural) . " excluídos\" ou use outro $campo."
                : "Já existe um $nome com este $campo.";
        }
    }
    // Vazio só se o outro registro mudou entre a recusa e esta consulta
    return $erros ?: ['geral' => 'Outro ' . $nome . ' usava o mesmo ' . implode(' ou ', $unicos) . ', e nada foi gravado. Salve de novo.'];
}

/** Tira o registro da lista ou o devolve a ela. A linha nunca sai do banco. Devolve o problema, ou null se gravou. */
function mudar_exclusao_registro(string $cadastro, int $id, array $autor, bool $excluir): ?string
{
    $tabela = CADASTROS[$cadastro]['tabela'];
    $bd = bd();
    $bd->beginTransaction();
    try {
        $marca = $bd->prepare(
            $excluir ? "UPDATE $tabela SET excluido_em = NOW() WHERE id = ? AND excluido_em IS NULL"
                     : "UPDATE $tabela SET excluido_em = NULL WHERE id = ? AND excluido_em IS NOT NULL"
        );
        $marca->execute([$id]);
        if ($marca->rowCount() !== 1) {
            $bd->rollBack();
            return 'Outra pessoa já fez isso. Volte para a lista para ver a situação atual.';
        }
        registrar_alteracao($cadastro, $id, (int) $autor['id'], $excluir ? 'Exclusão' : 'Restauração', [], null, []);
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}
