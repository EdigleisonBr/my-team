// Partidas: troca de campeonato, busca por adversário e confirmação de exclusão

// Trocar o campeonato recarrega a lista dele
document.querySelector('[data-competition-switch] select')?.addEventListener('change', (event) => {
  event.target.form.submit();
});

// Busca por adversário sem recarregar a página
const search = document.querySelector('[data-match-search]');
const rows = [...document.querySelectorAll('[data-match-row]')];
if (search && rows.length) {
  const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const count = document.querySelector('[data-match-count]');
  const empty = document.querySelector('[data-match-empty]');
  search.addEventListener('input', () => {
    const term = normalize(search.value.trim());
    let visible = 0;
    rows.forEach((row) => {
      row.hidden = !normalize(row.dataset.search).includes(term);
      if (!row.hidden) visible++;
    });
    count.textContent = visible;
    empty.hidden = visible > 0;
  });
}

// Exclusão sempre por DELETE, depois da confirmação no modal (RN-P06)
const modalElement = document.getElementById('match-delete-modal');
if (modalElement) {
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  document.querySelectorAll('[data-match-delete]').forEach((button) => {
    button.addEventListener('click', () => {
      modalElement.querySelector('[data-delete-form]').action = button.dataset.url;
      modalElement.querySelector('[data-delete-description]').textContent = button.dataset.description;
      modal.show();
    });
  });
}
