<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Fpc\{ErrorHttp, Guardia, Peticion, Respuesta};

$peticion = Peticion::actual();
try {
    // La notificación del TPV llega de Redsys, no de nuestra web: se valida por firma.
    if ($peticion->ruta !== '/redsys/notificacion') {
        Guardia::origenPropio($peticion);
    }
    (require __DIR__ . '/rutas.php')->despachar($peticion);
} catch (ErrorHttp $e) {
    Respuesta::json(['error' => $e->getMessage()], $e->estado);
} catch (\Throwable $e) {
    error_log('[api] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Respuesta::json(['error' => 'Ha habido un error. Inténtalo de nuevo en unos minutos.'], 500);
}
