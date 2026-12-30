<?php
// Cadastro de docentes: definição dos campos, consulta, validação e gravação.

declare(strict_types=1);

const SIM_NAO = ['1' => 'Sim', '0' => 'Não'];
const AULAS_MAXIMO = 40;    // trava contra erro de digitação, não é a norma de carga docente

/**
 * Campos que a ficha mostra e altera, em grupos e na ordem da tela. A ficha, o formulário,
 * a validação e o SQL saem daqui: campo novo na tabela entra em um lugar só.
 * As opções e os tamanhos repetem os da tabela (banco/01_docentes.sql).
 */
function grupos_docente(): array
{
    $lista = fn(string ...$opcoes): array => array_combine($opcoes, $opcoes);

    return [
        'Identificação' => [
            'nome'        => ['rotulo' => 'Nome completo', 'max' => 120],
            'nome_guerra' => ['rotulo' => 'Nome de guerra', 'max' => 60, 'ajuda' => 'Como a pessoa é conhecida no campus. Não pode repetir.'],
            'email'       => ['rotulo' => 'E-mail institucional', 'max' => 120, 'tipo' => 'email', 'ajuda' => 'É também o usuário de quem tem acesso ao SAPAHO.'],
        ],
        'Vida funcional' => [
            'vinculo'    => ['rotulo' => 'Vínculo', 'opcoes' => $lista('Efetivo', 'Substituto'), 'padrao' => 'Efetivo'],
            'data_posse' => ['rotulo' => 'Data da posse', 'tipo' => 'date', 'ajuda' => 'Para substituto, o início do contrato.'],
            'cargo'      => ['rotulo' => 'Cargo', 'max' => 60, 'sugerir' => true, 'padrao' => 'Professor EBTT'],
            'funcao'     => ['rotulo' => 'Função', 'max' => 40, 'sugerir' => true, 'opcional' => true, 'ajuda' => 'Deixe em branco se não exerce função.'],
            'status'     => ['rotulo' => 'Status', 'opcoes' => $lista('Ativo', 'Institucional', 'Capacitação', 'Saúde', 'Direção'), 'padrao' => 'Ativo'],
        ],
        // Só para vínculo Substituto; para efetivo, o campo fica vazio e a ficha não mostra o grupo
        'Substituição' => [
            'titular_id' => ['rotulo' => 'Titular', 'opcoes' => nomes_docentes(), 'opcional' => true, 'ajuda' => 'Aparecem os efetivos afastados (status diferente de Ativo) que ainda não têm substituto.'],
        ],
        'Formação e concurso' => [
            'titulacao'         => ['rotulo' => 'Titulação', 'opcoes' => $lista('Graduação', 'Especialista', 'Mestrado', 'Doutorado')],
            'area_conhecimento' => ['rotulo' => 'Área do conhecimento', 'max' => 60, 'sugerir' => true],
            'concurso'          => ['rotulo' => 'Concurso', 'max' => 60, 'sugerir' => true],
            'tipo_aula'         => ['rotulo' => 'Sigla da área de contratação/atuação', 'max' => 10, 'sugerir' => true, 'ajuda' => 'Como MAT ou INFAR, conforme o concurso.'],
        ],
        'Carga de aulas' => [
            'regime' => ['rotulo' => 'Regime de trabalho', 'opcoes' => $lista('20h', '40h', 'RDE')],
            'la'     => ['rotulo' => 'LA (máximo de aulas)', 'tipo' => 'number'],
            'ia'     => ['rotulo' => 'IA (aulas descontadas)', 'tipo' => 'number', 'padrao' => '0', 'ajuda' => 'AR, as aulas reais, é calculada: LA menos IA.'],
        ],
        'Semestre' => [
            'atuando'        => ['rotulo' => 'Atuando no semestre', 'opcoes' => SIM_NAO, 'padrao' => '1'],
            'dispensado_pit' => ['rotulo' => 'Dispensado do PIT', 'opcoes' => SIM_NAO, 'padrao' => '0'],
            'observacao'     => ['rotulo' => 'Observação', 'max' => 255, 'opcional' => true],
        ],
        // Só para PERFIS_TESTE; os outros perfis não veem o grupo, e o valor gravado não muda
        'Teste' => [
            'teste' => ['rotulo' => 'Docente de teste', 'opcoes' => SIM_NAO, 'padrao' => '0', 'ajuda' => 'De teste, não conta na lista de docentes nem no dashboard.'],
        ],
    ];
}

/** Os mesmos campos, sem os grupos. */
function campos_docente(): array
{
    return array_merge(...array_values(grupos_docente()));
}

/** Efetivos da lista. Os substitutos vêm de listar_substitutos(), e os de teste, de listar_docentes_de_teste(). */
function listar_docentes(): array
{
    return buscar_linhas_da_lista("excluido_em IS NULL AND teste = 0 AND vinculo = 'Efetivo'");
}

function listar_docentes_de_teste(): array
{
    return buscar_linhas_da_lista('excluido_em IS NULL AND teste = 1');
}

function listar_docentes_excluidos(bool $comTeste): array
{
    return buscar_linhas_da_lista('excluido_em IS NOT NULL' . ($comTeste ? '' : ' AND teste = 0'));
}

/** $condicao é sempre um texto fixo das funções acima, nunca do navegador. */
function buscar_linhas_da_lista(string $condicao): array
{
    return bd()->query("SELECT id, nome_guerra, status, funcao, email FROM docentes WHERE $condicao ORDER BY nome_guerra")
        ->fetchAll();
}

/** Busca pela visão, que já traz AR, dias e situação calculados. */
function buscar_docente(int $id): ?array
{
    $consulta = bd()->prepare('SELECT * FROM vw_docentes WHERE id = ?');
    $consulta->execute([$id]);
    return $consulta->fetch() ?: null;
}

/**
 * Docente do ?id= da página. Responde 404 e encerra se ele não existe, se foi excluído e a página não
 * aceita, ou se é de teste e quem pede não os vê. A própria ficha a pessoa sempre vê.
 */
function docente_da_pagina(array $usuario, bool $aceitaExcluido = false): array
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $docente = is_int($id) ? buscar_docente($id) : null;
    if ($docente === null || ($docente['excluido_em'] !== null && !$aceitaExcluido)
        || ((int) $docente['teste'] === 1 && $docente['id'] !== $usuario['id'] && !tem_perfil($usuario, PERFIS_TESTE))) {
        http_response_code(404);
        topo_interno('Docente não encontrado', $usuario, 'docentes');
        echo '<h1>Docente não encontrado</h1><p><a href="docentes.php">Voltar para a lista de docentes</a></p>';
        rodape();
        exit;
    }
    return $docente;
}

/** Valores já usados em cada campo de texto livre, para sugerir a mesma grafia em vez de criar outra. */
function sugestoes_docente(): array
{
    $sugestoes = [];
    foreach (campos_docente() as $nome => $campo) {
        if (isset($campo['sugerir'])) {
            // $nome vem da lista acima, nunca do navegador
            $sugestoes[$nome] = bd()->query("SELECT DISTINCT $nome FROM docentes WHERE $nome IS NOT NULL AND teste = 0 ORDER BY $nome")
                ->fetchAll(PDO::FETCH_COLUMN);
        }
    }
    return $sugestoes;
}

/** Lê do formulário só os campos conhecidos, sem espaços sobrando. */
function docente_do_formulario(): array
{
    $dados = [];
    foreach (campos_docente() as $nome => $_) {
        $dados[$nome] = trim(preg_replace('/\s+/u', ' ', campo($nome)) ?? '');
    }
    $dados['tipo_aula'] = mb_strtoupper($dados['tipo_aula']);
    if ($dados['vinculo'] !== 'Substituto') {
        $dados['titular_id'] = '';
    }
    return $dados;
}

/** Devolve os problemas por campo; lista vazia quando está tudo certo. */
function problemas_do_docente(array $dados): array
{
    $erros = [];
    foreach (campos_docente() as $nome => $campo) {
        $valor = $dados[$nome];
        $erro = match (true) {
            $valor === ''                    => isset($campo['opcional']) ? null : 'Preencha este campo.',
            isset($campo['opcoes'])          => isset($campo['opcoes'][$valor]) ? null : 'Escolha uma das opções.',
            ($campo['tipo'] ?? '') === 'number' => ctype_digit($valor) && strlen($valor) <= 2 && (int) $valor <= AULAS_MAXIMO
                ? null : 'Use um número inteiro de 0 a ' . AULAS_MAXIMO . '.',
            ($campo['tipo'] ?? '') === 'date'   => data_valida($valor) ? null : 'Confira a data.',
            mb_strlen($valor) > $campo['max']   => "Use até {$campo['max']} caracteres.",
            ($campo['tipo'] ?? '') === 'email'  => email_valido($valor) ? null : 'Confira o e-mail.',
            default                          => null,
        };
        if ($erro !== null) {
            $erros[$nome] = $erro;
        }
    }
    if (!isset($erros['la']) && !isset($erros['ia']) && (int) $dados['ia'] > (int) $dados['la']) {
        $erros['ia'] = 'IA não pode ser maior que LA.';
    }
    if ($dados['vinculo'] === 'Substituto' && $dados['titular_id'] === '') {
        $erros['titular_id'] = 'Escolha quem este docente substitui.';
    }
    return $erros;
}

function data_valida(string $texto): bool
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    // O PHP aceita 2026-02-31 e avança para março; a volta ao texto revela a troca
    return $data !== false && $data->format('Y-m-d') === $texto
        && $texto >= '1950-01-01' && $data <= new DateTimeImmutable('+2 years');
}

/** Resumo dos dados que a pessoa tinha na tela, para perceber se alguém os alterou nesse meio tempo. */
function versao_docente(array $docente): string
{
    $valores = array_map(strval(...), array_intersect_key($docente, campos_docente()));
    ksort($valores);
    return hash('sha256', serialize($valores));
}

/**
 * Inclui o docente ($id null) ou altera um existente, e registra no histórico. Devolve ['id' => ...] quando gravou,
 * ou ['erros' => [...]]; a chave 'geral' é o erro que não pertence a um campo.
 * Na inclusão, $conta = ['senha_hash' => ?string] cria também o acesso ao sistema; null não cria.
 */
function gravar_docente(?int $id, array $dados, string $versao, array $autor, ?array $conta = null): array
{
    $dados = array_map(fn(string $valor): ?string => $valor === '' ? null : $valor, $dados);
    $colunas = array_keys($dados);    // vêm de campos_docente(), nunca do navegador
    $bd = bd();
    $bd->beginTransaction();
    $atual = null;

    try {
        // Titular novo passa pelas regras; o que já estava fica, mesmo que ele tenha voltado a Ativo
        $titularMudou = fn(?array $atual): bool => $dados['titular_id'] !== null
            && (string) ($atual['titular_id'] ?? '') !== $dados['titular_id'];

        if ($id === null) {
            if ($titularMudou(null) && ($problema = problema_do_titular((int) $dados['titular_id'], null, $dados['teste'] === '1')) !== null) {
                $bd->rollBack();
                return ['erros' => ['titular_id' => $problema]];
            }
            $bd->prepare(
                'INSERT INTO docentes (' . implode(', ', $colunas) . ')
                 VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')'
            )->execute(array_values($dados));
            $id = (int) $bd->lastInsertId();
        } else {
            // A trava na linha faz a comparação e a gravação valerem como um passo só
            $consulta = $bd->prepare('SELECT * FROM docentes WHERE id = ? FOR UPDATE');
            $consulta->execute([$id]);
            $atual = $consulta->fetch();
            if (!$atual || $atual['excluido_em'] !== null || !hash_equals(versao_docente($atual), $versao)) {
                $bd->rollBack();
                return ['erros' => ['geral' => 'Outra pessoa alterou ou excluiu esta ficha enquanto você editava, e nada foi gravado. Abra a ficha de novo para ver os dados atuais.']];
            }

            // Quem tem substituto é titular: precisa ser efetivo, e os dois são de teste ou nenhum é
            $testeMudou = $dados['teste'] !== (string) $atual['teste'];
            if (($dados['vinculo'] === 'Substituto' || $testeMudou) && ($substituto = substituto_de($id)) !== null) {
                $bd->rollBack();
                return ['erros' => [$testeMudou ? 'teste' : 'vinculo' => "{$substituto['nome_guerra']} está no lugar deste docente. Encerre antes esse vínculo."]];
            }

            if (($titularMudou($atual) || ($testeMudou && $dados['titular_id'] !== null))
                && ($problema = problema_do_titular((int) $dados['titular_id'], $id, $dados['teste'] === '1')) !== null) {
                $bd->rollBack();
                return ['erros' => ['titular_id' => $problema]];
            }

            // O e-mail é o login e recebe o código que troca a senha. Sem esta regra, um Coordenador
            // poderia pôr o próprio e-mail na ficha de um Diretor e entrar como ele.
            if ($dados['email'] !== $atual['email'] && !tem_perfil($autor, PERFIS_ACESSO)
                && tem_perfil(buscar_acesso($id), PERFIS_ACESSO)) {
                $bd->rollBack();
                return ['erros' => ['email' => 'Só Diretor, Administrador ou Desenvolvedor troca o e-mail de quem tem um desses perfis.']];
            }

            $bd->prepare('UPDATE docentes SET ' . implode(' = ?, ', $colunas) . ' = ? WHERE id = ?')
                ->execute([...array_values($dados), $id]);

            if ($dados['email'] !== $atual['email']) {
                // O código pendente foi para o endereço antigo, que não responde mais por esta conta
                $bd->prepare('UPDATE codigos_acesso SET usado_em = NOW() WHERE docente_id = ? AND usado_em IS NULL')
                    ->execute([$id]);
            }
        }
        // Relê o que ficou gravado: o histórico compara banco com banco, não com o texto digitado
        $consulta = $bd->prepare('SELECT * FROM docentes WHERE id = ?');
        $consulta->execute([$id]);
        registrar_alteracao($id, (int) $autor['id'], $atual === null ? 'Inclusão' : 'Alteração', campos_docente(), $atual, $consulta->fetch());
        if ($atual === null && $conta !== null) {
            criar_conta($id, $conta['senha_hash'], (int) $autor['id']);
        }
        $bd->commit();
        return ['id' => $id];
    } catch (PDOException $erro) {
        $bd->rollBack();
        // 1062: chave única repetida. Deixar o banco decidir evita a corrida entre consultar e gravar.
        if (($erro->errorInfo[1] ?? null) !== 1062) {
            throw $erro;
        }
        [$campo, $rotulo] = str_contains($erro->getMessage(), 'uk_docentes_email')
            ? ['email', 'este e-mail'] : ['nome_guerra', 'este nome de guerra'];
        $consulta = $bd->prepare("SELECT excluido_em IS NOT NULL FROM docentes WHERE $campo = ?");
        $consulta->execute([$dados[$campo]]);
        return ['erros' => [$campo => (int) $consulta->fetchColumn() === 1
            ? "Um docente excluído tem $rotulo. Restaure-o em \"Docentes excluídos\" em vez de incluir outro."
            : "Já existe um docente com $rotulo."]];
    }
}

/** Quem recebe os avisos de dado errado. Sem 'divergencias' na configuração, é o remetente do sistema. */
function email_divergencias(): string
{
    return config('email')['divergencias'] ?? config('email')['remetente'];
}

/** Link que abre o programa de e-mail da pessoa com a mensagem começada. */
function link_divergencia(array $docente): string
{
    $assunto = "SAPAHO: dado divergente na ficha de {$docente['nome_guerra']}";
    $texto = "Docente: {$docente['nome']}\r\n\r\nCampo com erro: \r\nInformação correta: \r\n";
    return 'mailto:' . email_divergencias() . '?subject=' . rawurlencode($assunto) . '&body=' . rawurlencode($texto);
}

/** Dias desde a posse. Antes dela, a conta do banco é negativa. */
function mostrar_dias(int $dias): string
{
    return $dias < 0 ? 'Posse futura' : number_format($dias, 0, ',', '.');
}

/** Texto de um campo para a ficha: opção por extenso, data no formato brasileiro, traço quando vazio. */
function mostrar_campo(array $campo, mixed $valor): string
{
    $valor = (string) $valor;
    return match (true) {
        $valor === ''                     => '–',
        isset($campo['opcoes'])           => $campo['opcoes'][$valor] ?? $valor,
        ($campo['tipo'] ?? '') === 'date' => date('d/m/Y', strtotime($valor)),
        default                           => $valor,
    };
}
