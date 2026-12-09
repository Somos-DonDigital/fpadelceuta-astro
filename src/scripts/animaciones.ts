// Animaciones de la web con GSAP. Solo se aplican si la persona no ha pedido reducir el movimiento;
// sin JavaScript o con «reducir movimiento» todo se ve igual, sin animar.
//   data-anim="sube"         → aparece subiendo al entrar en pantalla
//   data-anim="escala"       → aparece con un leve zoom (imágenes)
//   data-anim-grupo          → sus hijos directos aparecen uno detrás de otro
//   data-anim-hero           → entrada del titular de portada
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

  // Las imágenes diferidas cambian la altura de la página: recalcula los puntos de disparo.
  const refrescar = () => ScrollTrigger.refresh();
  addEventListener('load', refrescar, { once: true });
  document.querySelectorAll('img[loading="lazy"]').forEach((i) => i.addEventListener('load', refrescar, { once: true }));
});
