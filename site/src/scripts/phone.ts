// Telefon alanları: yalnızca rakam, boşluk, +, -, ( ) yazılabilir. Harfler yazarken ve yapıştırırken anında silinir.
const ALLOWED = /[^\d+()\s-]/g;

export const phoneDigits = (v: string) => v.replace(/\D/g, '').length;
// Türkiye için 10–11, uluslararası numaralar için en fazla 15 rakam
export const isValidPhone = (v: string) => {
  const n = phoneDigits(v);
  return n >= 10 && n <= 15;
};

export function initPhoneInputs() {
  document.addEventListener('input', (e) => {
    const el = e.target as HTMLInputElement;
    if (!(el instanceof HTMLInputElement) || el.type !== 'tel') return;
    const clean = el.value.replace(ALLOWED, '').slice(0, 20);
    if (clean !== el.value) {
      const pos = Math.max(0, (el.selectionStart ?? clean.length) - (el.value.length - clean.length));
      el.value = clean;
      el.setSelectionRange(pos, pos);
    }
  });
}
