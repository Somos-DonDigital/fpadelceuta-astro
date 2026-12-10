# Despliegue · Federación de Pádel de Ceuta

## Estructura en el servidor
```
~/fpc-app/            código PHP (fuera de la web)
  config.php          SOLO en el servidor (copia de config.example.php), permisos 600
  api.php, src/, bin/, sql/
~/public_html/        web estática + api/index.php
```

## Primera instalación
1. MySQL: crear BBDD `USUARIO_fpc` y usuario `USUARIO_fpcapp` con contraseña larga y SOLO
   SELECT, INSERT, UPDATE, DELETE sobre esa BBDD. Importar `fpc-app/sql/esquema.sql` (phpMyAdmin).
2. Crear el buzón `no-responder@fpadelceuta.com` (envía los enlaces de acceso).
3. Copiar `fpc-app/config.example.php` a `fpc-app/config.php`, rellenarlo y `chmod 600`.
4. Subir el contenido de `public_html/` a la raíz web del dominio (o subdominio de pruebas).
5. Importar jugadores desde las inscripciones de WordPress (antes de borrar WordPress):
   `php ~/fpc-app/bin/importar-wordpress.php ~/public_html/fpadelceuta.com/wp-config.php --simular` y después sin `--simular`.
   Solo imprime recuentos; los datos no salen del servidor.
   Alternativa con CSV: `php ~/fpc-app/bin/importar-jugadores.php jugadores.csv [--simular]` y borrar el CSV al terminar.
6. Cron diario: `php ~/fpc-app/bin/mantenimiento.php`.
7. Portal Redsys de pruebas: la URL de notificación se envía en cada pago (`/api/redsys/notificacion`).

## Paso del TPV a real
Cambiar en `config.php` → `redsys.entorno = 'real'` y la clave secreta real. Los pagos de prueba
quedan marcados como «pruebas» y no cuentan en el total ingresado.
