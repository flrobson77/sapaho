// Botão "Mostrar" nos campos de senha. Sem JavaScript, o formulário funciona sem ele.
document.querySelectorAll('input[type="password"]').forEach((campo) => {
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'mostrar';
    botao.textContent = 'Mostrar';
    botao.setAttribute('aria-label', 'Mostrar senha');

    const grupo = document.createElement('div');
    grupo.className = 'campo-senha';
    const tinhaFoco = document.activeElement === campo;
    campo.replaceWith(grupo);
    grupo.append(campo, botao);
    if (tinhaFoco) campo.focus();

    botao.addEventListener('click', () => {
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        botao.textContent = mostrar ? 'Ocultar' : 'Mostrar';
        botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });
});
