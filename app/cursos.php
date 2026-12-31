<?php
// Cadastro de cursos: definição dos campos, consulta, gravação e exclusão.

declare(strict_types=1);

const TIPOS_CURSO = ['Educação Básica', 'Licenciatura', 'Outros'];
const MODALIDADES_ENSINO = [
    'Técnico Integrado', 'Técnico Concomitante/Subsequente', 'Tecnologia', 'Licenciatura', 'Graduação', 'Bacharelado', 'Especialização',
];
const NATUREZAS_PARTICIPACAO = ['Presencial', 'EAD'];
const PERIODOS_OFERTA = ['Matutino', 'Vespertino', 'Noturno', 'Integral'];    // os mesmos do SET no banco
const TIPOS_OFERTA = ['Semestral', 'Anual'];
const SITUACOES_OFERTA = ['Ativo', 'Em extinção', 'Pausado'];
const VAGAS_MAXIMO = 999;    // trava contra erro de digitação

/** Campos da ficha e do formulário, com os nomes usados no SUAP. Os tamanhos repetem os da tabela (banco/08 a 14). */
function campos_curso(): array
{
    return [
        'codigo'                => ['rotulo' => 'Código', 'max' => 20, 'ajuda' => 'O mesmo do SUAP. Não pode repetir.'],
        'descricao'             => ['rotulo' => 'Descrição', 'max' => 150],
        'apelido'               => ['rotulo' => 'Apelido', 'max' => 30, 'ajuda' => 'Nome curto pelo qual o curso é conhecido. Não pode repetir.'],
        'tipo_curso'            => ['rotulo' => 'Tipo de curso', 'opcoes' => opcoes(...TIPOS_CURSO), 'ajuda' => 'Agrupa os cursos nas estatísticas.'],
        'modalidade_ensino'     => ['rotulo' => 'Modalidade de ensino', 'opcoes' => opcoes(...MODALIDADES_ENSINO)],
        'natureza_participacao' => ['rotulo' => 'Natureza de participação', 'opcoes' => opcoes(...NATUREZAS_PARTICIPACAO)],
        'periodo_oferta'        => ['rotulo' => 'Período da oferta', 'opcoes' => opcoes(...PERIODOS_OFERTA), 'varias' => true,
                                    'ajuda' => 'Marque todos em que o curso tem turmas. No EAD, o período dos encontros.'],
        'tipo_oferta'           => ['rotulo' => 'Tipo de oferta', 'opcoes' => opcoes(...TIPOS_OFERTA)],
        'situacao_oferta'       => ['rotulo' => 'Situação da oferta', 'opcoes' => opcoes(...SITUACOES_OFERTA)],
        'vagas'                 => ['rotulo' => 'Vagas ofertadas', 'tipo' => 'number', 'maximo' => VAGAS_MAXIMO,
                                    'ajuda' => 'Em cada processo seletivo. Use 0 se o curso não abre vagas novas.'],
        'coordenador_id'        => ['rotulo' => 'Coordenador', 'opcoes' => nomes_docentes(), 'opcional' => true, 'vazio' => 'Sem coordenador',
                                    'ajuda' => 'Aparecem os docentes efetivos. Indicar aqui não muda o perfil de usuário da pessoa.'],
    ];
}

/** Cursos da lista ou, com $excluidos, os que saíram dela. */
function listar_cursos(bool $excluidos = false): array
{
    return bd()->query(
        'SELECT c.id, c.codigo, c.descricao, c.apelido, c.modalidade_ensino, c.natureza_participacao, c.periodo_oferta, c.tipo_oferta, c.situacao_oferta, c.vagas,
                d.nome_guerra AS coordenador, d.excluido_em IS NOT NULL AS coordenador_excluido
           FROM cursos c LEFT JOIN docentes d ON d.id = c.coordenador_id
          WHERE c.excluido_em IS ' . ($excluidos ? 'NOT NULL' : 'NULL') . '
          ORDER BY c.descricao, c.codigo'
    )->fetchAll();
}

/** Natureza, períodos e tipo de oferta em uma linha, para a lista. */
function resumo_da_oferta(array $curso): string
{
    $partes = [$curso['natureza_participacao'], ...explode(',', $curso['periodo_oferta'] ?? ''), $curso['tipo_oferta']];
    return implode(', ', array_filter($partes));
}

/** Curso do ?id= da página. Responde 404 e encerra se ele não existe, ou se foi excluído e a página não aceita. */
function curso_da_pagina(array $usuario, bool $aceitaExcluido = false): array
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $curso = false;
    if (is_int($id)) {
        $consulta = bd()->prepare('SELECT * FROM cursos WHERE id = ?');
        $consulta->execute([$id]);
        $curso = $consulta->fetch();
    }
    if (!$curso || ($curso['excluido_em'] !== null && !$aceitaExcluido)) {
        http_response_code(404);
        topo_interno('Curso não encontrado', $usuario, 'cursos');
        echo '<h1>Curso não encontrado</h1><p><a href="cursos.php">Voltar para a lista de cursos</a></p>';
        rodape();
        exit;
    }
    return $curso;
}

/** Quem pode coordenar: efetivos da lista. O coordenador atual continua na lista, mesmo que já tenha saído dela. */
function coordenadores_disponiveis(?int $coordenadorAtual): array
{
    $consulta = bd()->prepare(
        "SELECT id, CONCAT(nome_guerra, IF(excluido_em IS NULL, '', ' (excluído)')) FROM docentes
          WHERE id = ? OR (vinculo = 'Efetivo' AND excluido_em IS NULL AND teste = 0)
          ORDER BY nome_guerra"
    );
    $consulta->execute([$coordenadorAtual ?? 0]);
    return $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Descrição dos cursos da lista que o docente coordena. */
function cursos_coordenados(int $docenteId): array
{
    $consulta = bd()->prepare('SELECT descricao FROM cursos WHERE coordenador_id = ? AND excluido_em IS NULL ORDER BY descricao');
    $consulta->execute([$docenteId]);
    return $consulta->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Inclui o curso ($id null) ou altera um existente, e registra no histórico. Devolve ['id' => ...] quando gravou,
 * ou ['erros' => [...]]; a chave 'geral' é o erro que não pertence a um campo.
 */
function gravar_curso(?int $id, array $dados, string $versao, array $autor): array
{
    $dados = array_map(fn(string $valor): ?string => $valor === '' ? null : $valor, $dados);
    $colunas = array_keys($dados);    // vêm de campos_curso(), nunca do navegador
    $bd = bd();
    $bd->beginTransaction();
    $atual = null;

    try {
        if ($id !== null) {
            // A trava na linha faz a comparação e a gravação valerem como um passo só
            $atual = travar_curso($id);
            if ($atual === null || $atual['excluido_em'] !== null
                || !hash_equals(versao_dos_campos(campos_curso(), $atual), $versao)) {
                $bd->rollBack();
                return ['erros' => ['geral' => 'Outra pessoa alterou ou excluiu este curso enquanto você editava, e nada foi gravado. Abra o curso de novo para ver os dados atuais.']];
            }
        }
        if ($dados['coordenador_id'] !== null
            && !isset(coordenadores_disponiveis($atual['coordenador_id'] ?? null)[$dados['coordenador_id']])) {
            $bd->rollBack();
            return ['erros' => ['coordenador_id' => 'O coordenador precisa ser um docente efetivo da lista.']];
        }

        if ($id === null) {
            $bd->prepare(
                'INSERT INTO cursos (' . implode(', ', $colunas) . ')
                 VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')'
            )->execute(array_values($dados));
            $id = (int) $bd->lastInsertId();
        } else {
            $bd->prepare('UPDATE cursos SET ' . implode(' = ?, ', $colunas) . ' = ? WHERE id = ?')
                ->execute([...array_values($dados), $id]);
        }
        registrar_alteracao('curso', $id, (int) $autor['id'], $atual === null ? 'Inclusão' : 'Alteração', campos_curso(), $atual, travar_curso($id));
        $bd->commit();
        return ['id' => $id];
    } catch (PDOException $erro) {
        $bd->rollBack();
        // 1062: chave única repetida. Deixar o banco decidir evita a corrida entre consultar e gravar.
        if (($erro->errorInfo[1] ?? null) !== 1062) {
            throw $erro;
        }
        return ['erros' => problemas_de_repeticao($id, $dados)];
    }
}

/** Diz qual campo único, código ou apelido, já pertence a outro curso. */
function problemas_de_repeticao(?int $id, array $dados): array
{
    $erros = [];
    foreach (['codigo' => 'código', 'apelido' => 'apelido'] as $coluna => $nome) {
        $consulta = bd()->prepare("SELECT excluido_em IS NOT NULL FROM cursos WHERE $coluna = ? AND id <> ?");
        $consulta->execute([$dados[$coluna], $id ?? 0]);
        $excluido = $consulta->fetchColumn();
        if ($excluido !== false) {
            $erros[$coluna] = (int) $excluido === 1
                ? "Um curso excluído tem este $nome. Restaure-o em \"Cursos excluídos\" ou use outro $nome."
                : "Já existe um curso com este $nome.";
        }
    }
    // Vazio só se o outro curso mudou entre a recusa e esta consulta
    return $erros ?: ['geral' => 'O código ou o apelido estava em uso por outro curso, e nada foi gravado. Salve de novo.'];
}

/** Lê o curso e o trava até o fim da transação. */
function travar_curso(int $id): ?array
{
    $consulta = bd()->prepare('SELECT * FROM cursos WHERE id = ? FOR UPDATE');
    $consulta->execute([$id]);
    return $consulta->fetch() ?: null;
}

/** Tira o curso da lista ou o devolve a ela. A linha nunca sai do banco. Devolve o problema, ou null se gravou. */
function mudar_exclusao_curso(int $id, array $autor, bool $excluir): ?string
{
    $bd = bd();
    $bd->beginTransaction();
    try {
        $marca = $bd->prepare(
            $excluir ? 'UPDATE cursos SET excluido_em = NOW() WHERE id = ? AND excluido_em IS NULL'
                     : 'UPDATE cursos SET excluido_em = NULL WHERE id = ? AND excluido_em IS NOT NULL'
        );
        $marca->execute([$id]);
        if ($marca->rowCount() !== 1) {
            $bd->rollBack();
            return 'Outra pessoa já fez isso. Volte para a lista para ver a situação atual.';
        }
        registrar_alteracao('curso', $id, (int) $autor['id'], $excluir ? 'Exclusão' : 'Restauração', [], null, []);
        $bd->commit();
        return null;
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
}
