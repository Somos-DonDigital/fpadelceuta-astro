import albumes from '../data/albumes.json';
import { url } from './url';

export interface Foto { local: string; alt: string; ancho: number | null; alto: number | null }
export interface Album { titulo: string; origen: string; fotos: Foto[] }
export const ALBUMES = albumes as Record<string, Album>;
export const slugDe = (href: string) => new URL(href).pathname.replace(/\//g, '');
/** Enlace al álbum: página propia si ya se importó, si no la de la web actual. */
export const enlaceAlbum = (href: string) => (ALBUMES[slugDe(href)] ? url(`galeria-fotografica/${slugDe(href)}/`) : href);
