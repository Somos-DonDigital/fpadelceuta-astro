// Descarga las imágenes originales de fpadelceuta.com (WordPress) a public/img/.
// Se ejecuta en GitHub Actions antes de compilar. Las que ya existen se saltan.
// Uso: npm run imagenes
import { mkdir, writeFile, access } from 'node:fs/promises';
import { IMAGENES } from '../src/data/imagenes.mjs';

const WP = 'https://fpadelceuta.com/wp-content/uploads/';
const DEST = new URL('../public/img/', import.meta.url);
await mkdir(DEST, { recursive: true });

let ok = 0, fallos = 0;
for (const [nombre, ruta] of Object.entries(IMAGENES)) {
  const destino = new URL(nombre, DEST);
  try { await access(destino); ok++; continue; } catch {}
  let hecho = false;
  for (const r of [ruta].flat()) {
    try {
      const res = await fetch(WP + r, { headers: { 'User-Agent': 'Mozilla/5.0 (build fpadelceuta-astro)' } });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      await writeFile(destino, Buffer.from(await res.arrayBuffer()));
      hecho = true;
      break;
    } catch {}
  }
  if (hecho) ok++;
  else { fallos++; console.warn(`No se pudo descargar ${[ruta].flat()[0]}`); }
}
console.log(`Imágenes listas: ${ok}, fallidas: ${fallos}`);
