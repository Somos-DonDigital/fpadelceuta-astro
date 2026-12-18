<?php
declare(strict_types=1);

// Cron diario: borra sesiones, enlaces y contadores caducados, y anula solicitudes
// pendientes de torneos ya cerrados. Ejemplo de cron: php ~/fpc-app/bin/mantenimiento.php
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/bootstrap.php';

use Fpc\{Db, Sesion};

Sesion::limpiarCaducadas();
$n = Db::ejecutar("
    UPDATE inscripciones i JOIN torneos t ON t.id = i.torneo_id
    SET i.estado = 'cancelada'
    WHERE i.estado = 'pendiente' AND (t.estado IN ('cerrado','finalizado') OR t.cierre_inscripcion < UTC_TIMESTAMP() - INTERVAL 1 DAY)
      AND NOT EXISTS (SELECT 1 FROM pagos p WHERE p.inscripcion_id = i.id AND p.estado = 'iniciado' AND p.creado_en > UTC_TIMESTAMP() - INTERVAL 1 HOUR)");
echo "Solicitudes caducadas: {$n}\n";
