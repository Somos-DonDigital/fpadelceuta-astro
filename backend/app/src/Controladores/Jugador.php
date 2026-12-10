<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Db, ErrorHttp, Formato, Guardia, Peticion, Respuesta, Torneos};

final class Jugador
{
    public static function panel(Peticion $p): never
    {
        $j = Guardia::jugador();
        $yo = (int) $j['id'];
        $ins = Db::todos(Torneos::SQL_INSCRIPCIONES . '
            WHERE (i.jugador1_id = ? OR i.jugador2_id = ?) AND i.estado <> \'cancelada\'
            ORDER BY t.inicio DESC', [$yo, $yo]);
        $pagos = Db::todos("
            SELECT p.pedido, p.importe_cent, p.estado, p.resuelto_en, p.creado_en, t.nombre AS torneo
            FROM pagos p JOIN inscripciones i ON i.id = p.inscripcion_id JOIN torneos t ON t.id = i.torneo_id
            WHERE p.pagador_id = ? AND p.estado <> 'iniciado' ORDER BY p.creado_en DESC LIMIT 50", [$yo]);
        $abiertos = Db::todos("SELECT * FROM torneos WHERE estado = 'abierto' AND cierre_inscripcion > UTC_TIMESTAMP() ORDER BY inicio");

        Respuesta::json([
            'jugador' => [
                'id'        => $yo,
                'nombre'    => $j['nombre'],
                'apellidos' => $j['apellidos'],
                'licencia'  => $j['licencia'],
                'email'     => $j['email'],
                'telefono'  => $j['telefono'],
                'dni'       => Formato::enmascararDni((string) ($j['dni'] ?? '')),
            ],
            'inscripciones' => array_map(static fn($i) => Torneos::inscripcionDe($i, $yo), $ins),
            'pagos'         => array_map(static fn($x) => [
                'pedido' => $x['pedido'], 'torneo' => $x['torneo'], 'importe_cent' => (int) $x['importe_cent'],
                'estado' => $x['estado'], 'fecha' => Formato::fechaIso($x['resuelto_en'] ?? $x['creado_en']),
            ], $pagos),
            'abiertos'      => array_map([Torneos::class, 'publico'], $abiertos),
        ]);
    }

    public static function cancelar(Peticion $p): never
    {
        $j = Guardia::jugador();
        $n = Db::ejecutar(
            "UPDATE inscripciones SET estado = 'cancelada' WHERE id = ? AND estado = 'pendiente' AND (jugador1_id = ? OR jugador2_id = ?)",
            [(int) $p->params['id'], $j['id'], $j['id']],
        );
        if (!$n) {
            throw new ErrorHttp(409, 'Solo se pueden anular solicitudes pendientes de pago.');
        }
        Respuesta::json(['ok' => true]);
    }
}
