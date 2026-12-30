// Botão sanduíche. No computador o menu começa aberto e a escolha fica em um cookie, que o PHP lê
// para já entregar a página certa. No celular ele começa fechado, para não cobrir o conteúdo.
const botao = document.querySelector('.sanduiche');

if (botao) {
    const celular = window.matchMedia('(max-width: 48rem)');
    const corpo = document.body.classList;
    const aberto = () => (celular.matches ? corpo.contains('menu-aberto') : !corpo.contains('menu-fechado'));
    const anunciar = () => botao.setAttribute('aria-expanded', String(aberto()));

    botao.addEventListener('click', () => {
        if (celular.matches) {
            corpo.toggle('menu-aberto');
        } else {
            const fechado = corpo.toggle('menu-fechado');
            document.cookie = `menu=${fechado ? 'fechado' : 'aberto'}; path=/; max-age=31536000; samesite=lax`;
        }
        anunciar();
    });
    celular.addEventListener('change', anunciar);
    anunciar();
}
