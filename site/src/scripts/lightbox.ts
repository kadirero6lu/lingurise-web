// Galeri fotoğraflarına tıklayınca neredeyse tam ekran açılan görüntüleyici.
// .bento__item veya [data-lightbox] içindeki görsellerde çalışır; oklar, Esc ve kaydırma desteklenir.
const SELECTOR = '.bento__item img, [data-lightbox] img';

const largest = (img: HTMLImageElement) => {
  const set = img.getAttribute('srcset');
  if (!set) return img.currentSrc || img.src;
  return set
    .split(',')
    .map((s) => s.trim().split(/\s+/))
    .map(([url, w]) => ({ url, w: parseInt(w) || 0 }))
    .sort((a, b) => b.w - a.w)[0].url;
};

export function initLightbox() {
  const imgs = () => [...document.querySelectorAll<HTMLImageElement>(SELECTOR)];
  if (!imgs().length) return;

  const box = document.createElement('div');
  box.className = 'lb';
  box.hidden = true;
  box.setAttribute('role', 'dialog');
  box.setAttribute('aria-modal', 'true');
  box.setAttribute('aria-label', 'Fotoğraf görüntüleyici');
  box.innerHTML = `
    <button class="lb__btn lb__close" aria-label="Kapat">&times;</button>
    <button class="lb__btn lb__prev" aria-label="Önceki fotoğraf">&#8249;</button>
    <img class="lb__img" alt="" />
    <button class="lb__btn lb__next" aria-label="Sonraki fotoğraf">&#8250;</button>
    <span class="lb__count" aria-live="polite"></span>`;
  document.body.append(box);
  const view = box.querySelector<HTMLImageElement>('.lb__img')!;
  const count = box.querySelector<HTMLElement>('.lb__count')!;
  let group: HTMLImageElement[] = [];
  let idx = 0;
  let lastFocus: Element | null = null;

  const show = (i: number) => {
    idx = (i + group.length) % group.length;
    view.src = largest(group[idx]);
    view.alt = group[idx].alt;
    count.textContent = group.length > 1 ? `${idx + 1} / ${group.length}` : '';
    box.classList.toggle('lb--single', group.length < 2);
  };
  const open = (img: HTMLImageElement) => {
    const scope = img.closest('.bento, [data-lightbox]') ?? document;
    group = [...scope.querySelectorAll<HTMLImageElement>(SELECTOR)];
    lastFocus = document.activeElement;
    show(group.indexOf(img));
    box.hidden = false;
    requestAnimationFrame(() => box.classList.add('is-open'));
    document.documentElement.style.overflow = 'hidden';
    box.tabIndex = -1;
    box.focus({ preventScroll: true });
  };
  const close = () => {
    box.classList.remove('is-open');
    document.documentElement.style.overflow = '';
    setTimeout(() => { box.hidden = true; view.removeAttribute('src'); }, 200);
    (lastFocus as HTMLElement | null)?.focus?.();
  };

  imgs().forEach((img) => {
    img.style.cursor = 'zoom-in';
    img.addEventListener('click', () => open(img));
  });
  box.addEventListener('click', (e) => {
    const t = e.target as HTMLElement;
    if (t.closest('.lb__prev')) show(idx - 1);
    else if (t.closest('.lb__next')) show(idx + 1);
    else if (t === box || t.closest('.lb__close')) close();
  });
  document.addEventListener('keydown', (e) => {
    if (box.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(idx - 1);
    if (e.key === 'ArrowRight') show(idx + 1);
  });
  let x0 = 0;
  box.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  box.addEventListener('touchend', (e) => {
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
  });
}
