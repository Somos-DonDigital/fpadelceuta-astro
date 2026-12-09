// "Backend" simulado de la demo: todo vive en localStorage de este navegador.
// En producción esto sería una API + base de datos, y la confirmación del pago llegaría
// por la notificación online (servidor a servidor) del TPV Virtual de CaixaBank (Redsys).
import { JUGADORES, TORNEOS, type Jugador, type Torneo } from '../data/demo';

export type EstadoInscripcion = 'pendiente' | 'confirmada' | 'cancelada';
export type EstadoPago = 'autorizado' | 'denegado' | 'cancelado';

export interface Pago {
  id: string;
  pedido: string; // Ds_Merchant_Order
  inscripcionId: string;
  torneoId: string;
  pagadorId: string;
  importe: number;
  fecha: string; // ISO
  estado: EstadoPago;
  respuesta: string; // Ds_Response
  autorizacion?: string; // Ds_AuthorisationCode
  tarjeta: string;
}
export interface Inscripcion {
  id: string;
  torneoId: string;
  categoria: string;
  jugadores: [string, string];
  inscritoPor: string;
  pagadorPrevisto: string;
  fecha: string; // ISO: alta del formulario
  confirmadaEn?: string;
  estado: EstadoInscripcion;
  pagoId?: string;
  resultado?: { ronda: string; puntos: number };
}
export interface Estado { version: number; inscripciones: Inscripcion[]; pagos: Pago[]; sesion?: string }

const CLAVE = 'fpc-demo-v1';
const VERSION = 1;
const TARJETA = '4548 81** **** 0003';

let n = 0;
const uid = (p: string) => `${p}-${Date.now().toString(36)}-${(n++).toString(36)}${Math.random().toString(36).slice(2, 6)}`;
const pedidoNuevo = () => (Date.now().toString().slice(-8) + Math.floor(1000 + Math.random() * 9000)).slice(0, 12);
const autorizacion = () => String(Math.floor(100000 + Math.random() * 900000));

function semilla(): Estado {
  const ins: Inscripcion[] = [];
  const pagos: Pago[] = [];
  let pedido = 260001;
  const add = (
    torneoId: string, categoria: string, a: string, b: string, inscritoPor: string, pagador: string | null,
    fechaAlta: string, minutosPago = 6, resultado?: Inscripcion['resultado'], fallidoAntes = false,
  ) => {
    const t = TORNEOS.find((x) => x.id === torneoId)!;
    const i: Inscripcion = {
      id: `ins-${ins.length + 1}`, torneoId, categoria, jugadores: [a, b], inscritoPor,
      pagadorPrevisto: pagador ?? b, fecha: fechaAlta, estado: 'pendiente', resultado,
    };
    const momento = (min: number) => new Date(new Date(fechaAlta).getTime() + min * 60000).toISOString();
    if (fallidoAntes) {
      pagos.push({ id: `pag-${pagos.length + 1}`, pedido: String(pedido++).padStart(12, '0'), inscripcionId: i.id, torneoId, pagadorId: pagador ?? inscritoPor, importe: t.precio, fecha: momento(minutosPago - 3), estado: 'denegado', respuesta: '0190', tarjeta: '4548 81** **** 0003' });
    }
    if (pagador) {
      const p: Pago = { id: `pag-${pagos.length + 1}`, pedido: String(pedido++).padStart(12, '0'), inscripcionId: i.id, torneoId, pagadorId: pagador, importe: t.precio, fecha: momento(minutosPago), estado: 'autorizado', respuesta: '0000', autorizacion: String(100000 + ((pedido * 7919) % 900000)), tarjeta: TARJETA };
      pagos.push(p);
      i.estado = 'confirmada'; i.pagoId = p.id; i.confirmadaEn = p.fecha;
    }
    ins.push(i);
  };
  // III Torneo F.P.C 2026 (finalizado)
  add('iii-torneo-fpc-2026', '1ª Masculina', 'j3', 'j4', 'j3', 'j4', '2026-10-02T18:12:00Z', 5, { ronda: 'Campeones', puntos: 300 });
  add('iii-torneo-fpc-2026', '1ª Masculina', 'j1', 'j2', 'j1', 'j1', '2026-10-03T09:40:00Z', 4, { ronda: 'Finalistas', puntos: 180 });
  add('iii-torneo-fpc-2026', '1ª Masculina', 'j5', 'j6', 'j6', 'j6', '2026-10-05T20:05:00Z', 3, { ronda: 'Semifinales', puntos: 110 });
  add('iii-torneo-fpc-2026', '1ª Femenina', 'j11', 'j12', 'j12', 'j11', '2026-10-04T11:21:00Z', 8, { ronda: 'Campeonas', puntos: 300 });
  add('iii-torneo-fpc-2026', '1ª Femenina', 'j9', 'j10', 'j9', 'j9', '2026-10-06T16:33:00Z', 2, { ronda: 'Finalistas', puntos: 180 });
  add('iii-torneo-fpc-2026', 'Mixto', 'j7', 'j13', 'j13', 'j7', '2026-10-08T10:02:00Z', 15, { ronda: 'Cuartos de final', puntos: 60 });
  // Campeonato de Ceuta 2026 (finalizado)
  add('campeonato-ceuta-2026', '1ª Masculina', 'j1', 'j2', 'j2', 'j2', '2026-11-05T19:45:00Z', 4, { ronda: 'Campeones', puntos: 400 });
  add('campeonato-ceuta-2026', '1ª Masculina', 'j3', 'j4', 'j4', 'j3', '2026-11-06T08:30:00Z', 25, { ronda: 'Finalistas', puntos: 240 });
  add('campeonato-ceuta-2026', '2ª Masculina', 'j7', 'j8', 'j7', 'j8', '2026-11-09T13:10:00Z', 6, { ronda: 'Semifinales', puntos: 90 }, true);
  add('campeonato-ceuta-2026', '1ª Femenina', 'j9', 'j10', 'j10', 'j10', '2026-11-07T17:55:00Z', 3, { ronda: 'Campeonas', puntos: 400 });
  add('campeonato-ceuta-2026', '1ª Femenina', 'j11', 'j12', 'j11', 'j11', '2026-11-08T21:15:00Z', 5, { ronda: 'Finalistas', puntos: 240 });
  add('campeonato-ceuta-2026', 'Mixto', 'j5', 'j14', 'j14', 'j5', '2026-11-12T12:00:00Z', 40, { ronda: 'Fase de grupos', puntos: 25 });
  // Torneo de Navidad 2026 (abierto)
  add('navidad-2026', '1ª Masculina', 'j1', 'j2', 'j1', 'j1', '2026-12-01T18:20:00Z', 4);
  add('navidad-2026', '1ª Masculina', 'j3', 'j4', 'j3', 'j4', '2026-12-02T10:05:00Z', 90);
  add('navidad-2026', '1ª Femenina', 'j9', 'j10', 'j9', 'j10', '2026-12-03T09:12:00Z', 12);
  add('navidad-2026', 'Mixto', 'j6', 'j13', 'j13', 'j13', '2026-12-04T20:41:00Z', 6, undefined, true);
  add('navidad-2026', '1ª Femenina', 'j11', 'j12', 'j11', null, '2026-12-07T19:30:00Z'); // pendiente: paga la compañera
  add('navidad-2026', '2ª Masculina', 'j7', 'j8', 'j8', null, '2026-12-08T12:10:00Z'); // pendiente
  // Open Ciudad de Ceuta 2027 (abierto)
  add('open-ceuta-2027', '1ª Masculina', 'j3', 'j4', 'j4', 'j4', '2026-12-05T11:00:00Z', 3);
  add('open-ceuta-2027', '1ª Femenina', 'j9', 'j12', 'j12', 'j9', '2026-12-06T17:20:00Z', 30);
  return { version: VERSION, inscripciones: ins, pagos, sesion: 'j1' };
}

export function cargar(): Estado {
  try {
    const e = JSON.parse(localStorage.getItem(CLAVE) || 'null') as Estado | null;
    if (e && e.version === VERSION) return e;
  } catch {}
  const s = semilla();
  guardar(s);
  return s;
}
export const guardar = (e: Estado) => localStorage.setItem(CLAVE, JSON.stringify(e));
export const reiniciar = () => localStorage.removeItem(CLAVE);

export const jugador = (id?: string): Jugador | undefined => JUGADORES.find((x) => x.id === id);
export const torneo = (id?: string): Torneo | undefined => TORNEOS.find((x) => x.id === id);
export const nombre = (id?: string) => jugador(id)?.nombre ?? '—';

export function setSesion(id: string) { const e = cargar(); e.sesion = id; guardar(e); }

/** Alta del formulario. NO es una inscripción todavía: queda pendiente hasta que se pague. */
export function crearInscripcion(d: { torneoId: string; categoria: string; inscritoPor: string; companero: string; pagaCompanero: boolean }) {
  const e = cargar();
  if (d.inscritoPor === d.companero) throw new Error('Elige un compañero o compañera distinto de ti.');
  const ocupado = e.inscripciones.find((i) => i.torneoId === d.torneoId && i.estado !== 'cancelada' && i.jugadores.some((x) => x === d.inscritoPor || x === d.companero));
  if (ocupado) throw new Error(`${nombre(ocupado.jugadores.find((x) => x === d.inscritoPor || x === d.companero))} ya tiene una inscripción (${ocupado.estado}) en este torneo.`);
  const i: Inscripcion = {
    id: uid('ins'), torneoId: d.torneoId, categoria: d.categoria, jugadores: [d.inscritoPor, d.companero],
    inscritoPor: d.inscritoPor, pagadorPrevisto: d.pagaCompanero ? d.companero : d.inscritoPor,
    fecha: new Date().toISOString(), estado: 'pendiente',
  };
  e.inscripciones.push(i);
  guardar(e);
  return i;
}

/** Simula la respuesta del TPV. Solo un pago autorizado confirma la inscripción. */
export function registrarPago(inscripcionId: string, pagadorId: string, autorizado: boolean, cancelado = false) {
  const e = cargar();
  const i = e.inscripciones.find((x) => x.id === inscripcionId);
  if (!i) throw new Error('Inscripción no encontrada');
  if (i.estado === 'confirmada') return { i, p: e.pagos.find((x) => x.id === i.pagoId)! };
  const t = torneo(i.torneoId)!;
  const p: Pago = {
    id: uid('pag'), pedido: pedidoNuevo(), inscripcionId, torneoId: i.torneoId, pagadorId, importe: t.precio,
    fecha: new Date().toISOString(), estado: cancelado ? 'cancelado' : autorizado ? 'autorizado' : 'denegado',
    respuesta: cancelado ? '9915' : autorizado ? '0000' : '0190', autorizacion: autorizado ? autorizacion() : undefined, tarjeta: TARJETA,
  };
  e.pagos.push(p);
  if (autorizado && !cancelado) { i.estado = 'confirmada'; i.pagoId = p.id; i.confirmadaEn = p.fecha; }
  guardar(e);
  return { i, p };
}

export function cancelarInscripcion(id: string) {
  const e = cargar();
  const i = e.inscripciones.find((x) => x.id === id);
  if (i && i.estado === 'pendiente') { i.estado = 'cancelada'; guardar(e); }
}

/** Escapa texto para insertarlo en plantillas HTML. */
export const h = (v: unknown) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!);
