<?php
// Documentação e diário: lê os arquivos Markdown de docs/ e converte em HTML.

declare(strict_types=1);

/** Páginas de uma pasta de docs/: nome sem extensão => ['titulo', 'resumo', 'texto' sem o título]. */
function listar_textos(string $pasta): array
{
    $textos = [];
    foreach (glob(__DIR__ . "/../docs/$pasta/*.md") ?: [] as $arquivo) {
        $partes = preg_split('/\R{2,}/', trim((string) file_get_contents($arquivo)), 3);
        $textos[basename($arquivo, '.md')] = [
            'titulo' => ltrim($partes[0], '# '),
            'resumo' => $partes[1] ?? '',
            'texto'  => $partes[2] ?? '',
        ];
    }
    return $textos;
}

/** Caminho do diagrama em docs/diagramas/, ou null. O nome precisa estar na pasta: nunca vira caminho. */
function arquivo_do_diagrama(string $nome): ?string
{
    foreach (glob(__DIR__ . '/../docs/diagramas/*.svg') ?: [] as $arquivo) {
        if (basename($arquivo, '.svg') === $nome) {
            return $arquivo;
        }
    }
    return null;
}

/**
 * Converte o Markdown usado em docs/: títulos, parágrafos, listas, tabelas, blocos de código,
 * diagramas, negrito, código e links. O texto é escapado antes, então HTML no arquivo aparece como texto.
 */
function markdown(string $texto): string
{
    $html = '';
    $linhas = preg_split('/\R/', $texto);
    for ($i = 0, $total = count($linhas); $i < $total;) {
        $linha = $linhas[$i];

        if (trim($linha) === '') {
            $i++;
        } elseif (str_starts_with($linha, '```')) {
            $codigo = [];
            for ($i++; $i < $total && !str_starts_with($linhas[$i], '```'); $i++) {
                $codigo[] = $linhas[$i];
            }
            $i++;
            $html .= '<pre><code>' . e(implode("\n", $codigo)) . "</code></pre>\n";
        } elseif (preg_match('/^(#{2,4}) +(.+)$/', $linha, $achou)) {
            $nivel = strlen($achou[1]);
            $html .= "<h$nivel>" . markdown_linha($achou[2]) . "</h$nivel>\n";
            $i++;
        } elseif (preg_match('/^!\[([^\]]+)\]\(\.\.\/diagramas\/([a-z-]+)\.svg\)$/', $linha, $achou)) {
            // O endereço ../diagramas/ faz o mesmo arquivo mostrar a imagem também no GitHub
            $legenda = e($achou[1]);
            $endereco = "diagrama.php?nome=$achou[2]";
            $html .= "<figure class=\"diagrama\"><a href=\"$endereco\"><img src=\"$endereco\" alt=\"$legenda\"></a>"
                . "<figcaption>$legenda. <a href=\"$endereco\">Abrir em tamanho real</a></figcaption></figure>\n";
            $i++;
        } elseif (str_starts_with($linha, '|')) {
            $html .= '<div class="tabela"><table>';
            for ($n = 0; $i < $total && str_starts_with($linhas[$i], '|'); $i++, $n++) {
                if ($n === 1) {
                    continue;    // a linha |---|---| só separa o cabeçalho
                }
                $tag = $n === 0 ? 'th' : 'td';
                $celulas = array_map(trim(...), explode('|', trim($linhas[$i], "| \t")));
                $html .= '<tr>' . implode('', array_map(
                    fn(string $celula): string => "<$tag>" . markdown_linha($celula) . "</$tag>",
                    $celulas
                )) . '</tr>';
            }
            $html .= "</table></div>\n";
        } elseif (preg_match('/^(-|\d+\.) +/', $linha, $achou)) {
            $marca = $achou[1] === '-' ? '/^- +(.+)$/' : '/^\d+\. +(.+)$/';
            $tag = $achou[1] === '-' ? 'ul' : 'ol';
            $html .= "<$tag>";
            for (; $i < $total && preg_match($marca, $linhas[$i], $item); $i++) {
                $html .= '<li>' . markdown_linha($item[1]) . '</li>';
            }
            $html .= "</$tag>\n";
        } else {
            $paragrafo = [];
            do {
                $paragrafo[] = trim($linhas[$i++]);
            } while ($i < $total && trim($linhas[$i]) !== '' && !preg_match('/^(#{2,4} |\||```|- |\d+\. |!\[)/', $linhas[$i]));
            $html .= '<p>' . markdown_linha(implode(' ', $paragrafo)) . "</p>\n";
        }
    }
    return $html;
}

function markdown_linha(string $texto): string
{
    // Separa os trechos `assim`: dentro deles, asteriscos e colchetes são só texto
    $html = '';
    foreach (preg_split('/(`[^`]+`)/', $texto, -1, PREG_SPLIT_DELIM_CAPTURE) as $trecho) {
        if (preg_match('/^`([^`]+)`$/', $trecho, $achou)) {
            $html .= '<code>' . e($achou[1]) . '</code>';
            continue;
        }
        $trecho = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($trecho));
        $html .= preg_replace('/\[([^\]]+)\]\((https:\/\/[^\s)]+)\)/', '<a href="$2">$1</a>', $trecho);
    }
    return $html;
}
