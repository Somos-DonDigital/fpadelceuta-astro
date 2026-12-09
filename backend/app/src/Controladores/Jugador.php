<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Correo, Db, ErrorHttp, Formato, Guardia, Limite, Peticion, Respuesta, Torneos};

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

    /** Busca compañero por DNI exacto. Solo devuelve el nombre, nunca sus datos de contacto. */
    public static function buscarCompanero(Peticion $p): never
    {
        $j = Guardia::jugador();
        Limite::comprobar('companero', (string) $j['id'], 30, 3600);
        $dni = Formato::dni($p->texto('dni', 16));
        if (!Formato::dniValido($dni)) {
            throw new ErrorHttp(422, 'Ese DNI/NIE no es válido.');
        }
        $c = Db::uno('SELECT id, nombre, apellidos FROM jugadores WHERE dni = ? AND activo = 1', [$dni]);
        if (!$c) {
            throw new ErrorHttp(404, 'No hay ningún jugador federado con ese DNI. Si es nuevo, que contacte con la federación.');
        }
        if ((int) $c['id'] === (int) $j['id']) {
            throw new ErrorHttp(422, 'Ese DNI es el tuyo. Escribe el de tu compañero o compañera.');
        }
        Respuesta::json(['id' => (int) $c['id'], 'nombre' => Formato::nombreCompleto($c)]);
    }

    /** Alta de la solicitud. No ocupa plaza hasta que se paga. */
    public static function inscribir(Peticion $p): never
    {
        $j = Guardia::jugador();
        $yo = (int) $j['id'];
        $torneoId = $p->entero('torneo_id');
        $companero = $p->entero('companero_id');
        $categoria = $p->texto('categoria', 60);
        $pagaCompanero = (bool) ($p->cuerpo()['paga_companero'] ?? false);

        $id = Db::transaccion(static function () use ($yo, $torneoId, $companero, $categoria, $pagaCompanero) {
            $t = Db::uno('SELECT * FROM torneos WHERE id = ? FOR UPDATE', [$torneoId]);
            if (!$t || !Torneos::admiteInscripciones($t)) {
                throw new ErrorHttp(409, 'Las inscripciones de este torneo no están abiertas.');
            }
            if (!in_array($categoria, json_decode($t['categorias'], true) ?: [], true)) {
                throw new ErrorHttp(422, 'Elige una categoría del torneo.');
            }
            if ($companero === $yo || !Db::valor('SELECT 1 FROM jugadores WHERE id = ? AND activo = 1', [$companero])) {
                throw new ErrorHttp(422, 'Elige un compañero o compañera válido.');
            }
            $ocupado = Db::uno("
                SELECT i.estado, IF(i.jugador1_id IN (?, ?), i.jugador1_id, i.jugador2_id) AS quien
                FROM inscripciones i
                WHERE i.torneo_id = ? AND i.estado <> 'cancelada'
                  AND (i.jugador1_id IN (?, ?) OR i.jugador2_id IN (?, ?)) LIMIT 1",
                [$yo, $companero, $torneoId, $yo, $companero, $yo, $companero]);
            if ($ocupado) {
                $quien = (int) $ocupado['quien'] === $yo ? 'Ya tienes' : 'Tu compañero/a ya tiene';
                throw new ErrorHttp(409, "{$quien} una inscripción ({$ocupado['estado']}) en este torneo.");
            }
            return Db::insertar(
                'INSERT INTO inscripciones (torneo_id, categoria, jugador1_id, jugador2_id, inscrito_por, pagador_previsto) VALUES (?, ?, ?, ?, ?, ?)',
                [$torneoId, $categoria, $yo, $companero, $yo, $pagaCompanero ? $companero : $yo],
            );
        });
        try {
            Correo::inscripcionRecibida((int) $id);
        } catch (\Throwable $e) {
            error_log('[correo] inscripción ' . $id . ': ' . $e->getMessage());
        }
        Respuesta::json(['id' => $id], 201);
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
