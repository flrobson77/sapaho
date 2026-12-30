# Login e primeiro acesso

Entrada com e-mail institucional e senha. A senha é criada pela própria pessoa, com um código recebido por e-mail.

## O que foi implementado

- Tela de entrada, com saída e sessão que expira após 60 minutos parada.
- Primeiro acesso e "esqueci a senha", que são o mesmo caminho, em três passos.
- Contas ligadas aos docentes: todo usuário é um docente, e o nome e o e-mail vêm da ficha.

## Primeiro acesso, passo a passo

1. Em "Primeiro acesso", a pessoa informa o e-mail (`primeiro-acesso.php`).
2. Se houver conta ativa, o sistema sorteia um código de 6 números, grava só o hash dele e envia o código por e-mail.
3. A pessoa digita o código (`codigo.php`). Ele vale 15 minutos, aceita 5 tentativas e serve só no navegador que o pediu.
4. Com o código certo, ela cria a senha (`nova-senha.php`) e já entra.

A resposta na tela é a mesma quando o e-mail não tem conta. O e-mail é enviado depois que a página já foi entregue, para a demora não denunciar quem tem acesso.

## Proteções

| Proteção | O que evita |
|---|---|
| Senha e código guardados como hash bcrypt | Quem copiar o banco não lê as senhas |
| 5 falhas em 15 minutos bloqueiam aquele e-mail naquele IP | Adivinhação de senha por tentativa |
| Até 3 códigos por hora e 10 por dia | Adivinhação do código e envio de e-mails em massa |
| Identificador de sessão trocado no login | Fixação de sessão |
| Token CSRF em todo formulário | Outro site enviar um formulário em nome da pessoa |
| Senha nova derruba as sessões abertas | Alguém continuar conectado com a senha antiga |

A senha precisa de 12 caracteres ou mais. O tamanho protege mais do que exigir símbolos, e uma frase curta é fácil de lembrar.

## Tabelas e arquivos

- `banco/03_usuarios.sql` cria `usuarios`, `usuario_perfis`, `codigos_acesso` e `tentativas_login`.
- `app/acesso.php` tem as regras e, no topo, todos os limites. `app/sessao.php` cuida da sessão e das permissões. `app/email.php` envia o código.

## Decisão que vale destacar

Os contadores de tentativa são gravados antes da conferência, em uma só instrução SQL. Se a ordem fosse conferir e depois contar, muitos pedidos simultâneos passariam todos antes de o contador subir.
