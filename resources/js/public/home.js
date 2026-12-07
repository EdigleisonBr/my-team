// Página inicial: filtra os times pelo nome ou pela referência, sem diferenciar acentos e maiúsculas

const input = document.querySelector('[data-team-search]');
const cards = [...document.querySelectorAll('[data-team-card]')];
const empty = document.querySelector('[data-team-empty]');
const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

input?.addEventListener('input', () => {
  // Todas as palavras digitadas precisam aparecer ("juventude ipiranga")
  const words = normalize(input.value).split(/\s+/).filter(Boolean);
  let visible = 0;
  cards.forEach((card) => {
    const text = normalize(card.dataset.search);
    card.hidden = !words.every((word) => text.includes(word));
    if (!card.hidden) visible++;
  });
  empty.hidden = visible > 0;
});
