# Diagramas de estados

Por quais situações passam o docente, a substituição, o contrato, a conta e o código de acesso.

## Como ler

O círculo cheio é o início, e o círculo com borda é o fim. Cada seta é uma transição, escrita como evento [condição] / ação.

## Docente efetivo

![Estados do docente efetivo](../diagramas/estados-docente.svg)

A linha tracejada separa duas regiões que correm ao mesmo tempo: o docente está sempre em um status e também em um estágio. O status muda pela mão da gestão. O estágio muda com o tempo e não é gravado, só calculado pela data da posse.

## Titular e substituto

![Estados do titular quanto à substituição](../diagramas/estados-substituicao.svg)

Quando o titular volta a Ativo, o sistema não encerra o vínculo sozinho: quem encerra é a gestão, na ficha do substituto. Um titular também pode já ser incluído como afastado.

## Contrato do substituto

![Períodos do contrato do substituto](../diagramas/estados-contrato.svg)

Os prazos contam do início do contrato. A mudança é só pela data: o sistema supõe que cada renovação foi feita, porque ainda não registra a renovação assinada.

## Conta de acesso

![Estados da conta de acesso](../diagramas/estados-conta.svg)

O losango é uma escolha: ao devolver o acesso, a conta volta ao ponto em que estava, conforme já houvesse senha ou não.

## Código por e-mail

![Estados do código de acesso](../diagramas/estados-codigo.svg)

No banco, usado e cancelado são a mesma coisa, a coluna `usado_em` preenchida. Vencido e esgotado não são gravados: resultam de `expira_em` e `tentativas`. Os códigos com mais de um dia são apagados no pedido seguinte da mesma pessoa.
