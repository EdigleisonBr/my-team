// Clientes da plataforma: máscara do celular, "Copiar link" do convite / nova senha e confirmação de remover acesso
import { attachPhoneMask } from '../admin/phone-mask';

document.querySelectorAll('[data-phone]').forEach(attachPhoneMask);

// Copia o link; sem a API de área de transferência (http fora do localhost), usa o caminho antigo
async function copy(text) {
  try {
    await navigator.clipboard.writeText(text);
  } catch {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.append(area);
    area.select();
    document.execCommand('copy');
    area.remove();
  }
}

document.querySelectorAll('[data-copy]').forEach((button) => {
  const label = button.querySelector('[data-copy-label]');
  button.addEventListener('click', async () => {
    await copy(button.dataset.copy);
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
