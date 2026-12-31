# Menu e cadastro de docentes

Menu lateral, lista de docentes, ficha com todos os dados, alteração e inclusão.

## O que foi implementado

- **Menu sanduíche** à esquerda. O navegador guarda em um cookie se ele ficou aberto ou fechado.
- **Lista** com nome de guerra, status, função e e-mail. A linha inteira abre a ficha. Quem não exerce função aparece com o campo em branco.
- **Ficha** só para leitura, com o botão "Alterar dados". Separar as duas telas evita mudança sem querer.
- **Formulário** único para incluir e alterar.

Diretor, Administrador, Desenvolvedor e Coordenador usam essas páginas. O servidor confere o perfil em cada uma delas; esconder o item do menu é só conforto.

## Como funciona

Os campos do docente são descritos uma única vez, em `grupos_docente()`, no arquivo `app/docentes.php`: rótulo, tipo, tamanho, opções e texto de ajuda. A ficha, o formulário, a validação e o SQL usam essa mesma descrição, então não divergem. Um campo novo exige a coluna no banco e uma linha ali. A leitura e a validação, comuns a qualquer cadastro, ficam em `app/campos.php`.

Como o rótulo é só apresentação, mudar o nome de um campo na tela não altera o banco. Foi o caso de "Tipo de aula", que virou "Sigla da área de contratação/atuação": a coluna continua `tipo_aula`, e o histórico antigo aparece com o nome novo.

Ao salvar:

1. O sistema lê só os campos conhecidos e ignora qualquer outro que venha do navegador.
2. Valida cada um: obrigatório, tamanho, opção existente, data real, IA não maior que LA.
3. Abre uma transação, trava a linha do docente e grava.

## Duas pessoas na mesma ficha

O formulário leva um resumo (hash) dos dados que estavam na tela. Na gravação, o sistema compara esse resumo com o que está no banco. Se for diferente, alguém alterou a ficha nesse meio tempo: nada é gravado e a pessoa é avisada. É o controle de concorrência otimista, que não bloqueia ninguém enquanto a tela está aberta.

## Decisões

| Decisão | Motivo |
|---|---|
| Repetição de e-mail e de nome de guerra barrada pela chave única | Consultar antes de gravar deixaria uma brecha entre os dois passos |
| Campos livres sugerem valores já usados | Evita grafias diferentes para o mesmo concurso ou área |
| LA e IA limitados a 40 | Trava contra erro de digitação; não é a norma de carga docente |
| Endereço do CSS com a data do arquivo | Depois de uma atualização, o navegador não usa a cópia antiga |
