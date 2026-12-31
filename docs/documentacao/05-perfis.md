# Perfis de usuário

Quem pode o quê, e a tela que dá e retira acesso.

## Permissões

| Ação | Docente | Coordenador | Diretor | Administrador | Desenvolvedor |
|---|---|---|---|---|---|
| Ver a própria ficha | Sim | Sim | Sim | Sim | Sim |
| Ver, incluir e alterar docentes | Não | Sim | Sim | Sim | Sim |
| Ver, incluir e alterar cursos | Não | Sim | Sim | Sim | Sim |
| Ver o dashboard | Não | Sim | Sim | Sim | Sim |
| Indicar o titular de um substituto | Não | Sim | Sim | Sim | Sim |
| Alterar perfis e dar acesso | Não | Não | Sim | Sim | Sim |
| Excluir e restaurar docentes e cursos | Não | Não | Sim | Sim | Sim |
| Ler a documentação e o diário | Não | Não | Não | Sim | Sim |
| Ver e marcar docentes de teste | Não | Não | Não | Sim | Sim |

Todo usuário é docente e pode acumular outros perfis. As listas são constantes no topo de `app/sessao.php`.

## O que foi implementado

A ficha ganhou a seção "Perfil de usuário" e o link "Alterar perfil". A mesma tela libera o acesso ao sistema e marca os perfis. A mudança vale na hora, mesmo para quem está conectado, porque o sistema consulta o banco a cada página.

## Sempre sobra alguém

Ninguém retira de si o último perfil que altera perfis. Falta um caso: duas pessoas retirando o perfil uma da outra ao mesmo tempo. Por isso a gravação trava a tabela de perfis (`SELECT ... FOR UPDATE`) e confere o autor de novo. A segunda pessoa espera a primeira terminar, descobre que já não tem o perfil e é recusada.

## Escalonamento de privilégio

O e-mail da ficha é o login e recebe o código que troca a senha. Se um Coordenador pudesse pôr o próprio e-mail na ficha de um Diretor, pediria um código e entraria como ele. Por isso o Coordenador não altera o e-mail de quem é Diretor, Administrador ou Desenvolvedor.

## Arquivos

`app/perfis.php` tem as regras, e `public/docente-perfil.php`, a tela.
