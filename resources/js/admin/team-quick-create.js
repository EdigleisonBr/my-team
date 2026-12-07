// Cadastro rápido de adversário: regra RN-T03 em tempo real, parecidos com "Usar este" e envio por fetch
import { teamRow } from './shield';

const csrfToken = () => document.querySelector('meta[name="csrf-token"]').content;

/**
 * Prepara o modal e devolve a função que o abre com um nome já digitado.
 * onPick(team) é chamado tanto ao criar um time novo quanto ao escolher um parecido.
 */
export function setupQuickCreate(modalElement, { onPick, pickLabel = 'Usar este' }) {
  const form = modalElement.querySelector('[data-quick-create-form]');
  const field = (name) => form.querySelector(`[data-quick-field="${name}"]`);
  const error = (name) => form.querySelector(`[data-quick-error="${name}"]`);
  const submit = form.querySelector('[data-quick-submit]');
  const referenceLabel = form.querySelector('[data-reference-label]');
  const similarBox = form.querySelector('[data-similar]');
  const similarList = form.querySelector('[data-similar-list]');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  let timer = null;
  let request = 0;
  let blocked = false;

  function setError(name, message) {
    field(name).classList.toggle('is-invalid', Boolean(message));
    error(name).textContent = message || '';
  }

  function clearErrors() {
    ['name', 'reference', 'shield'].forEach((name) => setError(name, null));
  }

  function renderSimilar(teams) {
    similarList.replaceChildren();
    teams.forEach((team) => {
      const row = document.createElement('div');
      row.className = 'd-flex align-items-center gap-2 mb-2';
      row.append(teamRow(team));
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn btn-sm btn-warning ms-auto';
      button.textContent = pickLabel;
      button.addEventListener('click', () => { modal.hide(); onPick(team, false); });
      row.append(button);
      similarList.append(row);
    });
    similarBox.hidden = teams.length === 0;
  }

  // Consulta o servidor: referência obrigatória, conflito e parecidos
  async function check() {
    const name = field('name').value.trim();
    const current = ++request;
    if (name === '') {
      referenceLabel.textContent = '(opcional)';
      setError('reference', null);
      renderSimilar([]);
      blocked = false;
      submit.disabled = false;
      return;
    }

    const params = new URLSearchParams({ name, reference: field('reference').value.trim() });
    try {
      const response = await fetch(`${modalElement.dataset.checkUrl}?${params}`, { headers: { Accept: 'application/json' } });
      const data = await response.json();
      if (current !== request) return; // chegou resposta de uma digitação antiga

      referenceLabel.textContent = data.reference_required ? '(obrigatória)' : '(opcional)';
      setError('reference', data.problem);
      renderSimilar(data.similar);
      blocked = Boolean(data.problem);
      submit.disabled = blocked;
    } catch {
      submit.disabled = false; // sem conexão: o servidor valida de novo ao salvar
    }
  }

  const scheduleCheck = () => { clearTimeout(timer); timer = setTimeout(check, 300); };
  field('name').addEventListener('input', () => { setError('name', null); scheduleCheck(); });
  field('reference').addEventListener('input', scheduleCheck);
  field('shield').addEventListener('change', () => setError('shield', null));
  modalElement.addEventListener('shown.bs.modal', () => field('name').focus());

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (blocked) return;
    clearErrors();
    submit.disabled = true;

    try {
      const response = await fetch(modalElement.dataset.storeUrl, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: new FormData(form),
      });
      const data = await response.json();

      if (response.status === 422) {
        Object.entries(data.errors).forEach(([name, messages]) => setError(name, messages[0]));
        return;
      }
      if (!response.ok) throw new Error(data.message);

      modal.hide();
      onPick(data.data, true);
    } catch {
      setError('name', 'Não foi possível salvar agora. Tente de novo.');
    } finally {
      submit.disabled = blocked;
    }
  });

  return function open(name = '') {
    form.reset();
    clearErrors();
    renderSimilar([]);
    referenceLabel.textContent = '(opcional)';
    blocked = false;
    submit.disabled = false;
    field('name').value = name;
    if (name) check();
    modal.show();
  };
}
