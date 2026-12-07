// Scripts comuns do admin e da plataforma

// Exibe os toasts de sucesso e erro vindos da sessão
document.querySelectorAll('.toast[data-autoshow]').forEach(function (element) {
  new bootstrap.Toast(element, { delay: 5000 }).show();
});
