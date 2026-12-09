// Avisos y confirmaciones de toda la web con SweetAlert2, con el estilo de la Federación.
import Swal, { type SweetAlertIcon } from 'sweetalert2';

const base = Swal.mixin({
  buttonsStyling: false,
  showClass: { popup: 'swal-entra' },
  hideClass: { popup: 'swal-sale' },
  customClass: {
    popup: 'swal-fpc',
    title: 'swal-fpc-titulo',
    htmlContainer: 'swal-fpc-texto',
    actions: 'swal-fpc-acciones',
    confirmButton: 'btn bg-fpc-700 text-white hover:bg-fpc-950',
    cancelButton: 'btn border border-fpc-700 bg-white text-fpc-700 hover:bg-fpc-50',
    denyButton: 'btn bg-ko text-white',
  },
  confirmButtonText: 'Entendido',
  cancelButtonText: 'Cancelar',
});

const ICONO: Record<'ok' | 'error' | 'info' | 'aviso', SweetAlertIcon> = { ok: 'success', error: 'error', info: 'info', aviso: 'warning' };
const TITULO = { ok: 'Hecho', error: 'Algo no ha ido bien', info: 'Información', aviso: 'Atención' };

/** Ventana de aviso. `html` ya debe venir escapado. */
export function notificar(tipo: keyof typeof ICONO, html: string, titulo = TITULO[tipo]) {
  return base.fire({ icon: ICONO[tipo], title: titulo, html });
}

/** Aviso breve en una esquina, sin botón (para confirmar acciones rápidas). */
export function tostada(tipo: keyof typeof ICONO, texto: string) {
  return Swal.fire({
    toast: true, position: 'top-end', icon: ICONO[tipo], title: texto, timer: 3500, timerProgressBar: true,
    showConfirmButton: false, customClass: { popup: 'swal-fpc swal-fpc-tostada' },
  });
}

/** Confirmación con dos botones. Devuelve true si la persona acepta. */
export async function confirmar(texto: string, { titulo = '¿Seguro?', aceptar = 'Sí, continuar', peligro = false } = {}) {
  const r = await base.fire({
    icon: peligro ? 'warning' : 'question', title: titulo, html: texto, showCancelButton: true, confirmButtonText: aceptar,
    focusCancel: peligro, reverseButtons: true,
    customClass: peligro ? { confirmButton: 'btn bg-ko text-white hover:bg-red-800' } : undefined,
  });
  return r.isConfirmed;
}

/** Ventana de espera mientras se hace algo (p. ej. redirigir al TPV). Se cierra con cerrarEspera(). */
export function esperar(texto: string) {
  base.fire({ title: texto, allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });
}
export const cerrarEspera = () => Swal.close();
