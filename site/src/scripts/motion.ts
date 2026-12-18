import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

export function initMotion() {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Yumuşak kaydırma (EC / Stafford House hissi)
  if (!reduce) {
    const lenis = new Lenis({ duration: 1.1, easing: (t) => 1 - Math.pow(1 - t, 4), anchors: { offset: -150 } });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);
    // Mobil menü açıkken kaydırmayı durdur
    new MutationObserver(() => {
      document.documentElement.style.overflow === 'hidden' ? lenis.stop() : lenis.start();
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['style'] });
  }

  if (reduce) {
    document.querySelectorAll<HTMLElement>('[data-reveal]').forEach((el) => (el.style.opacity = '1'));
  } else {
    // Bölüm girişleri — [data-reveal] ve gruplar için [data-stagger]
    ScrollTrigger.batch('[data-reveal]:not([data-stagger] [data-reveal])', {
      start: 'top 88%',
      once: true,
      onEnter: (els) =>
        gsap.to(els, { opacity: 1, y: 0, scale: 1, duration: 1, ease: 'expo.out', stagger: 0.08 }),
    });
    document.querySelectorAll<HTMLElement>('[data-stagger]').forEach((group) => {
      const kids = group.querySelectorAll<HTMLElement>('[data-reveal]');
      ScrollTrigger.create({
        trigger: group,
        start: 'top 85%',
        once: true,
        onEnter: () => gsap.to(kids, { opacity: 1, y: 0, scale: 1, duration: 1, ease: 'expo.out', stagger: 0.09 }),
      });
    });

    // Paralaks görseller
    document.querySelectorAll<HTMLElement>('[data-parallax]').forEach((el) => {
      const amt = Number(el.dataset.parallax || 12);
      gsap.fromTo(el, { yPercent: -amt / 2 }, {
        yPercent: amt / 2, ease: 'none',
        scrollTrigger: { trigger: el.parentElement, start: 'top bottom', end: 'bottom top', scrub: true },
      });
    });

    // Görsel "perde" açılışı (EF kolaj hissi)
    document.querySelectorAll<HTMLElement>('[data-curtain]').forEach((el) => {
      gsap.fromTo(el, { clipPath: 'inset(12% 12% 12% 12% round 24px)' }, {
        clipPath: 'inset(0% 0% 0% 0% round 16px)', ease: 'none',
        scrollTrigger: { trigger: el, start: 'top 90%', end: 'top 35%', scrub: true },
      });
    });
  }

  // Sayaçlar
  document.querySelectorAll<HTMLElement>('[data-count]').forEach((el) => {
    const end = Number(el.dataset.count);
    const fmt = (n: number) => Math.round(n).toLocaleString('tr-TR');
    if (reduce) { el.textContent = fmt(end); return; }
    const obj = { v: 0 };
    ScrollTrigger.create({
      trigger: el, start: 'top 90%', once: true,
      onEnter: () => gsap.to(obj, { v: end, duration: 2.2, ease: 'power3.out', onUpdate: () => (el.textContent = fmt(obj.v)) }),
    });
  });

  window.addEventListener('load', () => ScrollTrigger.refresh());
}
