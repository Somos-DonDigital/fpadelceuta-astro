# Federación de Pádel de Ceuta · Astro + Tailwind

Web de la Federación de Pádel de Ceuta: Astro 7 + Tailwind 4 (estática) y una API en PHP 8 + MySQL para el área de jugador, la administración y el pago de inscripciones con el TPV Virtual Cyberpac (Redsys).

- Vista previa: https://somos-dondigital.github.io/fpadelceuta-astro/

## Comandos

```sh
npm install
npm run imagenes   # descarga las fotos de la web actual a public/img/
npm run dev
npm run build      # producción (sin base); en Pages se compila con BASE_PATH=/fpadelceuta-astro/
```

## Estructura

- `src/data/sitio.ts` · menú, galería, torneos pasados, patrocinadores.
- `src/data/imagenes.mjs` · qué imágenes de WordPress se descargan y con qué nombre.
- `src/styles/global.css` · tokens de marca (Inter Tight, azul #165599, fondo #EFF5FC, lima #DAF65D).
- `src/pages/acceso/` · acceso con enlace mágico (sin contraseñas).
- `src/pages/jugador/` · área de jugador: inscripciones por parejas, pagos y resultado del TPV.
- `src/pages/admin/` · panel de la federación: total i## Seguridad

- Acceso por enlace mágico de un solo uso (15 min). En BBDD solo se guardan hashes de enlaces y sesiones.
- Administradores fijos en `backend/app/src/Config.php` (`ADMINS`), comprobados en cada petición.
- Cookie `__Host-` HttpOnly, Secure y SameSite=Strict; las peticiones que cambian datos exigen `Origin` propio y JSON.
- Consultas siempre preparadas (PDO sin emulación). Usuario MySQL con permisos mínimos.
- Límite de intentos en enlaces, búsqueda de compañero y pagos.
- El pago solo se confirma con la notificación firmada de Redsys (HMAC-SHA256) y por el importe exacto.
- Nunca se suben datos de jugadores ni claves al repositorio.

## Reglas de inscripción

1. Las inscripciones son por parejas. El formulario crea una **solicitud pendiente de pago**, que no ocupa plaza.
2. Paga **uno solo** de los dos el importe de la pareja.
3. Solo un pago **autorizado** confirma la inscripción. Denegados y cancelados quedan registrados para la federación.
