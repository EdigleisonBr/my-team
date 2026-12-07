// Campeonatos: modal de criar/renomear com prévia do endereço e confirmação de exclusão

// Prévia do slug (o servidor gera o definitivo e acrescenta "-2" se já existir)
const slugify = (text) => text
  .normalize('NFD').replace(/[̀-ͯ]/g, '')
  .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
  .slice(0, 85);

function setupForm() {
  const modalElement = document.getElementById('competition-form-modal');
  const form = modalElement.querySelector('[data-competition-form]');
  const title = modalElement.querySelector('.modal-title');
  const method = form.querySelector('[data-method]');
  const field = (name) => form.querySelector(`[data-field="${name}"]`);
  const preview = form.querySelector('[data-slug-preview]');
  const warning = form.querySelector('[data-rename-warning]');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  let originalName = null;

  function updatePreview() {
    const name = field('name').value.trim();
    preview.textContent = preview.dataset.base + (slugify(name) || '…');
    warning.hidden = originalName === null || name === originalName || name === '';
  }

  function open(competition) {
    form.querySelectorAll('.is-invalid').forEach((input) => input.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach((message) => message.remove());
    form.action = competition?.url || modalElement.dataset.storeUrl;
    method.disabled = !competition;
    title.textContent = competition ? 'Renomear campeonato' : 'Novo campeonato';
    originalName = competition ? competition.name : null;
    field('id').value = competition?.id ?? '';
    field('name').value = competition?.name ?? '';
    field('is_ongoing').checked = competition ? competition.ongoing : true;
    updatePreview();
    modal.show();
  }

  field('name').addEventListener('input', updatePreview);
  modalElement.addEventListener('shown.bs.modal', () => field('name').focus());

  document.querySelectorAll('[data-competition-new]').forEach((button) => {
    button.addEventListener('click', () => open(null));
  });
  document.querySelectorAll('[data-competition-edit]').forEach((button) => {
    button.addEventListener('click', () => open({
      id: button.dataset.id,
      url: button.dataset.url,
      name: button.dataset.name,
      ongoing: button.dataset.ongoing === '1',
    }));
  });

  // Reabre com o erro de validação
  if (modalElement.hasAttribute('data-open-on-load')) {
    updatePreview();
    modal.show();
  }
}

function setupDelete() {
  const modalElement = document.getElementById('competition-delete-modal');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  document.querySelectorAll('[data-competition-delete]').forEach((button) => {
    button.addEventListener('click', () => {
      modalElement.querySelector('[data-delete-form]').action = button.dataset.url;
      modalElement.querySelector('[data-delete-name]').textContent = button.dataset.name;
      modal.show();
    });
  });
}

setupForm();
setupDelete();
