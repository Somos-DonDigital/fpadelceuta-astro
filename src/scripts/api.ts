import { notificar } from './ui';
// Cliente de la API propia (/api). Las cookies de sesión son HttpOnly: aquí nunca se tocan.
import { url } from '../lib/url';

export class ErrorApi extends Error {
  constructor(public estado: number, mensaje: string) { super(mensaje); }
}

async function peticion<T>(metodo: 'GET' | 'POST', ruta: string, cuerpo?: unknown): Promise<T> {
  const r = await fetch(url('api/' + ruta.replace(/^\//, '')), {
    method: metodo,
    credentials: 'same-origin',
    headers: cuerpo !== undefined ? { 'Content-Type': 'application/json' } : undefined,
    body: cuerpo !== undefined ? JSON.stringify(cuerpo) : undefined,
  });
  const datos = await r.json().catch(() => ({}));
  if (!r.ok) throw new ErrorApi(r.status, datos.error ?? 'No se ha podido completar la operación.');
  return datos as T;
}

export const api = {
  get: <T>(ruta: string) => peticion<T>('GET', ruta),
  post: <T>(ruta: string, cuerpo: unknown = {}) => peticion<T>('POST', ruta, cuerpo),
};

/**
 * Si la sesión no vale, manda a la página de acceso sin mostrar ningún aviso de error
 * (la promesa se queda pendiente mientras el navegador cambia de página).
 */
export function exigirSesion(e: unknown, destino: 'jugador' | 'admin' = 'jugador'): Promise<never> {
  if (e instanceof ErrorApi && e.estado === 401) {
    // Recuerda a dónde iba (p. ej. «Inscribirme» en un torneo concreto) para volver tras entrar.
    if (destino === 'jugador') {
      try { localStorage.setItem('fpc-volver', JSON.stringify({ a: location.pathname + location.search + location.hash, t: Date.now() })); } catch {}
    }
    location.replace(url(destino === 'admin' ? 'admin/acceso/' : 'acceso/'));
    return new Promise<never>(() => {});
  }
  return Promise.reject(e);
}

export async function salir() {
  await api.post('acceso/salir').catch(() => {});
  location.href = url('');
}

/** Cierra la sesión de administración (gestion.fpadelceuta.com) y vuelve a su página de acceso. */
export async function salirGestion() {
  await api.post('gestion/salir').catch(() => {});
  location.href = url('admin/acceso/');
}

/** Envía al navegador a la pasarela de Redsys con el formulario firmado por el servidor. */
export function irAlTpv(f: { url: string; Ds_SignatureVersion: string; Ds_MerchantParameters: string; Ds_Signature: string }) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = f.url;
  for (const k of ['Ds_SignatureVersion', 'Ds_MerchantParameters', 'Ds_Signature'] as const) {
    const i = document.createElement('input');
    i.type = 'hidden'; i.name = k; i.value = f[k];
    form.append(i);
  }
  document.body.append(form);
  form.submit();
}

// ── Formato ───────────────────────────────────────────────────────────
export const h = (v: unknown) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!);
export const eur = (cent: number) => (cent / 100).toLocaleString('es-ES', { style: 'currency', currency: 'EUR' });
export const fecha = (iso?: string | null, conHora = false) => !iso ? '—' :
  new Date(iso.length === 10 ? iso + 'T12:00:00' : iso).toLocaleString('es-ES', conHora
    ? { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Ceuta' }
    : { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Africa/Ceuta' });
export const rango = (inicio: string, fin: string) => inicio === fin ? fecha(inicio) : `Del ${fecha(inicio).replace(/ de \d{4}$/, '')} al ${fecha(fin)}`;

export const ESTADO_PAGO: Record<string, [string, string]> = {
  autorizado: ['Pagado', 'estado-pagado'],
  denegado: ['Denegado', 'estado-fallido'],
  cancelado: ['Cancelado', 'estado-caducado'],
  iniciado: ['En curso', 'estado-pendiente'],
};
export const ESTADO_INS: Record<string, [string, string]> = {
  confirmada: ['Inscrita', 'estado-pagado'],
  pendiente: ['Pendiente de pago', 'estado-pendiente'],
  cancelada: ['Anulada', 'estado-devuelto'],
};
export const ESTADO_TORNEO: Record<string, [string, string]> = {
  abierto: ['Inscripción abierta', 'estado-pagado'],
  cerrado: ['Inscripción cerrada', 'estado-pendiente'],
  finalizado: ['Finalizado', 'estado-devuelto'],
  borrador: ['Borrador', 'estado-devuelto'],
};
export const chip = (mapa: Record<string, [string, string]>, k: string) => {
  const [t, c] = mapa[k] ?? [k, 'estado-devuelto'];
  return `<span class="${c}">${h(t)}</span>`;
};

export function tabla(cols: string[], filas: string[], vacio = 'Todavía no hay nada aquí.') {
  return filas.length
    ? `<div class="tabla-wrap bg-white" tabindex="0" role="region"><table class="tabla"><thead><tr>${cols.map((c) => `<th scope="col">${h(c)}</th>`).join('')}</tr></thead><tbody>${filas.join('')}</tbody></table></div>`
    : `<p class="text-sm">${h(vacio)}</p>`;
}

/**
 * Avisos de la web: siempre con SweetAlert2. Con `persistente` además se deja el mensaje
 * escrito en la página (p. ej. el resultado de un pago, para poder volver a leerlo).
 */
export function aviso(el: HTMLElement, tipo: 'ok' | 'error' | 'info', html: string, persistente = false) {
  if (persistente) {
    const c = { ok: 'border-ok bg-fpc-50', error: 'border-ko bg-red-50', info: 'border-fpc-700 bg-fpc-50' }[tipo];
    el.innerHTML = `<p class="border-l-4 ${c} p-4">${html}</p>`;
    el.hidden = false;
  } else {
    el.hidden = true;
  }
  return notificar(tipo, html);
}

/** Página a la que volver tras entrar con el enlace mágico (solo dentro del área de jugador y durante 1 h). */
export function destinoTrasAcceso(): string {
  try {
    const v = JSON.parse(localStorage.getItem('fpc-volver') ?? 'null');
    localStorage.removeItem('fpc-volver');
    if (v && Date.now() - v.t < 3600_000 && typeof v.a === 'string' && v.a.startsWith(url('jugador/'))) return v.a;
  } catch {}
  return url('jugador/');
}
