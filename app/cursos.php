<?php
// Cadastro de cursos: definição dos campos, consulta e gravação. O que é comum aos cadastros fica em app/cadastros.php.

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

/** Inclui o curso ($id null) ou altera um existente. Devolve o mesmo que gravar_registro(). */
function gravar_curso(?int $id, array $dados, string $versao, array $autor): array
{
    $conferir = function (?array $atual) use ($dados): array {
        $permitidos = coordenadores_disponiveis($atual['coordenador_id'] ?? null);
        return $dados['coordenador_id'] === '' || isset($permitidos[$dados['coordenador_id']])
            ? [] : ['coordenador_id' => 'O coordenador precisa ser um docente efetivo da lista.'];
    };
    return gravar_registro('curso', $id, campos_curso(), $dados, $versao, $autor, ['codigo' => 'código', 'apelido' => 'apelido'], $conferir);
}
