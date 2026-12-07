// Nova/editar partida: placar conforme a situação, busca de adversário e cadastro rápido
import { teamRow } from './shield';
import { setupQuickCreate } from './team-quick-create';

const form = document.querySelector('[data-match-form]');

// Placar só para Realizada e W.O.; aviso de remoção de gols ao sair dessas situações (RN-P05)
function setupStatus() {
  const scoreBox = form.querySelector('[data-score-box]');
  const warning = form.querySelector('[data-remove-goals-warning]');
  const radios = [...form.querySelectorAll('input[name="status"]')];

  function update() {
    const checked = radios.find((radio) => radio.checked);
    const counts = checked?.dataset.counts === '1';
    scoreBox.hidden = !counts;
    if (warning) {
      warning.hidden = counts || !checked;
      warning.querySelector('[data-new-status]').textContent = checked?.dataset.label ?? '';
    }
  }

  radios.forEach((radio) => radio.addEventListener('change', update));
  update();
}

function setupOpponent() {
  const hidden = form.querySelector('[data-opponent-id]');
  const picked = form.querySelector('[data-opponent-picked]');
  const changeButton = form.querySelector('[data-opponent-change]');
  const searchBox = form.querySelector('[data-opponent-search-box]');
  const input = form.querySelector('[data-opponent-search]');
  const results = form.querySelector('[data-opponent-results]');
  const scoreLabel = form.querySelector('[data-opponent-label]');
  let timer = null;
  let request = 0;
  let active = -1;

  const openQuickCreate = setupQuickCreate(document.getElementById('team-quick-create'), {
    onPick: (team) => pick(team),
  });

  function close() {
    results.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    active = -1;
  }

  function pick(team) {
    hidden.value = team.id;
    picked.replaceChildren(teamRow(team), changeButton);
    picked.hidden = false;
    searchBox.hidden = true;
    input.classList.remove('is-invalid');
    scoreLabel.textContent = team.name;
    close();
  }

  function option(content, onSelect, extraClass = '') {
    const link = document.createElement('a');
    link.href = '#';
    link.setAttribute('role', 'option');
    link.className = extraClass;
    link.append(content);
    link.addEventListener('mousedown', (event) => event.preventDefault()); // não perde o foco antes do clique
    link.addEventListener('click', (event) => { event.preventDefault(); onSelect(); });
    return link;
  }

  // "Não encontrei" fica sempre no fim da lista (RN-T04)
  function createOption(text) {
    const content = document.createDocumentFragment();
    const icon = document.createElement('i');
    icon.className = 'bx bx-plus-circle fs-4';
    const info = document.createElement('div');
    const title = document.createElement('div');
    title.className = 'fw-semibold';
    title.textContent = `Não encontrei: cadastrar "${text}"`;
    const hint = document.createElement('small');
    hint.className = 'text-muted';
    hint.textContent = 'O time entra no catálogo compartilhado';
    info.append(title, hint);
    content.append(icon, info);
    return option(content, () => { close(); openQuickCreate(text); }, 'border-top text-primary');
  }

  async function search() {
    const text = input.value.trim();
    const current = ++request;
    if (text === '') { close(); return; }

    let teams = [];
    try {
      const response = await fetch(`${searchBox.dataset.searchUrl}?q=${encodeURIComponent(text)}`, { headers: { Accept: 'application/json' } });
      teams = (await response.json()).data;
    } catch {
      teams = []; // sem conexão: ainda dá para cadastrar
    }
    if (current !== request) return;

    results.replaceChildren(...teams.map((team) => option(teamRow(team), () => pick(team))), createOption(text));
    results.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    active = -1;
  }

  // Setas e Enter percorrem a lista; Esc fecha
  input.addEventListener('keydown', (event) => {
    const options = [...results.querySelectorAll('[role="option"]')];
    if (results.hidden || options.length === 0) {
      if (event.key === 'Enter') event.preventDefault();
      return;
    }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      active = (active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
      options.forEach((item, index) => item.classList.toggle('active', index === active));
      options[active].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'Enter') {
      event.preventDefault();
      options[Math.max(active, 0)].click();
    } else if (event.key === 'Escape') {
      close();
    }
  });

  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
  input.addEventListener('blur', () => setTimeout(close, 150));

  changeButton.addEventListener('click', () => {
    hidden.value = '';
    picked.hidden = true;
    searchBox.hidden = false;
    input.value = '';
    scoreLabel.textContent = 'Adversário';
    input.focus();
  });
}

if (form) {
  setupStatus();
  setupOpponent();
}
