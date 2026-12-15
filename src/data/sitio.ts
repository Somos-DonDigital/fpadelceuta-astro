export const SITIO = {
  nombre: 'Federación de Pádel de Ceuta',
  corto: 'F.P.C',
  descripcion:
    'Descubre la web oficial de la Federación de Pádel de Ceuta: noticias, competiciones, rankings, licencias y toda la actualidad del pádel ceutí.',
  direccion: 'C/ Pepe Remigio, 1 (Edificio Florencia), Ceuta',
  facebook: 'https://www.facebook.com/fpadelceuta/',
  instagram: 'https://www.instagram.com/fed.padel.ceuta/',
  licenciaFEP: 'https://padelfederacion.es/Paginas/Ceuta/Solicitudlicencia.asp',
  rankingAbsoluto: 'https://padelfederacion.es/Paginas/Ceuta/Rnk_Abs_RF.asp',
  torneosFEP: 'https://padelfederacion.es/Paginas/Ceuta/Pruebas.asp',
  inscripcionesFEP: 'https://padelfederacion.es/Paginas/Ceuta/Pruebasabiertas.asp',
  rankingVeteranos: 'https://padelfederacion.es/Paginas/Ceuta/Rnk_Veteranos_RF.asp',
};

export const MENU = [
  { texto: 'Inicio', href: '' },
  { texto: 'Torneos', href: 'campeonatos-torneos-padel-ceuta/' },
  { texto: 'Rankings', href: 'rankings/' },
  { texto: 'Galería', href: 'galeria-fotografica/' },
  { texto: 'Contacto', href: 'contacto/' },
  { texto: 'Mi área', href: 'jugador/', destacado: true },
];

// Logos en blanco, recortados a su contenido. `prop` = ancho/alto, para igualar su peso visual.
export const PATROCINADORES = [
  { nombre: 'Baleària', img: 'patro-balearia.avif', prop: 5.99, url: 'https://www.balearia.com/' },
  { nombre: 'Instituto Ceutí de Deportes', img: 'patro-icd.avif', prop: 2.6 },
  { nombre: 'Kareena Electronics', img: 'patro-kareena.avif', prop: 2.97 },
  { nombre: 'Don Digital', img: 'patro-dondigital.avif', prop: 6.47, url: 'https://dondigital.es/' },
  { nombre: 'HEAD, pelota oficial de la Federación de Pádel de Ceuta', img: 'patro-head.avif', prop: 3.16, url: 'https://www.head.com/' },
] as { nombre: string; img: string; prop: number; url?: string; nota?: string }[];

/** Alto (px) de cada logo para que todos pesen lo mismo a la vista: misma superficie aproximada. */
export const altoLogo = (prop: number, base = 60) => Math.round(base / Math.sqrt(prop / 3));

// Mismo orden que el carrusel de la portada actual
export const GALERIA = [
  { titulo: 'Fotos Campeonato de Ceuta 2026', fecha: 'Del 24 al 28 de noviembre', nota: '(Partidos)', img: 'hero.avif', href: 'https://fpadelceuta.com/fotos-campeonato-de-ceuta-2026/' },
  { titulo: 'Fotos III Torneo Pádel F.P.C 2026', fecha: 'Del 21 al 25 de octubre', nota: '(Premios y partidos)', img: 'iii-torneo-2026-premios.avif', href: 'https://fpadelceuta.com/fotos-iii-torneo-padel-fpc-2026/' },
  { titulo: 'Fotos Final Torneo FIP Silver 2025', fecha: '', nota: '', img: 'fip-final-domingo.avif', href: 'https://fpadelceuta.com/fotos-final-torneo-fip-silver-2025-domingo-14-09/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Sábado 13-09', nota: '(Por la tarde)', img: 'fip-sabado-tarde.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-padel-ceuta-2025-sabado-13-09-por-la-tarde/' },
  { titulo: 'Torneo Benéfico Pepemix 2025', fecha: 'José Rodríguez', nota: '', img: 'galeria-pepemix.avif', href: 'https://fpadelceuta.com/torneo-pepe-rodriguez-pepemix-2025/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Viernes 12-09', nota: '(Por la tarde)', img: 'fip-viernes-tarde.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-padel-ceuta-2025-viernes-12-09-por-la-tarde/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Sábado 13-09', nota: '(Por la mañana)', img: 'fip-sabado-manana.avif', href: 'https://fpadelceuta.com/fotos_torneo_fip_silver_ceuta_2025_sabado_13-09_por_la_manana/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Miércoles 10-09', nota: '', img: 'fip-miercoles.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-2025-miercoles-10-09/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Jueves 11-09', nota: '(Por la mañana)', img: 'fip-jueves-manana.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-2025-jueves-11-09-por-la-manana/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Jueves 11-09', nota: '(Por la tarde)', img: 'fip-jueves-tarde.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-padel-ceuta-2025-jueves-11-09-por-la-tarde/' },
  { titulo: 'Fotos Torneo FIP Silver 2025', fecha: 'Viernes 12-09', nota: '(Por la mañana)', img: 'fip-viernes-manana.avif', href: 'https://fpadelceuta.com/fotos-torneo-fip-silver-padel-ceuta-2025-viernes-12-09-por-la-manana/' },
];

// Torneos de la portada (mismo contenido que el carrusel «Anuncio de torneos» de la web original)
export const TORNEOS_PASADOS = [
  {
    titulo: 'Campeonato de Ceuta 2026',
    destacado: 'Torneo finalizado · Del 24 al 28 de noviembre',
    texto: 'Enhorabuena a todas las parejas participantes y gracias por el nivel y la deportividad de estos días. Ya puedes ver las fotos de la entrega de trofeos y de los partidos.',
    img: 'campeonato-2026-premios.avif',
    foto: 'torneo-campeonato-2026.avif',
    fotoAlt: 'Parejas finalistas del Campeonato de Ceuta 2026 en la pista',
    ancho: 1200,
    alto: 1600,
    alt: 'Entrega de trofeos del Campeonato de Ceuta de Pádel 2026',
    premios: [
      ['Campeón', '300 €'],
      ['Finalista', '150 €'],
      ['Consolación', 'Material deportivo'],
    ],
    nota: 'Mínimo 8 parejas por cuadro',
    boton: { texto: 'Ver fotos del campeonato', href: 'https://fpadelceuta.com/fotos-campeonato-de-ceuta-2026/' },
  },
  {
    titulo: 'III Torneo Pádel F.P.C 2026',
    destacado: 'Torneo finalizado · Del 21 al 25 de octubre',
    texto: 'Enhorabuena a todas las parejas participantes y gracias por el nivel y la deportividad de estos días. Ya puedes ver las fotos de la entrega de premios y de los partidos.',
    img: 'cartel-iii-torneo-2026.avif',
    foto: 'torneo-iii-2026.avif',
    fotoAlt: 'Entrega de premios del III Torneo Pádel F.P.C 2026',
    ancho: 1024,
    alto: 1280,
    alt: 'Cartel del III Torneo Pádel F.P.C 2026, del 21 al 25 de octubre en Ceuta',
    premios: [
      ['Campeón', '160 €'],
      ['Finalista', '80 €'],
      ['Consolación', 'Material deportivo'],
    ],
    nota: 'Mínimo 8 parejas por cuadro',
    boton: { texto: 'Ver fotos del torneo', href: 'https://fpadelceuta.com/fotos-iii-torneo-padel-fpc-2026/' },
  },
];
