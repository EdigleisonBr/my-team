// Catálogo da plataforma: confirmação de exclusão, cores alteradas e parecidos no cadastro
import { teamRow } from '../admin/shield';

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

// Novo time: referência obrigatória (RN-T03) e times parecidos enquanto digita, para evitar duplicados
const checkForm = document.querySelector('[data-team-check]');
if (checkForm) {
  const name = checkForm.querySelector('#name');
  const reference = checkForm.querySelector('#reference');
  const label = checkForm.querySelector('label[for="reference"] .text-muted');
  const box = checkForm.querySelector('[data-similar]');
  const list = checkForm.querySelector('[data-similar-list]');
  const submit = checkForm.querySelector('[data-team-submit]');
  let feedback = reference.parentElement.querySelector('.invalid-feedback');
  if (!feedback) {
    feedback = document.createElement('div');
    feedback.className = 'invalid-feedback';
    reference.after(feedback);
  }
  let timer = null;
  let request = 0;

  const renderSimilar = (teams) => {
    list.replaceChildren();
    teams.forEach((team) => {
      const row = document.createElement('div');
      row.className = 'd-flex align-items-center gap-2 mb-2';
      row.append(teamRow(team));
      const link = document.createElement('a');
      link.href = team.edit_url;
      link.className = 'btn btn-sm btn-outline-secondary ms-auto';
      link.textContent = 'Abrir';
      link.setAttribute('aria-label', `Abrir ${team.name}`);
      row.append(link);
      list.append(row);
    });
    box.hidden = teams.length === 0;
  };

  const check = async () => {
    const current = ++request;
    const params = new URLSearchParams({ name: name.value.trim(), reference: reference.value.trim() });
    try {
      const response = await fetch(`${checkForm.dataset.teamCheck}?${params}`, { headers: { Accept: 'application/json' } });
      const data = await response.json();
      if (current !== request) return; // resposta de uma digitação antiga
      label.textContent = data.reference_required ? '(obrigatória)' : '(opcional)';
      reference.classList.toggle('is-invalid', Boolean(data.problem));
      feedback.textContent = data.problem || '';
      submit.disabled = Boolean(data.problem);
      renderSimilar(data.similar);
    } catch {
      submit.disabled = false; // sem conexão: o servidor valida de novo ao salvar
    }
  };

  const schedule = () => { clearTimeout(timer); timer = setTimeout(check, 300); };
  name.addEventListener('input', schedule);
  reference.addEventListener('input', schedule);
  if (name.value.trim()) check();
}
