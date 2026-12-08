// Telas de entrar e criar senha: ícone de olho para conferir a senha digitada
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
  const input = document.getElementById(button.dataset.togglePassword);
  const icon = button.querySelector('i');
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.className = `bx ${show ? 'bx-show' : 'bx-hide'}`;
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', show ? 'Ocultar a senha' : 'Mostrar a senha');
    input.focus();
  });
});
