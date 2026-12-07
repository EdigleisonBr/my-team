// Celular: aplica a máscara (16) 99999-9999 enquanto digita
export function formatPhone(value) {
  const digits = value.replace(/\D/g, '').slice(0, 11);
  if (digits.length <= 2) return digits ? `(${digits}` : '';
  if (digits.length <= 6) return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
  const split = digits.length === 11 ? 7 : 6;
  return `(${digits.slice(0, 2)}) ${digits.slice(2, split)}-${digits.slice(split)}`;
}

export function attachPhoneMask(input) {
  if (!input) return;
  input.addEventListener('input', () => { input.value = formatPhone(input.value); });
}
