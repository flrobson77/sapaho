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

A raiz do site aponta para `public/`, então o resto do projeto não tem endereço na internet.
Se o projeto ficar dentro de `public_html`, o `.htaccess` de cada pasta interna bloqueia o acesso.
Uma pasta interna nova precisa de um `.htaccess` igual ao de `app/`.

## Instalação

1. Crie a base em `utf8mb4_unicode_ci`. Em servidor próprio, use `banco/00_criar_base.sql`;
   em hospedagem compartilhada, crie pelo painel.
2. Com a base selecionada, execute `banco/01_docentes.sql`.
3. Copie `config/config.exemplo.php` para `config/config.php` e preencha.
4. Aponte a raiz do site para `public/` e abra o endereço.

Para desenvolver, o servidor embutido do PHP basta: `php -S localhost:8000 -t public`.

## Dados e senhas

O repositório é público. A carga de docentes, planilhas e o `config.php` estão no `.gitignore`
e não devem ser versionados: apagar um arquivo em um commit novo não o tira do histórico.
