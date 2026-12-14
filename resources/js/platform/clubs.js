// Clientes da plataforma: máscara do celular, "Copiar link" do convite / nova senha e confirmação de remover acesso
import { attachPhoneMask } from '../admin/phone-mask';
import { copyText } from '../clipboard';

document.querySelectorAll('[data-phone]').forEach(attachPhoneMask);

document.querySelectorAll('[data-copy]').forEach((button) => {
  const label = button.querySelector('[data-copy-label]');
  button.addEventListener('click', async () => {
    await copyText(button.dataset.copy);
    label.textContent = 'Copiado!';
    setTimeout(() => { label.textContent = 'Copiar link'; }, 2000);
  });
});

// Remover acesso: confirma no modal com o nome do administrador
const removeModal = document.getElementById('remove-admin-modal');
if (removeModal) {
  const modal = bootstrap.Modal.getOrCreateInstance(removeModal);
  document.querySelectorAll('[data-remove-admin]').forEach((button) => {
    button.addEventListener('click', () => {
      removeModal.querySelector('[data-remove-form]').action = button.dataset.url;
      removeModal.querySelector('[data-remove-name]').textContent = button.dataset.name;
      modal.show();
    });
  });
}
