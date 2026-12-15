/**
 * Iconos propios de la Federación de Pádel de Ceuta.
 * Siguen las pautas de iconografía de Google (Material Symbols):
 *  - rejilla de 24 × 24 con 2 px de margen (zona útil de 20 × 20);
 *  - trazo uniforme de 2 px, extremos y uniones redondeados;
 *  - radio de esquina de 2 px en rectángulos, formas geométricas simples;
 *  - un solo color (currentColor): siempre en la paleta FPC.
 * Cada valor es el contenido interior del <svg viewBox="0 0 24 24">.
 */
export const ICONOS = {
  // Navegación
  flecha: '<path d="M5 12h14M13 6l6 6-6 6"/>',
  'flecha-atras': '<path d="M19 12H5M11 6l-6 6 6 6"/>',
  descargar: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
  imprimir: '<path d="M7 9V4h10v5"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M7 14h10v6H7z"/>',
  buscar: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  externo: '<path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
  anterior: '<path d="M15 6l-6 6 6 6"/>',
  siguiente: '<path d="M9 6l6 6-6 6"/>',
  menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
  cerrar: '<path d="M6 6l12 12M18 6 6 18"/>',
  // Federación y competición
  licencia: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.3 1.7-2 3-2s2.4.7 3 2M15 10h3M15 14h3"/>',
  inscripcion: '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M9 15l2 2 4-4"/>',
  torneo: '<path d="M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H5v1a3 3 0 0 0 3 3M16 6h3v1a3 3 0 0 1-3 3M12 13v4M8 20h8M10 17h4"/>',
  pala: '<path d="M13.5 3a6.5 6.5 0 0 1 4.6 11.1 6.5 6.5 0 0 1-6.6 1.6L7 20.2a1.4 1.4 0 0 1-2-2l4.5-4.5A6.5 6.5 0 0 1 13.5 3ZM11.5 7.5h0M15.5 7.5h0M13.5 9.5h0M11.5 11.5h0M15.5 11.5h0"/>',
  pelota: '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6c3.5 3.5 3.5 9.3 0 12.8M18.4 5.6c-3.5 3.5-3.5 9.3 0 12.8"/>',
  ranking: '<path d="M3 20h18M5 20v-5h4v5M10 20V8h4v12M15 20v-7h4v7"/>',
  calendario: '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h0M12 14h0M16 14h0M8 17h0M12 17h0"/>',
  galeria: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="15.5" cy="9" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/>',
  pareja: '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5a3 3 0 0 1 0 6M18 14.5c1.8.9 3 2.9 3 5.5"/>',
  usuario: '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>',
  noticia: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
  // Pago
  pago: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
  candado: '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
  ok: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
  aviso: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5h0"/>',
  // Contacto
  ubicacion: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
  correo: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
  telefono: '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
  instagram: '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h0"/>',
  facebook: '<path d="M16 3h-2.5A3.5 3.5 0 0 0 10 6.5V21M7 11h7"/>',
} as const;

export type NombreIcono = keyof typeof ICONOS;

/** SVG completo como texto (para plantillas generadas en el navegador o con set:html). */
export const iconoSvg = (n: NombreIcono, clase = 'ico') =>
  `<svg class="${clase}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${ICONOS[n]}</svg>`;
