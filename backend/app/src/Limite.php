<?php
declare(strict_types=1);

namespace Fpc;

/** Límite de intentos por ventana fija (anti fuerza bruta y anti spam de enlaces). */
final class Limite
{
    public static function comprobar(string $accion, string $sujeto, int $maximo, int $segundos): void
    {
        $clave = hash('sha256', $accion . '|' . strtolower($sujeto));
        $ahora = gmdate('Y-m-d H:i:s');
        $inicio = gmdate('Y-m-d H:i:s', time() - $segundos);
        Db::ejecutar(
            'INSERT INTO limites (clave, ventana, cuenta) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE
               cuenta  = IF(ventana < ?, 1, cuenta + 1),
               ventana = IF(ventana < ?, VALUES(ventana), ventana)',
            [$clave, $ahora, $inicio, $inicio],
        );
        $cuenta = (int) Db::valor('SELECT cuenta FROM limites WHERE clave = ?', [$clave]);
        if ($cuenta > $maximo) {
            throw new ErrorHttp(429, 'Demasiados intentos. Espera unos minutos y vuelve a probar.');
        }
    }
}
