// Página pública do time: troca de campeonato e destaque da aba da seção visível

import { setupReplay } from './replay';

// Trocar o campeonato navega para o endereço dele (/{time}/{campeonato})
document.querySelector('[data-navigate]')?.addEventListener('change', (event) => {
  window.location.href = event.target.value;
});

// Abas do celular: marca a seção que está na tela
const tabs = [...document.querySelectorAll('.tabs-sticky a')];
const sections = tabs.map((tab) => document.querySelector(tab.getAttribute('href'))).filter(Boolean);
const activate = (id) => tabs.forEach((tab) => tab.classList.toggle('active', tab.getAttribute('href') === `#${id}`));

tabs.forEach((tab) => tab.addEventListener('click', () => activate(tab.getAttribute('href').slice(1))));

if ('IntersectionObserver' in window && sections.length) {
  const observer = new IntersectionObserver((entries) => {
    const visible = entries.filter((entry) => entry.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
    if (visible.length) activate(visible[0].target.id);
  }, { rootMargin: '-80px 0px -55% 0px' });
  sections.forEach((section) => observer.observe(section));
}

// Replay da artilharia (botão "Evolução" no card de artilharia)
setupReplay();
