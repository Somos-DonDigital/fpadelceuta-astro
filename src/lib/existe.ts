import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

/** true si la imagen ya está descargada en public/img/ (se comprueba al compilar). */
export const existe = (nombre: string) =>
  existsSync(fileURLToPath(new URL(`../../public/img/${nombre}`, import.meta.url))) ||
  existsSync(`${process.cwd()}/public/img/${nombre}`);
