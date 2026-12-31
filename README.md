# SAPAHO

Sistema de apoio à atribuição de aulas e à montagem de horários do IFSP Campus Guarulhos.
PHP, MySQL (ou MariaDB), HTML, CSS e JavaScript, sem framework.

## Pastas

| Pasta | Conteúdo | Acesso pela internet |
|---|---|---|
| `public/` | Páginas, CSS e JavaScript | Sim, é a raiz do site |
| `app/` | Código PHP usado pelas páginas | Não |
| `config/` | Modelo de configuração; o `config.php` com a senha é criado em cada instalação | Não |
| `banco/` | Scripts do banco, em ordem numérica | Não |
| `docs/` | Documentação e diário, lidos nas páginas de mesmo nome | Não |

A raiz do site aponta para `public/`, então o resto do projeto não tem endereço na internet.
Se o projeto ficar dentro de `public_html`, o `.htaccess` de cada pasta interna bloqueia o acesso.
Uma pasta interna nova precisa de um `.htaccess` igual ao de `app/`.

## Instalação

1. Crie a base em `utf8mb4_unicode_ci`. Em servidor próprio, use `banco/00_criar_base.sql`;
   em hospedagem compartilhada, crie pelo painel.
2. Com a base selecionada, execute `banco/01_docentes.sql`, `banco/03_usuarios.sql`,
   `banco/04_historico.sql`, `banco/05_exclusao.sql`,
   `banco/06_substitutos.sql`, `banco/07_docentes_de_teste.sql`,
   `banco/08_cursos.sql`, `banco/09_vagas_cursos.sql`,
   `banco/10_oferta_cursos.sql`, `banco/11_periodos_cursos.sql`,
   `banco/12_tipo_de_curso.sql`, `banco/13_situacao_da_oferta.sql`,
   `banco/14_periodo_integral.sql`, `banco/15_horarios_cursos.sql`,
   `banco/16_formato_da_aula.sql`, `banco/17_turnos_do_integral.sql`,
   `banco/18_ambientes.sql`, `banco/19_nome_do_ambiente.sql`
   e `banco/20_tipo_do_ambiente.sql`.
   O 02 é a carga de docentes, que não fica no repositório.
3. Copie `config/config.exemplo.php` para `config/config.php` e preencha.
4. Aponte a raiz do site para `public/` e abra o endereço.
5. Dê acesso à primeira pessoa, como descrito abaixo.

Para desenvolver, o servidor embutido do PHP basta: `php -S localhost:8000 -t public`.

## Quem pode entrar

Todo usuário é docente, mas só entra quem tem conta na tabela `usuarios`. Além de docente, a pessoa
pode ser Coordenador, Diretor, Administrador e Desenvolvedor, em qualquer combinação.

Diretor, Administrador e Desenvolvedor dão e retiram acesso e perfis em "Alterar perfil", na ficha do
docente. Só a primeira pessoa precisa do banco:

```sql
SET @docente = (SELECT id FROM docentes WHERE email = 'nome@ifsp.edu.br');
INSERT INTO usuarios (docente_id) VALUES (@docente);
INSERT INTO usuario_perfis (docente_id, perfil) VALUES (@docente, 'Administrador');
```

Retirar o acesso ou um perfil vale na hora, mesmo para quem está conectado.

No primeiro acesso, ou quando esquece a senha, a pessoa informa o e-mail, recebe um código de
6 números e cria a senha. A exceção é a senha informada
no cadastro, que quem cadastrou conhece até a pessoa trocá-la.

| Decisão | Motivo |
|---|---|
| Senha e código guardados só como hash bcrypt | Quem copiar o banco não lê as senhas |
| Código vale 15 minutos, 5 tentativas e uma sessão; 3 por hora e 10 por dia | Seis números são só um milhão de combinações |
| 5 falhas de login em 15 minutos bloqueiam aquele e-mail naquele IP | Freia a adivinhação de senhas |
| As telas não dizem se o e-mail tem acesso | Não entrega a um atacante a lista de contas |
| Identificador de sessão trocado no login; token CSRF nos formulários | Evita fixação de sessão e envio por outro site |

Em desenvolvimento, sem servidor de e-mail, aponte `sendmail_path` para um script que grave a
mensagem em arquivo: `php -d sendmail_path=/caminho/do/script -S localhost:8000 -t public`.

## Docentes

Administrador, Desenvolvedor, Coordenador e Diretor consultam, incluem e alteram qualquer docente.
Quem é só docente vê a própria ficha, sem alterar, com um link de e-mail para avisar de dado errado; as
outras páginas respondem "Acesso restrito" (403). A lista de perfis é a constante `PERFIS_GESTAO`, em
`app/sessao.php`, e quem recebe os avisos é `divergencias`, no `config.php`.

Depois do login, a página inicial mostra as últimas alterações: para o docente, as da ficha dele; para os
quatro perfis, as de todos. A ficha traz o histórico completo, com quem alterou, quando e o valor de antes
e de depois. O que for alterado direto no banco, pelo phpMyAdmin, não entra no histórico.

| Página | O que faz |
|---|---|
| `docentes.php` | Lista nome de guerra, status, função e e-mail; a linha abre a ficha |
| `docente.php?id=` | Ficha com todos os dados, só leitura |
| `docente-editar.php` | Altera, com `?id=`, ou inclui |
| `docente-exclusao.php?id=` | Exclui ou restaura; só Diretor, Administrador e Desenvolvedor |
| `docente-perfil.php?id=` | Acesso e perfis; só Diretor, Administrador e Desenvolvedor (`PERFIS_ACESSO`) |

| Decisão | Motivo |
|---|---|
| Os campos são descritos uma vez, em `app/docentes.php` | Ficha, formulário, validação e SQL não divergem |
| A ficha abre só para leitura | Evita alteração sem querer |
| Salvar compara a ficha com a que foi aberta | Se duas pessoas editam ao mesmo tempo, a segunda não apaga o trabalho da primeira |
| E-mail e nome de guerra repetidos são barrados pela chave única do banco | Consultar antes de gravar deixaria uma brecha entre os dois passos |
| Histórico gravado na mesma transação que altera o docente | Não existe alteração sem registro, nem registro de algo que falhou |
| Excluir marca a data em `excluido_em` e encerra o acesso, sem apagar a linha | O histórico continua inteiro, e um engano se desfaz em "Docentes excluídos" |
| Ninguém exclui a si mesmo nem retira de si o último perfil que altera perfis | Sempre sobra alguém para administrar os acessos |
| Coordenador não troca o e-mail de Diretor, Administrador ou Desenvolvedor | O e-mail recebe o código de senha: trocá-lo seria tomar a conta |
| Trocar o e-mail cancela os códigos de acesso pendentes | Eles foram para o endereço antigo |

Ao incluir um docente, Diretor, Administrador e Desenvolvedor escolhem o primeiro acesso: código por
e-mail, pedido pela própria pessoa, ou uma senha informada na hora. O histórico guarda qual foi e quem
incluiu, nunca a senha. Quando o Coordenador inclui, o docente fica sem acesso até "Alterar perfil".

### Substitutos

O substituto fica no lugar de um titular afastado, ou seja, um efetivo com status diferente de Ativo. Cada
titular tem um substituto por vez. Se o titular volta a Ativo, a lista avisa e o vínculo continua até alguém
encerrá-lo.

O prazo conta da data de início do contrato: períodos de 180 dias (Novo, Segunda, Terceira e Última), como
na planilha, até o limite de 2 anos (Final). As datas são calculadas na visão `vw_docentes`, não gravadas, e
supõem que cada renovação foi feita.

## Documentação e diário

Cada implementação nova traz, no mesmo pull request, sua página em `docs/documentacao/` e a anotação do dia em
`docs/diario/`. Administrador e Desenvolvedor leem os dois pelo menu do sistema. Os arquivos são públicos, como
todo o repositório: sem nomes, e-mails de docentes ou senhas.

## Dados e senhas

O repositório é público. A carga de docentes, planilhas e o `config.php` estão no `.gitignore`
e não devem ser versionados: apagar um arquivo em um commit novo não o tira do histórico.
