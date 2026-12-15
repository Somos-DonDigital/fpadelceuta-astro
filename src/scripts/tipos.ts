// Tipos de las respuestas de la API.
export interface Torneo {
  id: number; slug: string; nombre: string; inicio: string; fin: string; cierre: string; sede: string;
  categorias: string[]; precio_cent: number; estado: 'borrador' | 'abierto' | 'cerrado' | 'finalizado'; premios: { campeon: string; finalista: string; consolacion: string; otros: string }; abierto: boolean; imagen: string | null;
}
export interface InscripcionJugador {
  id: number; torneo_id: number; torneo: string; inicio: string; fin: string; categoria: string;
  estado: 'pendiente' | 'confirmada' | 'cancelada'; importe_cent: number; companero: string; pago_yo: boolean;
  pagador_previsto: string; creado_en: string; confirmada_en: string | null; resultado: string | null; se_puede_pagar: boolean;
  justificante: string | null;
}
export interface PanelJugador {
  jugador: { id: number; nombre: string; apellidos: string; licencia: string; federacion: 'federado' | 'no_federado' | 'sin_confirmar'; email: string; telefono: string; dni: string };
  inscripciones: InscripcionJugador[];
  pagos: { pedido: string; torneo: string; importe_cent: number; estado: string; fecha: string; justificante: string | null }[];
  abiertos: Torneo[];
  historial: { torneo: string; categoria: string; pareja: string; fecha: string | null }[];
}
export interface Yo { email: string; admin: boolean; jugador_id: number | null; fichas: { id: number; nombre: string; apellidos: string; licencia: string }[] }
export interface FormTpv { url: string; Ds_SignatureVersion: string; Ds_MerchantParameters: string; Ds_Signature: string }
