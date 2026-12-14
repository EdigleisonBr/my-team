// Atletas: busca na lista, painel lateral de criar/editar e confirmação de exclusão
import { attachPhoneMask } from './phone-mask';
import { copyText } from '../clipboard';

const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

// Busca por apelido ou nome completo, sem recarregar a página
function setupSearch() {
  const input = document.querySelector('[data-athlete-search]');
  const rows = [...document.querySelectorAll('[data-athlete-row]')];
  const empty = document.querySelector('[data-athlete-empty]');
  const count = document.querySelector('[data-athlete-count]');
  if (!input || rows.length === 0) return;

  input.addEventListener('input', () => {
    const term = normalize(input.value.trim());
    let visible = 0;
    rows.forEach((row) => {
      const match = normalize(row.dataset.search).includes(term);
      row.hidden = !match;
      if (match) visible++;
    });
    count.textContent = visible;
    empty.hidden = visible > 0;
  });
}

function setupForm() {
  const panel = document.getElementById('athlete-form-panel');
  const form = panel.querySelector('[data-athlete-form]');
  const title = panel.querySelector('.offcanvas-title');
  const method = form.querySelector('[data-method]');
  const field = (name) => form.querySelector(`[data-field="${name}"]`);
  const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(panel);

  attachPhoneMask(field('phone'));

  // Limpa os erros de uma tentativa anterior
  function clearErrors() {
    form.querySelectorAll('.is-invalid').forEach((input) => input.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach((message) => message.remove());
  }

  function open(athlete, url) {
    clearErrors();
    form.action = url || panel.dataset.storeUrl;
    method.disabled = !athlete;
    title.textContent = athlete ? 'Editar atleta' : 'Novo atleta';
    ['id', 'nickname', 'full_name', 'birth_date', 'phone', 'instagram'].forEach((name) => {
      field(name).value = athlete?.[name] ?? '';
    });
    field('is_goalkeeper').checked = athlete ? athlete.is_goalkeeper : false;
    field('is_active').checked = athlete ? athlete.is_active : true;
    offcanvas.show();
  }

  document.querySelectorAll('[data-athlete-new]').forEach((button) => {
    button.addEventListener('click', () => open(null));
  });
  document.querySelectorAll('[data-athlete-edit]').forEach((button) => {
    button.addEventListener('click', () => open(JSON.parse(button.dataset.athlete), button.dataset.url));
  });

  // O apelido recebe o foco ao abrir o painel
  panel.addEventListener('shown.bs.offcanvas', () => field('nickname').focus());

  // Reabre com os erros de validação, ou já abre vazio vindo do atalho "Cadastrar atletas"
  if (panel.hasAttribute('data-open-on-load')) {
    offcanvas.show();
  } else if (new URLSearchParams(location.search).has('new')) {
    open(null);
  }
}

function setupDelete() {
  const modalElement = document.getElementById('athlete-delete-modal');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  document.querySelectorAll('[data-athlete-delete]').forEach((button) => {
    button.addEventListener('click', () => {
      modalElement.querySelector('[data-delete-form]').action = button.dataset.url;
      modalElement.querySelector('[data-delete-name]').textContent = button.dataset.name;
      modal.show();
    });
  });
}

setupSearch();
setupForm();
setupDelete();

// Chave "Ativo" na lista: envia na hora, sem abrir a edição
document.querySelectorAll('[data-status-switch]').forEach((input) => {
  input.addEventListener('change', () => {
    input.disabled = true; // evita dois envios com toques seguidos
    input.form.submit();
  });
});

// Copiar Instagram: de um atleta ("@bebel") ou de todos os visíveis na lista ("@bebel @tizil ..."), para marcar nas postagens
function flashCopied(button) {
  const icon = button.querySelector('i');
  icon.className = 'bx bx-check text-success';
  setTimeout(() => { icon.className = 'bx bx-copy'; }, 1500);
}

function setupInstagramCopy() {
  document.querySelectorAll('[data-copy-instagram]').forEach((button) => {
    button.addEventListener('click', async () => {
      await copyText(button.dataset.copyInstagram);
      flashCopied(button);
    });
  });

  const allButton = document.querySelector('[data-copy-all-instagram]');
  if (!allButton) return;
  const feedback = document.querySelector('[data-copy-all-feedback]');
  let timer = null;

  allButton.addEventListener('click', async () => {
    // Respeita a busca: só os atletas que estão aparecendo
    const handles = [...document.querySelectorAll('[data-athlete-row][data-instagram]')]
      .filter((row) => !row.hidden)
      .map((row) => `@${row.dataset.instagram}`);

    clearTimeout(timer);
    if (handles.length === 0) {
      feedback.textContent = 'Nenhum na lista';
    } else {
      await copyText(handles.join(' '));
      flashCopied(allButton);
      feedback.textContent = handles.length === 1 ? '1 copiado' : `${handles.length} copiados`;
    }
    timer = setTimeout(() => { feedback.textContent = ''; }, 2500);
  });
}

setupInstagramCopy();
