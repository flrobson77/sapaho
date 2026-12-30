# Acesso no cadastro e exclusão de docentes

Como a pessoa nova entra no sistema e como alguém sai da lista sem apagar a história.

## Primeiro acesso ao incluir

Diretor, Administrador e Desenvolvedor escolhem, no fim do formulário de inclusão:

- **Enviar código por e-mail:** a conta nasce sem senha. Nada é enviado nesse momento. A pessoa abre "Primeiro acesso", pede o código e cria a senha.
- **Informar uma senha agora:** a conta nasce com a senha digitada, que segue as mesmas regras das outras. O histórico registra que ela foi definida no cadastro e por quem, nunca a senha.

Quando o Coordenador inclui, o docente fica sem acesso até alguém liberar em "Alterar perfil".

A conta é criada na mesma transação do cadastro. Se o e-mail for repetido, por exemplo, não sobra conta sem docente.

## Exclusão

Só Diretor, Administrador e Desenvolvedor excluem. A exclusão pede confirmação, tira a pessoa da lista, encerra o acesso na hora e retira os perfis.

Ela é lógica: `banco/05_exclusao.sql` criou a coluna `excluido_em`, que recebe a data. A linha continua no banco porque o histórico aponta para ela, inclusive nas alterações que a pessoa fez em outras fichas.

Em "Docentes excluídos" é possível consultar a ficha e restaurar. Na restauração, o acesso não volta sozinho.

## Casos tratados

| Situação | Resultado |
|---|---|
| Excluir a si mesmo | Recusado |
| Duas pessoas excluindo uma à outra | Só a primeira consegue |
| Ficha aberta por alguém no momento da exclusão | A gravação é recusada |
| Incluir com o e-mail de um excluído | O sistema avisa para restaurar em vez de incluir |

## Cuidado para quem programa

Toda consulta nova que liste docentes precisa filtrar `excluido_em IS NULL`.

## Arquivos

`app/exclusao.php`, `public/docente-exclusao.php`, `app/perfis.php` e `public/docente-editar.php`.
