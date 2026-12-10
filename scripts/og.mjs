// Imágenes para compartir en redes (1200×630, JPG): WhatsApp y Facebook no leen AVIF.
// Uso: node scripts/og.mjs hero noticia-directora-tecnica
import sharp from 'sharp';
import { mkdir } from 'node:fs/promises';
await mkdir('public/img/og', { recursive: true });
for (const n of process.argv.slice(2)) {
  await sharp(`public/img/${n}.avif`).resize(1200, 630, { fit: 'cover', position: 'attention' }).jpeg({ quality: 82, mozjpeg: true }).toFile(`public/img/og/${n}.jpg`);
  console.log('ok', n);
}
