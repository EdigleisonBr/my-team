// Formulário de dados do time: prévia do escudo e das cores, checagem do endereço e passo a passo

const SUFFIXES = ['FC', 'EC', 'AC', 'DC', 'SC', 'EF', 'FF'];
const STOPWORDS = ['e', 'de', 'da', 'do', 'das', 'dos'];

// Mesma regra do componente Shield (PHP): "Nonô FC" → "NFC", "Mega Star" → "MS", "Borracharia" → "BOR"
function initialsFor(name) {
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

// Escudo SVG gerado, igual ao componente <x-shield>
function shieldSvg(name, colors, size) {
  const [primary, secondary, tertiary] = colors;
  const initials = initialsFor(name || 'Seu time');
  const svgNs = 'http://www.w3.org/2000/svg';
  const path = 'M20 1 L38 7 V22 C38 34 30 41 20 45 C10 41 2 34 2 22 V7 Z';
  const clipId = 'preview-clip';

  const svg = document.createElementNS(svgNs, 'svg');
  svg.setAttribute('width', size);
  svg.setAttribute('height', size);
  svg.setAttribute('viewBox', '0 0 40 46');
  svg.setAttribute('role', 'img');
  svg.setAttribute('aria-label', 'Prévia do escudo');
  svg.innerHTML =
    `<defs><clipPath id="${clipId}"><path d="${path}"/></clipPath></defs>` +
    `<g clip-path="url(#${clipId})"><rect width="40" height="46" fill="${primary}"/>` +
    `<rect x="0" y="27" width="40" height="5" fill="${secondary}"/><rect x="0" y="32" width="40" height="3" fill="${tertiary}"/></g>` +
    `<path d="${path}" fill="none" stroke="rgba(0,0,0,.25)" stroke-width="1.5"/>` +
    `<text x="20" y="22" text-anchor="middle" font-family="Public Sans,Arial" font-weight="800" font-size="${initials.length > 2 ? 11 : 13}"></text>`;
  const text = svg.querySelector('text');
  text.setAttribute('fill', secondary);
  text.textContent = initials; // textContent evita injeção de HTML pelo nome
  return svg;
}

function setupPreview(form) {
  const nameInput = form.querySelector('[data-team-name]');
  const colorInputs = [...form.querySelectorAll('[data-team-color]')];
  const preview = form.querySelector('[data-shield-preview]');
  const fileInput = form.querySelector('[data-shield-input]');
  const removeInput = form.querySelector('[data-shield-remove]');
  const theme = form.querySelector('[data-theme-preview]');
  const themeName = form.querySelector('[data-theme-name]');
  let uploadedUrl = null;

  function render() {
    const colors = colorInputs.map((input) => input.value);
    const name = nameInput.value.trim() || 'Seu time';
    const savedUrl = removeInput && removeInput.checked ? null : preview.dataset.shieldUrl;
    const imageUrl = uploadedUrl || savedUrl;

    preview.replaceChildren();
    if (imageUrl) {
      const img = document.createElement('img');
      img.src = imageUrl;
      img.alt = 'Prévia do escudo';
      img.width = 96;
      img.height = 96;
      img.style.objectFit = 'contain';
      preview.append(img);
    } else {
      preview.append(shieldSvg(name, colors, 80));
    }

    theme.style.background = `linear-gradient(160deg, ${colors[0]}, ${colors[2]})`;
    themeName.textContent = name;
  }

  nameInput.addEventListener('input', render);
  colorInputs.forEach((input) => input.addEventListener('input', render));
  removeInput?.addEventListener('change', render);
  fileInput.addEventListener('change', () => {
    if (uploadedUrl) URL.revokeObjectURL(uploadedUrl);
    const file = fileInput.files[0];
    uploadedUrl = file ? URL.createObjectURL(file) : null;
    if (file && removeInput) removeInput.checked = false;
    render();
  });
  render();
}

// Endereço: normaliza enquanto digita e consulta a disponibilidade no servidor
function setupSlug(form) {
  const input = form.querySelector('[data-slug-input]');
  if (!input) return;
  const message = form.querySelector('[data-slug-message]');
  let timer = null;
  let lastChecked = null;

  const show = (ok, text) => {
    message.innerHTML = '';
    const span = document.createElement('span');
    span.className = ok ? 'text-success' : 'text-danger';
    span.innerHTML = `<i class="bx ${ok ? 'bx-check' : 'bx-x'}"></i> `;
    span.append(document.createTextNode(text));
    message.append(span);
    input.classList.toggle('is-invalid', !ok);
  };

  async function check() {
    const value = input.value.replace(/-+$/, '');
    if (value === lastChecked) return;
    lastChecked = value;
    try {
      const url = `${input.dataset.checkUrl}?slug=${encodeURIComponent(value)}`;
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await response.json();
      if (value === input.value.replace(/-+$/, '')) show(data.available, data.message);
    } catch {
      lastChecked = null; // sem conexão: o servidor valida de novo ao salvar
    }
  }

  input.addEventListener('input', () => {
    input.value = input.value
      .normalize('NFD').replace(/[̀-ͯ]/g, '')
      .toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/-{2,}/g, '-').replace(/^-/, '');
    clearTimeout(timer);
    timer = setTimeout(check, 350);
  });
  input.addEventListener('blur', () => {
    input.value = input.value.replace(/-+$/, '');
    check();
  });
}

// Celular: aplica a máscara (16) 99999-9999 enquanto digita
function setupPhone(form) {
  const input = form.querySelector('[data-phone]');
  if (!input) return;
  input.addEventListener('input', () => {
    const digits = input.value.replace(/\D/g, '').slice(0, 11);
    if (digits.length <= 2) {
      input.value = digits ? `(${digits}` : '';
    } else if (digits.length <= 6) {
      input.value = `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    } else {
      const split = digits.length === 11 ? 7 : 6;
      input.value = `(${digits.slice(0, 2)}) ${digits.slice(2, split)}-${digits.slice(split)}`;
    }
  });
}

// Passo a passo: um formulário só, dividido em passos; o envio acontece no último
function setupWizard(form) {
  if (!form.hasAttribute('data-wizard')) return;
  const steps = [...form.querySelectorAll('[data-wizard-step]')];
  const labels = [...document.querySelectorAll('[data-wizard-step-label]')];
  const back = form.querySelector('[data-wizard-back]');
  const next = form.querySelector('[data-wizard-next]');
  const submit = form.querySelector('[data-wizard-submit]');
  let current = Number(form.dataset.initialStep) || 1;

  function go(step) {
    current = Math.min(steps.length, Math.max(1, step));
    steps.forEach((section) => { section.hidden = Number(section.dataset.wizardStep) !== current; });
    labels.forEach((label) => {
      const number = Number(label.dataset.wizardStepLabel);
      label.classList.toggle('done', number < current);
      label.classList.toggle('on', number === current);
      label.toggleAttribute('aria-current', number === current);
    });
    back.style.visibility = current === 1 ? 'hidden' : 'visible';
    next.hidden = current === steps.length;
    submit.hidden = current !== steps.length;
    steps[current - 1].querySelector('input:not([type=hidden]):not([type=color])')?.focus();
  }

  // Campos obrigatórios do passo atual precisam estar preenchidos para avançar
  function stepIsValid() {
    const required = [...steps[current - 1].querySelectorAll('[required]')];
    const empty = required.find((input) => !input.value.trim());
    required.forEach((input) => { if (!input.value.trim()) input.classList.add('is-invalid'); });
    empty?.focus();
    return !empty;
  }

  next.addEventListener('click', () => { if (stepIsValid()) go(current + 1); });
  back.addEventListener('click', () => go(current - 1));
  // Enter num campo avança em vez de enviar antes do último passo
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && current < steps.length && event.target.tagName === 'INPUT') {
      event.preventDefault();
      next.click();
    }
  });
  form.querySelectorAll('[required]').forEach((input) => {
    input.addEventListener('input', () => { if (input.value.trim() && !input.matches('[data-slug-input]')) input.classList.remove('is-invalid'); });
  });
  go(current);
}

document.querySelectorAll('[data-club-form]').forEach((form) => {
  setupPreview(form);
  setupSlug(form);
  setupPhone(form);
  setupWizard(form);
});
