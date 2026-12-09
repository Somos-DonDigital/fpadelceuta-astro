// Sincroniza aria-invalid y el mensaje de error con :user-invalid (Modern Web Guidance: accessible-error-announcement).
export function activarValidacion(root: Document | HTMLElement = document) {
  const linkError = (el: HTMLElement, shown: boolean) => {
    const errorId = el.dataset.error;
    if (!errorId) return;
    const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
  };
  const announcer = document.createElement('div');
  announcer.setAttribute('aria-live', 'polite');
  announcer.className = 'visually-hidden';
  document.body.append(announcer);
  let timer: number | undefined;
  const flagged = new WeakSet<Element>();
  const announced = new WeakSet<Element>();
  const sync = (el: EventTarget | null, announce = false) => {
    if (!(el instanceof HTMLElement) || !el.matches('input, select, textarea')) return;
    let invalid = false;
    try { invalid = el.matches(':user-invalid'); } catch { invalid = !(el as HTMLInputElement).validity.valid && flagged.has(el); }
    if (invalid) {
      if (announce && !announced.has(el)) {
        const err = document.getElementById(el.dataset.error || '');
        const label = (el as HTMLInputElement).labels?.[0]?.textContent?.trim();
        clearTimeout(timer);
        announcer.textContent = '';
        timer = window.setTimeout(() => { announcer.textContent = `${label ? label + ': ' : ''}${err?.textContent?.trim() ?? ''}`; }, 500);
        announced.add(el);
      }
      el.setAttribute('aria-invalid', 'true');
      linkError(el, true);
      flagged.add(el);
    } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
      el.setAttribute('aria-invalid', 'false');
      linkError(el, false);
      flagged.delete(el);
      announced.delete(el);
    }
  };
  root.querySelectorAll('input, select, textarea').forEach((el) => sync(el));
  root.addEventListener('blur', (e) => sync(e.target, true), true);
  root.addEventListener('input', (e) => { if ((e.target as Element).hasAttribute?.('aria-invalid')) sync(e.target); });
  root.addEventListener('change', (e) => sync(e.target, true), true);
  root.addEventListener('invalid', (e) => { announced.add(e.target as Element); sync(e.target); }, true);
}
