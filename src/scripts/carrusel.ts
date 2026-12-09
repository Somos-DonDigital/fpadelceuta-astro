/**
 * Carrusel accesible y ligero (réplica del comportamiento de los carruseles de la web original):
 * flechas, puntos, teclado (← →), arrastre con el dedo o el ratón y diapositivas ocultas con `inert`.
 *
 * Marcado:
 *   [data-carrusel] > .c-viewport > .c-track > .c-slide*
 *   [data-c-prev] [data-c-next] [data-c-dot="n"] .c-live (opcionales)
 */
export function iniciarCarrusel(root: HTMLElement) {
  if (root.dataset.listo) return;
  root.dataset.listo = '1';
  const track = root.querySelector<HTMLElement>('.c-track');
  const slides = [...root.querySelectorAll<HTMLElement>('.c-slide')];
  if (!track || slides.length < 2) return;

  const prev = root.querySelector<HTMLButtonElement>('[data-c-prev]');
  const next = root.querySelector<HTMLButtonElement>('[data-c-next]');
  const dots = [...root.querySelectorAll<HTMLButtonElement>('[data-c-dot]')];
  const live = root.querySelector<HTMLElement>('.c-live');
  let actual = 0;

  const desplazamiento = (i: number) => slides[i].offsetLeft - slides[0].offsetLeft;

  function ir(i: number, anunciar = true) {
    actual = Math.max(0, Math.min(slides.length - 1, i));
    track!.style.transform = `translate3d(${-desplazamiento(actual)}px,0,0)`;
    slides.forEach((s, n) => {
      const activa = n === actual;
      s.classList.toggle('is-active', activa);
      s.inert = !activa;
    });
    dots.forEach((d, n) => {
      d.classList.toggle('is-active', n === actual);
      d.setAttribute('aria-current', n === actual ? 'true' : 'false');
    });
    if (prev) prev.disabled = actual === 0;
    if (next) next.disabled = actual === slides.length - 1;
    if (live && anunciar) live.textContent = `${actual + 1} de ${slides.length}`;
  }

  prev?.addEventListener('click', () => ir(actual - 1));
  next?.addEventListener('click', () => ir(actual + 1));
  dots.forEach((d) => d.addEventListener('click', () => ir(Number(d.dataset.cDot))));
  root.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') { e.preventDefault(); ir(actual - 1); }
    if (e.key === 'ArrowRight') { e.preventDefault(); ir(actual + 1); }
  });
  // Arrastre (dedo o ratón)
  let x0 = 0, y0 = 0, dx = 0, arrastrando = false, horizontal: boolean | null = null;
  track.addEventListener('pointerdown', (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    x0 = e.clientX; y0 = e.clientY; dx = 0; arrastrando = true; horizontal = null;
  });
  track.addEventListener('pointermove', (e) => {
    if (!arrastrando) return;
    const mx = e.clientX - x0, my = e.clientY - y0;
    if (horizontal === null && Math.abs(mx) + Math.abs(my) > 8) {
      horizontal = Math.abs(mx) > Math.abs(my);
      if (horizontal) { track.setPointerCapture(e.pointerId); track.classList.add('is-dragging'); }
    }
    if (!horizontal) return;
    dx = mx;
    track.style.transform = `translate3d(${-desplazamiento(actual) + dx}px,0,0)`;
  });
  const soltar = () => {
    if (!arrastrando) return;
    arrastrando = false;
    track.classList.remove('is-dragging');
    if (horizontal && Math.abs(dx) > 50) ir(actual + (dx < 0 ? 1 : -1)); else ir(actual, false);
  };
  track.addEventListener('pointerup', soltar);
  track.addEventListener('pointercancel', soltar);
  // Tras arrastrar no se abre el enlace que hubiera debajo
  track.addEventListener('click', (e) => { if (Math.abs(dx) > 8) { e.preventDefault(); e.stopPropagation(); dx = 0; } }, true);

  new ResizeObserver(() => ir(actual, false)).observe(root);
  ir(0, false);
}

document.querySelectorAll<HTMLElement>('[data-carrusel]').forEach(iniciarCarrusel);
