# Docentes substitutos

Quem está no lugar de quem, e até quando.

## O que foi implementado

- O substituto aponta para o titular. O campo aparece no formulário quando o vínculo é Substituto.
- A lista tem a seção Substitutos, com titular, situação, próximo prazo e limite. O prazo mais próximo vem primeiro.
- A ficha do titular mostra quem está em seu lugar.

## Regras do titular

- É um docente efetivo com status diferente de Ativo.
- Tem um substituto por vez.
- Enquanto tem substituto, não pode passar a ter vínculo Substituto.
- Se for excluído, a página de exclusão avisa antes, e a lista mostra "(excluído)" em vermelho ao lado do nome.
- Se voltar a Ativo, a lista avisa em vermelho. O vínculo continua até alguém encerrá-lo.

## Prazo do contrato

Conta a partir da data de início do contrato, em períodos de 180 dias, como na planilha:

| Dias de contrato | Situação |
|---|---|
| 0 a 179 | Novo |
| 180 a 359 | Segunda |
| 360 a 539 | Terceira |
| 540 até completar 2 anos | Última |
| A partir de 2 anos | Final |

As datas são calculadas pela visão `vw_docentes` e supõem que cada renovação foi feita. O sistema ainda não registra a renovação assinada.

## Como funciona

`banco/06_substitutos.sql` criou a coluna `titular_id`, uma chave estrangeira da tabela `docentes` para ela mesma. Esse desenho se chama autorrelacionamento. O script também ligou os substitutos já cadastrados, usando o nome do titular que estava na observação.

Ao gravar, o sistema trava a linha do titular antes de conferir se ele está livre. Sem a trava, duas pessoas poderiam ligar dois substitutos ao mesmo titular no mesmo instante.

## Arquivos

`app/substitutos.php` tem as regras, e `public/docentes.php`, a seção da lista.
