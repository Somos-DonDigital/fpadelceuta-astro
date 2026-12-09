// @ts-check
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';
import tailwindcss from '@tailwindcss/vite';

// En GitHub Pages la web vive en /fpadelceuta-astro/. En producción (hosting propio) se compila sin BASE.
const base = process.env.BASE_PATH || '/';
const site = process.env.SITE_URL || 'https://fpadelceuta.com';

export default defineConfig({
  site,
  base,
  trailingSlash: 'always',
  build: { format: 'directory', inlineStylesheets: 'auto' },
  compressHTML: true,
  prefetch: { prefetchAll: true, defaultStrategy: 'hover' },
  integrations: [sitemap({ filter: (p) => !p.includes('/demo/') })],
  vite: { plugins: [tailwindcss()] },
});
