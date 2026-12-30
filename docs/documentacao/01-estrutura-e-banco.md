# Estrutura do projeto e tabela de docentes

Pastas, configuração, conexão com o banco e a tabela em que todo o resto se apoia.

## O que foi implementado

O SAPAHO é feito em PHP, MySQL (ou MariaDB), HTML, CSS e JavaScript, sem framework. A raiz do site é a pasta `public/`; o restante do projeto não tem endereço na internet.

| Pasta | Conteúdo | Acesso pela internet |
|---|---|---|
| `public/` | Páginas, CSS e JavaScript | Sim |
| `app/` | Código PHP usado pelas páginas | Não |
| `config/` | Modelo de configuração e, só no servidor, o `config.php` com a senha | Não |
| `banco/` | Scripts SQL, em ordem numérica | Não |
| `docs/` | Esta documentação e o diário | Só pelas páginas Documentação e Diário |

## Como funciona

Toda página de `public/` começa carregando `app/inicio.php`. Ele prepara o tratamento de erros, os cabeçalhos de segurança, a sessão e as funções dos demais arquivos de `app/`.

A função `bd()`, em `app/bd.php`, abre a conexão uma única vez por requisição. Ela configura três coisas:

- **Prepared statements reais:** o comando SQL e os valores seguem separados até o servidor. Um valor digitado nunca vira comando, o que evita SQL injection.
- **Modo estrito:** sem ele, um valor fora das opções de um `ENUM` seria gravado como texto vazio, sem erro.
- **Fuso de Brasília:** faz a data do banco virar à meia-noite daqui, e não à meia-noite UTC.

## Tabela docentes

Criada por `banco/01_docentes.sql`, reproduz a aba Docentes da planilha: identificação, vida funcional, formação e concurso, carga de aulas e situação no semestre.

- **AR é coluna gerada.** O banco calcula LA menos IA. Ninguém digita AR, então ela nunca discorda das outras duas.
- **Dias e situação não são gravados.** Mudam a cada dia, por isso a visão `vw_docentes` os calcula na consulta.
- **E-mail e nome de guerra são chaves únicas.** O próprio banco recusa repetição.

## Decisões

| Decisão | Motivo |
|---|---|
| Carga de docentes e `config.php` fora do repositório | O repositório é público, e apagar um arquivo depois não o tira do histórico do Git |
| Erros só no log | Na tela, eles poderiam revelar caminhos e dados do banco |
| Cada pasta interna tem o próprio `.htaccess` | Bloquear a raiz e reabrir `public/` funciona no Apache, mas deu 404 no LiteSpeed da hospedagem |
