import { api, exigirSesion, h } from './api';
import { url } from '../lib/url';
import type { Yo } from './tipos';

/** Comprueba que hay sesión de administración; si no, manda al acceso. */
export async function exigirAdmin(): Promise<Yo> {
  const yo = await api.get<Yo>('yo').catch((e) => exigirSesion(e, 'admin'));
  if (!yo.admin) { location.replace(url('acceso/?admin')); throw new Error('Sin permiso'); }
  const quien = document.querySelector('#quien');
  if (quien) quien.innerHTML = `Sesión: <strong>${h(yo.email)}</strong>`;
  return yo;
}

export const idDeUrl = () => Number(new URLSearchParams(location.search).get('id') ?? 0) || 0;
