// Escudo do time no navegador: mesma regra do componente <x-shield> (PHP), usada nas prévias e nas buscas

const SUFFIXES = ['FC', 'EC', 'AC', 'DC', 'SC', 'EF', 'FF'];
const STOPWORDS = ['e', 'de', 'da', 'do', 'das', 'dos'];
const DEFAULT_PRIMARY = '#0f766e';
const SHIELD_PATH = 'M20 1 L38 7 V22 C38 34 30 41 20 45 C10 41 2 34 2 22 V7 Z';
let clipCounter = 0;

// "Nonô FC" → "NFC", "Mega Star" → "MS", "Borracharia" → "BOR"
export function initialsFor(name) {
  const ascii = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '');
  let suffix = '';
  const words = [];

  name.trim().split(/\s+/).forEach((word) => {
    if (SUFFIXES.includes(word.toUpperCase())) {
      suffix = word.toUpperCase();
    } else if (word && !STOPWORDS.includes(word.toLowerCase())) {
      words.push(word);
    }
  });

  if (words.length === 0) return suffix || '?';
  if (words.length === 1) {
    const word = ascii(words[0]);
    return suffix ? word.charAt(0).toUpperCase() + suffix : word.slice(0, 3).toUpperCase();
  }
  return ascii(words[0].charAt(0) + words[1].charAt(0)).toUpperCase();
}

// Só aceita cor no formato #rrggbb; o resto cai no padrão
const safeColor = (value, fallback) => (/^#[0-9a-f]{6}$/i.test(value || '') ? value : fallback);

// Escudo SVG gerado com as iniciais e as cores (RN-T08)
export function shieldSvg(name, colors, size, label = 'Escudo') {
  const primary = safeColor(colors?.[0], DEFAULT_PRIMARY);
  const secondary = safeColor(colors?.[1], '#ffffff');
  const tertiary = safeColor(colors?.[2], secondary);
  const initials = initialsFor(name || 'Time');
  const clipId = `js-shield-${++clipCounter}`;

  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  svg.setAttribute('class', 'shield');
  svg.setAttribute('width', size);
  svg.setAttribute('height', size);
  svg.setAttribute('viewBox', '0 0 40 46');
  svg.setAttribute('role', 'img');
  svg.setAttribute('aria-label', label);
  svg.innerHTML =
    `<defs><clipPath id="${clipId}"><path d="${SHIELD_PATH}"/></clipPath></defs>` +
    `<g clip-path="url(#${clipId})"><rect width="40" height="46" fill="${primary}"/>` +
    `<rect x="0" y="27" width="40" height="5" fill="${secondary}"/><rect x="0" y="32" width="40" height="3" fill="${tertiary}"/></g>` +
    `<path d="${SHIELD_PATH}" fill="none" stroke="rgba(0,0,0,.25)" stroke-width="1.5"/>` +
    `<text x="20" y="22" text-anchor="middle" font-family="Public Sans,Arial" font-weight="800" font-size="${initials.length > 2 ? 11 : 13}"></text>`;
  const text = svg.querySelector('text');
  text.setAttribute('fill', secondary);
  text.textContent = initials; // textContent evita injeção de HTML pelo nome
  return svg;
}

// Escudo de um time do catálogo (JSON): imagem enviada ou o gerado
export function teamShield(team, size) {
  if (team.shield_url) {
    const img = document.createElement('img');
    img.className = 'shield';
    img.src = team.shield_url;
    img.alt = `Escudo ${team.name}`;
    img.width = size;
    img.height = size;
    img.style.objectFit = 'contain';
    return img;
  }
  return shieldSvg(team.name, team.colors, size, `Escudo ${team.name}`);
}

// Linha com escudo, nome e referência, usada nas listas de busca e de parecidos
export function teamRow(team, size = 28) {
  const wrapper = document.createDocumentFragment();
  const info = document.createElement('div');
  const name = document.createElement('div');
  const reference = document.createElement('small');
  name.className = 'fw-semibold';
  name.textContent = team.name;
  reference.className = 'text-muted';
  reference.textContent = team.reference || 'Sem referência';
  info.append(name, reference);
  wrapper.append(teamShield(team, size), info);
  return wrapper;
}
