/** Prefija una ruta interna con la base del sitio (en GitHub Pages: /fpadelceuta-astro/). */
export const url = (ruta = '') => {
  const base = import.meta.env.BASE_URL.replace(/\/?$/, '/');
  return base + ruta.replace(/^\//, '');
};
export const img = (nombre: string) => url(`img/${nombre}`);
