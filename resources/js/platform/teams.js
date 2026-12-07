// Catálogo da plataforma: confirmação de exclusão e marcação de cores alteradas na edição

const modalElement = document.getElementById('team-delete-modal');
if (modalElement) {
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  document.querySelectorAll('[data-team-delete]').forEach((button) => {
    button.addEventListener('click', () => {
      modalElement.querySelector('[data-delete-form]').action = button.dataset.url;
      modalElement.querySelector('[data-delete-description]').textContent = button.dataset.description;
      modal.show();
    });
  });
}

// Só grava as cores quando alguém mexeu nelas (time sem cores continua com o escudo padrão)
const changed = document.querySelector('[data-colors-changed]');
document.querySelectorAll('[data-team-color]').forEach((input) => {
  input.addEventListener('input', () => { changed.value = '1'; });
});
