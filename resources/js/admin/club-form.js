// Formulário de dados do time: prévia do escudo e das cores, checagem do endereço e passo a passo
import { attachPhoneMask } from './phone-mask';
import { shieldSvg } from './shield';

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
  attachPhoneMask(form.querySelector('[data-phone]'));
  setupWizard(form);
});
