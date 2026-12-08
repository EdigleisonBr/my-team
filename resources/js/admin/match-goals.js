// Tela de gols: contadores − / + limitados ao placar, barras de progresso e sugestão do goleiro (RN-G03 e G05)

const form = document.querySelector('[data-goals-form]');
const groups = [...form.querySelectorAll('[data-goal-group]')];
const saveMessage = form.querySelector('[data-save-message]');

const rowsOf = (group) => [...group.querySelectorAll('[data-player]')];
const valueOf = (row) => Number(row.querySelector('[data-count]').value) || 0;
const sumOf = (group) => rowsOf(group).reduce((total, row) => total + valueOf(row), 0);
const plural = (count, word, suffix = 's') => `${count} ${word}${count === 1 ? '' : suffix}`;

function setValue(row, value) {
  row.querySelector('[data-count]').value = value;
  row.querySelector('[data-count-label]').textContent = value;
  row.classList.toggle('has', value > 0);
}

// Sugestão RN-G05: um único goleiro na lista e gols sofridos pendentes
function updateKeeperSuggestion(group, max, sum) {
  const suggestion = group.querySelector('[data-keeper-suggestion]');
  if (!suggestion) return;
  const rows = rowsOf(group);
  suggestion.hidden = !(rows.length === 1 && sum < max);
  if (!suggestion.hidden) {
    const name = rows[0].querySelector('.nm').firstChild.textContent.trim();
    suggestion.querySelector('[data-keeper-suggestion-button]').textContent = `Atribuir os ${max} ao ${name}`;
  }
}

// Atalho na barra do Salvar: leva de "Quem marcou?" a "Quem sofreu os gols?" e volta
const jump = form.querySelector('[data-jump]');
const [scoredGroup, concededGroup] = groups;

// "Quem sofreu" ainda abaixo do meio da tela: o atalho desce; senão, sobe
const jumpGoesDown = () => concededGroup.getBoundingClientRect().top > window.innerHeight / 2;

function updateJump() {
  if (!jump) return;
  const target = jumpGoesDown() ? concededGroup : scoredGroup;
  const label = jumpGoesDown() ? 'Quem sofreu' : 'Quem marcou';
  jump.innerHTML = `<i class="bx ${jumpGoesDown() ? 'bx-down-arrow-alt' : 'bx-up-arrow-alt'}"></i> ${label} (${sumOf(target)}/${target.dataset.max})`;
}

if (jump) {
  jump.addEventListener('click', () => {
    (jumpGoesDown() ? concededGroup : scoredGroup).scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  window.addEventListener('scroll', updateJump, { passive: true });
}

function render() {
  let missing = 0;

  groups.forEach((group) => {
    const max = Number(group.dataset.max);
    const sum = sumOf(group);
    missing += Math.max(0, max - sum);

    group.querySelector('[data-progress-label]').innerHTML = `<b>${sum}</b> de ${plural(max, 'gol')} atribuído${max === 1 ? '' : 's'}`;
    group.querySelector('[data-progress-bar]').style.width = `${max ? (sum / max) * 100 : 100}%`;

    // RN-G03: o "+" trava ao chegar no placar; o "−" trava no zero
    rowsOf(group).forEach((row) => {
      row.querySelector('[data-step="1"]').disabled = sum >= max;
      row.querySelector('[data-step="-1"]').disabled = valueOf(row) === 0;
    });

    updateKeeperSuggestion(group, max, sum);
  });

  updateJump();

  saveMessage.innerHTML = missing === 0
    ? '<span class="text-success"><i class="bx bx-check-circle"></i> Tudo certo: os gols batem com o placar.</span>'
    : `<span class="text-warning"><i class="bx bx-error"></i> Falta${missing === 1 ? '' : 'm'} ${plural(missing, 'gol')} para atribuir. Você pode salvar e terminar depois.</span>`;
}

// Um único ouvinte por grupo atende também as linhas incluídas depois
groups.forEach((group) => {
  group.addEventListener('click', (event) => {
    const button = event.target.closest('[data-step]');
    if (!button || button.disabled) return;
    const row = button.closest('[data-player]');
    setValue(row, Math.max(0, valueOf(row) + Number(button.dataset.step)));
    render();
  });

  group.querySelector('[data-keeper-suggestion-button]')?.addEventListener('click', () => {
    setValue(rowsOf(group)[0], Number(group.dataset.max));
    render();
  });
});

// Filtro por nome nos gols marcados (as linhas especiais sempre aparecem)
const filter = form.querySelector('[data-player-filter]');
filter?.addEventListener('input', () => {
  const term = filter.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  rowsOf(filter.closest('[data-goal-group]')).forEach((row) => {
    if (row.classList.contains('special')) return;
    row.hidden = !row.dataset.name.normalize('NFD').replace(/[̀-ͯ]/g, '').includes(term);
  });
});

// "Outro atleta foi para o gol": inclui um atleta de linha na lista de gols sofridos
function setupExtraKeeper() {
  const wrapper = form.querySelector('[data-extra-keeper]');
  if (!wrapper) return;
  const group = wrapper.closest('[data-goal-group]');
  const picker = wrapper.querySelector('[data-extra-keeper-picker]');
  const select = wrapper.querySelector('[data-extra-keeper-select]');
  const template = document.querySelector('[data-keeper-template]');

  wrapper.querySelector('[data-extra-keeper-toggle]').addEventListener('click', () => {
    picker.hidden = !picker.hidden;
    if (!picker.hidden) select.focus();
  });

  wrapper.querySelector('[data-extra-keeper-add]').addEventListener('click', () => {
    const option = select.selectedOptions[0];
    if (!option) return;
    const name = option.textContent.trim();
    const row = template.content.firstElementChild.cloneNode(true);

    // Preenche o modelo pelo DOM (sem montar HTML com o nome do atleta)
    const input = row.querySelector('[data-count]');
    input.name = `conceded[${option.value}]`;
    input.id = `goal-conceded-${option.value}`;
    row.dataset.name = name.toLowerCase();
    row.querySelector('.ini').textContent = option.dataset.initials;
    row.querySelector('.nm').firstChild.textContent = `${name} `;
    row.querySelectorAll('[aria-label]').forEach((element) => {
      element.setAttribute('aria-label', element.getAttribute('aria-label').replace('__NAME__', name));
    });

    group.querySelector('[data-player-list]').append(row);
    group.querySelector('[data-no-keepers]')?.remove();
    option.remove();
    if (select.options.length === 0) wrapper.remove();
    else picker.hidden = true;
    render();
  });
}

setupExtraKeeper();
render();
