// Datos FICTICIOS para la demo de inscripciones. Ninguna persona ni pago es real.
export type EstadoTorneo = 'abierto' | 'finalizado';
export interface Torneo {
  id: string;
  nombre: string;
  inicio: string; // AAAA-MM-DD
  fin: string;
  cierre: string; // fin de inscripciones
  sede: string;
  categorias: string[];
  precio: number; // € por pareja (paga un solo jugador)
  estado: EstadoTorneo;
  premios: string;
}
export interface Jugador {
  id: string;
  nombre: string;
  licencia: string;
  email: string;
  genero: 'M' | 'F';
  dni: string;
  nacimiento: string;
  telefono: string;
  ranking: { categoria: string; posicion: number; puntos: number };
}

export const CATEGORIAS = ['1ª Masculina', '2ª Masculina', '3ª Masculina', '1ª Femenina', '2ª Femenina', 'Mixto'];

export const TORNEOS: Torneo[] = [
  { id: 'navidad-2026', nombre: 'Torneo de Navidad F.P.C 2026', inicio: '2026-12-18', fin: '2026-12-21', cierre: '2026-12-15', sede: 'Ceuta (sede de ejemplo)', categorias: CATEGORIAS, precio: 40, estado: 'abierto', premios: 'Campeón 200 € · Finalista 100 € · Consolación: material deportivo' },
  { id: 'open-ceuta-2027', nombre: 'Open Ciudad de Ceuta 2027', inicio: '2027-01-22', fin: '2027-01-25', cierre: '2027-01-18', sede: 'Ceuta (sede de ejemplo)', categorias: CATEGORIAS, precio: 50, estado: 'abierto', premios: 'Campeón 300 € · Finalista 150 € · Consolación: material deportivo' },
  { id: 'menores-2027', nombre: 'Circuito de Menores F.P.C 2027 · Prueba 1', inicio: '2027-02-13', fin: '2027-02-14', cierre: '2027-02-09', sede: 'Ceuta (sede de ejemplo)', categorias: ['Sub-12', 'Sub-14', 'Sub-16', 'Sub-18'], precio: 20, estado: 'abierto', premios: 'Trofeos y material deportivo' },
  { id: 'campeonato-ceuta-2026', nombre: 'Campeonato de Ceuta 2026', inicio: '2026-11-24', fin: '2026-11-28', cierre: '2026-11-20', sede: 'Ceuta', categorias: CATEGORIAS, precio: 40, estado: 'finalizado', premios: 'Campeón 300 € · Finalista 150 € · Consolación: material deportivo' },
  { id: 'iii-torneo-fpc-2026', nombre: 'III Torneo Pádel F.P.C 2026', inicio: '2026-10-21', fin: '2026-10-25', cierre: '2026-10-17', sede: 'Ceuta', categorias: CATEGORIAS, precio: 30, estado: 'finalizado', premios: 'Campeón 160 € · Finalista 80 € · Consolación: material deportivo' },
];

const j = (id: string, nombre: string, genero: 'M' | 'F', categoria: string, posicion: number, puntos: number): Jugador => ({
  id, nombre, genero, licencia: `CE-${id.slice(1).padStart(4, '0')}`,
  // DNI, fecha y teléfono ficticios (rangos de ejemplo, no corresponden a nadie)
  dni: `0000${id.slice(1).padStart(4, '0')}T`,
  nacimiento: `19${80 + ((Number(id.slice(1)) * 7) % 20)}-0${1 + (Number(id.slice(1)) % 9)}-1${Number(id.slice(1)) % 9}`,
  telefono: `+34 600 000 ${id.slice(1).padStart(3, '0')}`,
  email: `${nombre.split(' ')[0].toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '')}.${id}@ejemplo.test`,
  ranking: { categoria, posicion, puntos },
});

export const JUGADORES: Jugador[] = [
  j('j1', 'Carlos Ruiz Medina', 'M', 'Absoluto masculino', 4, 1820),
  j('j2', 'Javier Benítez Sánchez', 'M', 'Absoluto masculino', 5, 1765),
  j('j3', 'Mohamed El Idrissi', 'M', 'Absoluto masculino', 1, 2410),
  j('j4', 'Daniel Ortega Vílchez', 'M', 'Absoluto masculino', 2, 2380),
  j('j5', 'Rubén Castillo Prieto', 'M', 'Absoluto masculino', 9, 1240),
  j('j6', 'Adrián Molina Gil', 'M', 'Absoluto masculino', 10, 1205),
  j('j7', 'Karim Abdelkader Ahmed', 'M', 'Absoluto masculino', 14, 860),
  j('j8', 'Sergio Navarro León', 'M', 'Absoluto masculino', 15, 845),
  j('j9', 'Laura Martín Herrera', 'F', 'Absoluto femenino', 2, 1990),
  j('j10', 'Marta Delgado Ríos', 'F', 'Absoluto femenino', 3, 1910),
  j('j11', 'Nadia Mohamed Hammadi', 'F', 'Absoluto femenino', 1, 2205),
  j('j12', 'Lucía Romero Vega', 'F', 'Absoluto femenino', 4, 1720),
  j('j13', 'Paula Jiménez Cano', 'F', 'Absoluto femenino', 7, 1150),
  j('j14', 'Sara Gómez Lozano', 'F', 'Absoluto femenino', 8, 1105),
];

export const COMERCIO = { nombre: 'FEDERACION DE PADEL DE CEUTA', terminal: '001', fuc: '999008881 (pruebas)' };

export const eur = (n: number) => n.toLocaleString('es-ES', { style: 'currency', currency: 'EUR' });
export const fecha = (iso: string, conHora = false) =>
  new Date(iso.length === 10 ? iso + 'T12:00:00' : iso).toLocaleString('es-ES', conHora
    ? { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Ceuta' }
    : { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Africa/Ceuta' });
export const rangoFechas = (t: Torneo) => `Del ${fecha(t.inicio).replace(/ de \d{4}$/, '')} al ${fecha(t.fin)}`;
