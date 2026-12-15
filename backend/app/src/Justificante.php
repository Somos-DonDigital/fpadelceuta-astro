<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Justificante de inscripción y pago (solo pagos autorizados).
 * Se abre con un enlace que lleva una clave derivada del pedido (HMAC con un secreto del servidor):
 * el número de pedido es correlativo y no basta para verlo. Solo muestra los nombres tal y como
 * se escribieron en el formulario, nunca DNI, correos ni teléfonos.
 */
final class Justificante
{
    public static function clave(string $pedido): string
    {
        $secreto = (string) Config::get('db.clave') . '|' . (string) Config::get('redsys.comercio');
        return substr(hash_hmac('sha256', 'justificante|' . $pedido, $secreto), 0, 24);
    }

    public static function valida(string $pedido, string $clave): bool
    {
        return $pedido !== '' && $clave !== '' && hash_equals(self::clave($pedido), $clave);
    }

    /** Ruta relativa a la web (sin barra inicial). */
    public static function ruta(string $pedido): string
    {
        return 'justificante/?pedido=' . rawurlencode($pedido) . '&k=' . self::clave($pedido);
    }

    public static function url(string $pedido): string
    {
        return Config::url('web') . '/' . self::ruta($pedido);
    }

    public static function datos(string $pedido): ?array
    {
        $x = Db::uno("
            SELECT p.pedido, p.importe_cent, p.autorizacion, p.entorno, p.resuelto_en, p.pagador_id,
                   i.id AS inscripcion_id, i.categoria, i.jugador1_id, i.jugador2_id, i.nombres_escritos, i.confirmada_en,
                   t.nombre AS torneo, t.inicio, t.fin, t.sede,
                   CONCAT(j1.nombre, ' ', j1.apellidos) AS nombre1, CONCAT(j2.nombre, ' ', j2.apellidos) AS nombre2
            FROM pagos p
            JOIN inscripciones i ON i.id = p.inscripcion_id
            JOIN torneos t ON t.id = i.torneo_id
            JOIN jugadores j1 ON j1.id = i.jugador1_id
            JOIN jugadores j2 ON j2.id = i.jugador2_id
            WHERE p.pedido = ? AND p.estado = 'autorizado'", [$pedido]);
        if (!$x) {
            return null;
        }
        $pagador = (int) $x['pagador_id'] === (int) $x['jugador2_id'] ? '2' : '1';
        return [
            'numero'       => 'FPC-' . $x['pedido'],
            'pedido'       => $x['pedido'],
            'torneo'       => $x['torneo'],
            'inicio'       => $x['inicio'],
            'fin'          => $x['fin'],
            'sede'         => $x['sede'],
            'categoria'    => $x['categoria'],
            'jugador1'     => Torneos::nombreEscrito($x, '1'),
            'jugador2'     => Torneos::nombreEscrito($x, '2'),
            'pagador'      => Torneos::nombreEscrito($x, $pagador),
            'importe_cent' => (int) $x['importe_cent'],
            'autorizacion' => $x['autorizacion'],
            'pagado_en'    => Formato::fechaIso($x['resuelto_en']),
            'pruebas'      => $x['entorno'] === 'pruebas',
        ];
    }
}
