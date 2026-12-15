// Animaciones de la web con GSAP. Solo se aplican si la persona no ha pedido reducir el movimiento;
// sin JavaScript o con «reducir movimiento» todo se ve igual, sin animar.
//   data-anim="sube"         → aparece subiendo al entrar en pantalla
//   data-anim="escala"       → aparece con un leve zoom (imágenes)
//   data-anim-grupo          → sus hijos directos aparecen uno detrás de otro
//   data-anim-hero           → entrada del titular de portada
//   data-contar="n"          → la cifra cuenta desde 0 hasta n al aparecer
//   main[data-auto-anim]     → en las páginas públicas, cada bloque sin animación propia aparece al bajar
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const mm = gsap.matchMedia();
mm.add('(prefers-reduced-motion: no-preference)', () => {
  gsap.defaults({ ease: 'power3.out', duration: 0.8 });

  document.querySelectorAll<HTMLElement>('[data-anim-hero]').forEach((el) => {
    gsap.from(el.children, { y: 40, autoAlpha: 0, stagger: 0.12, duration: 1, delay: 0.15 });
  });

  gsap.utils.toArray<HTMLElement>('[data-anim="sube"]').forEach((el) => {
    gsap.from(el, { y: 32, autoAlpha: 0, scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
  });

  gsap.utils.toArray<HTMLElement>('[data-anim="escala"]').forEach((el) => {
    gsap.from(el, { scale: 0.96, autoAlpha: 0, duration: 1, scrollTrigger: { trigger: el, start: 'top 90%', once: true } });
  });

  gsap.utils.toArray<HTMLElement>('[data-anim-grupo]').forEach((g) => {
    gsap.from(g.children, { y: 28, autoAlpha: 0, stagger: 0.08, duration: 0.7, scrollTrigger: { trigger: g, start: 'top 88%', once: true } });
  });

  // Mismo efecto en todas las páginas públicas: los bloques sin animación propia aparecen al bajar.
  const auto = gsap.utils.toArray<HTMLElement>('main[data-auto-anim] > section > .contenedor')
    .filter((el) => !el.matches('[data-anim],[data-anim-grupo],[data-anim-hero]') && !el.querySelector('[data-anim],[data-anim-grupo],[data-anim-hero]') && el.getBoundingClientRect().top > innerHeight * 0.9);
  auto.forEach((el) => {
    gsap.from(el, { y: 28, autoAlpha: 0, duration: 0.7, scrollTrigger: { trigger: el, start: 'top 90%', once: true } });
  });

  // Cifras que cuentan hasta su valor.
  gsap.utils.toArray<HTMLElement>('[data-contar]').forEach((el) => {
    const fin = Number(el.dataset.contar) || 0;
    const o = { n: 0 };
    gsap.to(o, {
      n: fin, duration: 1.6, ease: 'power2.out',
      scrollTrigger: { trigger: el, start: 'top 92%', once: true },
      onUpdate: () => { el.textContent = Math.round(o.n).toLocaleString('es-ES'); },
    });
  });

  // Si la altura de la página cambia (imágenes diferidas, contenido que llega de la API), recalcula los
  // puntos de disparo. Siempre en modo «seguro»: ScrollTrigger espera a que el scroll se detenga, porque un
  // refresh() inmediato pone el scroll a 0 y lo restaura, y en el móvil (sobre todo iPhone) eso corta la
  // inercia del dedo y hace que la página salte hacia arriba sola.
  let alto = document.documentElement.scrollHeight;
  let espera = 0;
  new ResizeObserver(() => {
    const nuevo = document.documentElement.scrollHeight;
    if (Math.abs(nuevo - alto) < 2) return;
    alto = nuevo;
    clearTimeout(espera);
    espera = window.setTimeout(() => ScrollTrigger.refresh(true), 200);
  }).observe(document.body);
});
