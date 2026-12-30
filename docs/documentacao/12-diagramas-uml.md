# Diagramas UML

Quem usa o sistema, como o código se divide, onde ele roda e o passo a passo de duas operações.

## Casos de uso

![Casos de uso por perfil](../diagramas/uml-casos-de-uso.svg)

A seta de ponta vazia é herança: o Coordenador faz tudo o que o Docente faz, e o Diretor, tudo o que o Coordenador faz. O caso com include acontece sempre junto do outro; o com extend, só às vezes.

A herança resume as permissões. No banco, os perfis se acumulam e não formam uma hierarquia, como explica a página Perfis de usuário.

## Módulos do código

![Módulos de app e suas dependências](../diagramas/uml-modulos.svg)

O SAPAHO não usa classes: cada arquivo de `app/` reúne funções de um assunto. A UML tem um estereótipo para isso, o utility, um conjunto de operações sem objeto. O diagrama mostra as operações principais de cada módulo, e a seta tracejada vai de quem usa para quem é usado.

A seta nas duas pontas, como em `docentes` e `historico`, mostra módulos que dependem um do outro. Em PHP isso funciona, porque `app/inicio.php` carrega todos, mas é acoplamento: mexer em um pede conferir o outro.

## Implantação

![Onde cada parte roda](../diagramas/uml-implantacao.svg)

Só `public/` tem endereço na internet. O código chega à hospedagem por `git pull`, e a senha do banco fica só em `config/config.php`, que não vai para o GitHub.

## Sequência: primeiro acesso

![Do pedido do código até a senha nova](../diagramas/uml-sequencia-primeiro-acesso.svg)

Quem esqueceu a senha segue o mesmo caminho.

## Sequência: alterar um docente

![Alteração de uma ficha com controle de versão](../diagramas/uml-sequencia-alterar-docente.svg)

O formulário leva a versão da ficha. Se outra pessoa gravou nesse intervalo, a versão não bate e nada é gravado. É o controle otimista de concorrência: ninguém fica bloqueado enquanto digita, e a trava dura só o instante da gravação.
