// Importa de fpadelceuta.com (WordPress) toda la biblioteca de medios y las fotos de cada álbum.
// - src/data/wp-media.json : catálogo de la biblioteca (título, alt, fecha, tamaños)
// - src/data/albumes.json   : fotos de cada álbum de la galería
// - public/media/           : las imágenes (tamaño "large" o el original si no hay)
// Se ejecuta en GitHub Actions (workflow "Importar WordPress"). Las ya descargadas se saltan.
import { mkdir, writeFile, access, readFile } from 'node:fs/promises';

const WP = 'https://fpadelceuta.com';
const UA = { 'User-Agent': 'Mozilla/5.0 (importador fpadelceuta-astro)' };
const MEDIA = new URL('../public/media/', import.meta.url);
const DATA = new URL('../src/data/', import.meta.url);
await mkdir(MEDIA, { recursive: true });

const json = async (u) => { const r = await fetch(u, { headers: UA }); if (!r.ok) throw new Error(`${r.status} ${u}`); return [await r.json(), r]; };
const existe = async (u) => { try { await access(u); return true; } catch { return false; } };
const base = (u) => decodeURIComponent(u.split('/').pop().split('?')[0]);
const sinTamano = (n) => n.replace(/-\d+x\d+(?=\.\w+$)/, '').replace(/-scaled(?=\.\w+$)/, '');

async function descargar(url, nombre) {
  const destino = new URL(nombre, MEDIA);
  if (await existe(destino)) return true;
  try {
    const r = await fetch(url, { headers: UA });
    if (!r.ok) throw new Error(String(r.status));
    await writeFile(destino, Buffer.from(await r.arrayBuffer()));
    return true;
  } catch (e) { console.warn('Fallo', url, e.message); return false; }
}
async function enLotes(items, n, fn) { for (let i = 0; i < items.length; i += n) await Promise.all(items.slice(i, i + n).map(fn)); }

// 1. Biblioteca de medios
const media = [];
for (let p = 1; ; p++) {
  const [lote, r] = await json(`${WP}/wp-json/wp/v2/media?per_page=100&page=${p}&_fields=id,date,slug,title,alt_text,media_type,mime_type,source_url,media_details,post`);
  media.push(...lote);
  if (p >= Number(r.headers.get('X-WP-TotalPages') || 1)) break;
}
const imagenes = media.filter((m) => m.media_type === 'image');
const catalogo = imagenes.map((m) => {
  const s = m.media_details?.sizes ?? {};
  const elegido = s.large?.source_url ?? s['1536x1536']?.source_url ?? m.source_url;
  return {
    id: m.id, fecha: m.date, titulo: m.title?.rendered ?? '', alt: m.alt_text ?? '', post: m.post ?? null,
    original: m.source_url, ancho: m.media_details?.width ?? null, alto: m.media_details?.height ?? null,
    local: base(elegido), remoto: elegido,
  };
});
console.log(`Biblioteca: ${media.length} elementos, ${catalogo.length} imágenes`);
let ok = 0;
await enLotes(catalogo, 8, async (c) => { if (await descargar(c.remoto, c.local)) ok++; });
console.log(`Descargadas/presentes: ${ok}/${catalogo.length}`);
await writeFile(new URL('wp-media.json', DATA), JSON.stringify(catalogo, null, 1));

// 2. Álbumes de la galería
const porNombre = new Map(catalogo.map((c) => [sinTamano(base(c.original)), c]));
const sitio = await readFile(new URL('sitio.ts', DATA), 'utf8');
const urls = [...new Set([...sitio.matchAll(/https:\/\/fpadelceuta\.com\/[a-z0-9_-]+\//gi)].map((m) => m[0]))];
const albumes = {};
for (const u of urls) {
  try {
    const html = await (await fetch(u, { headers: UA })).text();
    const titulo = (html.match(/<title>([^<]+)/)?.[1] ?? '').replace(/ - Federaci[^<]*$/, '').trim();
    const srcs = [...html.matchAll(/(?:src|data-src|href)=["'](https:\/\/fpadelceuta\.com\/wp-content\/uploads\/[^"']+\.(?:jpe?g|png|webp|avif))["']/gi)].map((m) => m[1]);
    const vistos = new Set();
    const fotos = [];
    for (const s of srcs) {
      const clave = sinTamano(base(s));
      if (vistos.has(clave) || /logo|favicon|FundedbytheEU|PRTR|placeholder|Patrocinador/i.test(clave)) continue;
      vistos.add(clave);
      const c = porNombre.get(clave);
      if (c) fotos.push({ local: c.local, alt: c.alt || c.titulo, ancho: c.ancho, alto: c.alto });
      else if (await descargar(s, base(s))) fotos.push({ local: base(s), alt: '', ancho: null, alto: null });
    }
    const slug = new URL(u).pathname.replace(/\//g, '');
    if (fotos.length >= 3) albumes[slug] = { titulo, origen: u, fotos };
    console.log(`Álbum ${slug}: ${fotos.length} fotos`);
  } catch (e) { console.warn('Álbum', u, e.message); }
}
await writeFile(new URL('albumes.json', DATA), JSON.stringify(albumes, null, 1));
