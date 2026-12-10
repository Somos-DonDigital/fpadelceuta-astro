// Convierte todas las imágenes de public/ (webp, png, jpg) a AVIF y actualiza las referencias en src/.
// Se conservan en PNG los favicons (los navegadores no admiten favicons AVIF).
// Uso: node scripts/a_avif.mjs
import sharp from 'sharp';
import { readdir, stat, unlink, readFile, writeFile } from 'node:fs/promises';
import { join, extname } from 'node:path';

sharp.concurrency(1);
const NO_TOCAR = /favicon|icon_federacion|cropped-icon/i;
async function* recorrer(d) {
  for (const e of await readdir(d, { withFileTypes: true })) {
    const p = join(d, e.name);
    if (e.isDirectory()) yield* recorrer(p); else yield p;
  }
}
const pendientes = [];
for await (const p of recorrer('public')) {
  if (/\.(webp|png|jpe?g)$/i.test(p) && !NO_TOCAR.test(p) && !p.includes('/og/')) pendientes.push(p);
}
console.log('A convertir:', pendientes.length);
const convertidos = new Set();
// Nombres ya convertidos en una pasada anterior (existe el .avif y no el original).
const yaAvif = new Set();
for await (const p of recorrer('public')) if (p.endsWith('.avif')) yaAvif.add(p.split('/').pop().slice(0, -5));
let hechos = 0, antes = 0, despues = 0;
async function una(p) {
  const destino = p.slice(0, -extname(p).length) + '.avif';
  const png = /\.png$/i.test(p);
  const info = await sharp(p).avif({ quality: png ? 70 : 55, effort: 2 }).toFile(destino);
  antes += (await stat(p)).size; despues += info.size;
  await unlink(p);
  convertidos.add(p.split('/').pop());
  if (++hechos % 50 === 0) console.log(hechos, '/', pendientes.length);
}
const cola = [...pendientes];
await Promise.all(Array.from({ length: 4 }, async () => { while (cola.length) { const p = cola.shift(); try { await una(p); } catch (e) { console.log('ERROR', p, e.message); } } }));
console.log(`Hecho: ${hechos}. ${(antes / 1e6).toFixed(1)} MB → ${(despues / 1e6).toFixed(1)} MB`);

// Referencias en el código
let cambios = 0;
for await (const f of recorrer('src')) {
  if (!/\.(astro|ts|mjs|json|css|md)$/.test(f)) continue;
  const t = await readFile(f, 'utf8');
  const n = t.replace(/([A-Za-z0-9_\-.%()]+)\.(webp|png|jpe?g)\b/g, (m, base, ext) => (convertidos.has(`${base}.${ext}`) || (yaAvif.has(base) && !NO_TOCAR.test(base))) ? (cambios++, `${base}.avif`) : m);
  if (n !== t) await writeFile(f, n);
}
console.log('Referencias cambiadas:', cambios);
