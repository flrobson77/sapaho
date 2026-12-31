# Histórico de alterações e visão do docente

Quem mudou o quê, quando, e o que o docente comum enxerga.

## O que foi implementado

- Cada inclusão, alteração, exclusão, restauração e mudança de perfil fica registrada com autor, data, valor anterior e valor novo.
- O histórico completo aparece no fim da ficha.
- A página inicial mostra as 10 últimas alterações logo depois do login. O docente vê só as da própria ficha; os perfis de gestão veem as de todos.
- O docente comum abre apenas a própria ficha, sem alterar. Nela há um link que inicia um e-mail para avisar de algum dado errado.

## Como funciona

São duas tabelas, criadas por `banco/04_historico.sql` e estendidas aos cursos por `banco/08_cursos.sql` e aos ambientes por `banco/18_ambientes.sql`:

| Tabela | Uma linha para cada |
|---|---|
| `alteracoes` | Gravação: de qual docente, curso ou ambiente, quem gravou, a ação e o momento |
| `alteracao_campos` | Campo que mudou naquela gravação, com o valor de antes e o de depois |

O registro é gravado na mesma transação que altera o docente. Ou o banco guarda as duas coisas, ou nenhuma: não existe alteração sem registro, nem registro de algo que falhou. Essa propriedade se chama atomicidade.

Depois do `UPDATE`, o sistema lê a linha de novo e compara o banco de antes com o de depois. Salvar sem mudar nada não gera registro.

## Um histórico para tudo

A tabela se chamava `alteracoes_docente`. Com os cursos, virou `alteracoes`, com uma coluna para cada tipo: `docente_id`, `curso_id` e, depois, `ambiente_id`. Uma restrição do banco exige que só uma esteja preenchida.

A outra opção seria um par tipo e id genérico. Ela dispensaria colunas novas, mas nenhuma chave estrangeira apontaria para tabelas diferentes, e o banco aceitaria o histórico de um curso que não existe.

Para dar histórico a um cadastro novo, bastam a coluna, uma linha em `ALVOS_HISTORICO` e os campos dele em `campos_do_historico()`.

## Permissão do docente comum

Em `docente.php`, o sistema compara o número pedido no endereço com o da pessoa conectada antes de consultar o banco. Trocar o número no endereço resulta em "Acesso restrito", sem revelar nem se a outra ficha existe. Essa falha, quando ocorre, é conhecida como IDOR.

## Limite conhecido

O que for alterado direto no banco, pelo phpMyAdmin, não passa pelo sistema e não entra no histórico.
