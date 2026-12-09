# Federación de Pádel de Ceuta · Astro + Tailwind

Réplica de [fpadelceuta.com](https://fpadelceuta.com) en Astro 7 + Tailwind 4, con una **demo de inscripciones a torneos por parejas con pago** (TPV CaixaBank simulado).

- Vista previa: https://somos-dondigital.github.io/fpadelceuta-astro/
- Demo: https://somos-dondigital.github.io/fpadelceuta-astro/demo/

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
- `src/pages/demo/` · demo: formulario, pasarela simulada, panel de jugador y panel de federación.
- `src/scripts/demo-store.ts` · "backend" simulado en `localStorage` (datos ficticios).

## Reglas de la demo

1. Las inscripciones son por parejas. El formulario crea una **solicitud pendiente de pago**, que no ocupa plaza.
2. Paga **uno solo** de los dos el importe de la pareja (el que la crea o su pareja desde su panel).
3. Solo un pago **autorizado** confirma la inscripción. Denegados y cancelados quedan registrados para la federación.

En producción: TPV Virtual CaixaBank (Redsys) por redirección con firma HMAC-SHA256 en servidor, y confirmación por la notificación online servidor a servidor.
