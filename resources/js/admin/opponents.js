// Adversários: modal de edição e cadastro rápido de um novo adversário
import { setupQuickCreate } from './team-quick-create';

function setupEdit() {
  const modalElement = document.getElementById('opponent-edit-modal');
  const form = modalElement.querySelector('[data-opponent-form]');
  const field = (name) => form.querySelector(`[data-field="${name}"]`);
  const removeWrapper = form.querySelector('[data-remove-shield-wrapper]');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

  document.querySelectorAll('[data-opponent-edit]').forEach((button) => {
    button.addEventListener('click', () => {
      form.querySelectorAll('.is-invalid').forEach((input) => input.classList.remove('is-invalid'));
      form.querySelectorAll('.invalid-feedback').forEach((message) => message.remove());
      form.reset();
      form.action = button.dataset.url;
      field('id').value = button.dataset.id;
      field('name').value = button.dataset.name;
      field('reference').value = button.dataset.reference;
      field('remove_shield').checked = false;
      removeWrapper.hidden = button.dataset.hasShield !== '1';
      modal.show();
    });
  });

  modalElement.addEventListener('shown.bs.modal', () => field('name').focus());

  // Reabre com o erro de validação; o "remover escudo" volta a aparecer se o time tiver escudo
  if (modalElement.hasAttribute('data-open-on-load')) {
    const button = document.querySelector(`[data-opponent-edit][data-id="${field('id').value}"]`);
    if (button) removeWrapper.hidden = button.dataset.hasShield !== '1';
    modal.show();
  }
}

function setupQuickCreateButton() {
  const open = setupQuickCreate(document.getElementById('team-quick-create'), {
    pickLabel: 'É este',
    // Volta para a lista com a mensagem certa: cadastrado agora ou já existente no catálogo
    onPick: (team, created) => {
      location.href = `${location.pathname}?${created ? 'created' : 'existing'}=${team.id}`;
    },
  });
  document.querySelectorAll('[data-opponent-new]').forEach((button) => button.addEventListener('click', () => open()));
}

setupEdit();
setupQuickCreateButton();
