<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Db, ErrorHttp, Formato, Guardia, Limite, Peticion, Redsys, Respuesta, Torneos};

final class Pagos
{
    /** Prepara el pago de una inscripción y devuelve el formulario firmado para Redsys. */
    public static function iniciar(Peticion $p): never
    {
        $j = Guardia::jugador();
        $yo = (int) $j['id'];
        Limite::comprobar('pago', (string) $yo, 20, 3600);
        $insId = $p->entero('inscripcion_id');

        [$pedido, $importe, $desc] = Db::transaccion(static function () use ($insId, $yo) {
            $i = Db::uno(Torneos::SQL_INSCRIPCIONES . ' WHERE i.id = ? FOR UPDATE', [$insId]);
            if (!$i || ((int) $i['jugador1_id'] !== $yo && (int) $i['jugador2_id'] !== $yo)) {
                throw new ErrorHttp(404, 'Inscripción no encontrada.');
            }
            if ($i['estado'] === 'confirmada') {
                throw new ErrorHttp(409, 'Esta inscripción ya está pagada.');
            }
            if ($i['estado'] !== 'pendiente' || !Torneos::admiteInscripciones([
                'estado' => $i['torneo_estado'], 'cierre_inscripcion' => $i['cierre_inscripcion'],
            ])) {
                throw new ErrorHttp(409, 'Esta inscripción ya no se puede pagar.');
            }
            $id = Db::insertar(
                'INSERT INTO pagos (inscripcion_id, pagador_id, importe_cent, entorno) VALUES (?, ?, ?, ?)',
                [$insId, $yo, (int) $i['precio_cent'], Redsys::entorno()],
            );
            // 12 dígitos: AAMM + id con ceros. Único y con los 4 primeros numéricos, como pide Redsys.
            $pedido = gmdate('ym') . str_pad((string) $id, 8, '0', STR_PAD_LEFT);
            Db::ejecutar('UPDATE pagos SET pedido = ? WHERE id = ?', [$pedido, $id]);
            return [$pedido, (int) $i['precio_cent'], "Inscripción {$i['torneo_nombre']} · {$i['categoria']}"];
        });

        Respuesta::json(Redsys::formulario($pedido, $importe, $desc, Formato::nombreCompleto($j)));
    }

    /** Estado de un pago propio (la página de vuelta del TPV lo consulta). */
    public static function estado(Peticion $p): never
    {
        $j = Guardia::jugador();
        $x = Db::uno("
            SELECT p.pedido, p.estado, p.importe_cent, p.autorizacion, p.resuelto_en, i.estado AS inscripcion, t.nombre AS torneo, i.categoria
            FROM pagos p JOIN inscripciones i ON i.id = p.inscripcion_id JOIN torneos t ON t.id = i.torneo_id
            WHERE p.pedido = ? AND (i.jugador1_id = ? OR i.jugador2_id = ?)",
            [$p->params['pedido'], $j['id'], $j['id']]);
        if (!$x) {
            throw new ErrorHttp(404, 'Pago no encontrado.');
        }
        $x['importe_cent'] = (int) $x['importe_cent'];
        $x['resuelto_en'] = Formato::fechaIso($x['resuelto_en']);
        Respuesta::json($x);
    }

    /** Notificación online de Redsys (servidor a servidor). Es la que confirma el pago. */
    public static function notificacion(Peticion $p): never
    {
        $datos = Redsys::validarRespuesta(
            (string) ($_POST['Ds_SignatureVersion'] ?? ''),
            (string) ($_POST['Ds_MerchantParameters'] ?? ''),
            (string) ($_POST['Ds_Signature'] ?? ''),
        );
        if ($datos === null) {
            error_log('[redsys] Notificación con firma no válida desde ' . Peticion::ip());
            Respuesta::texto('firma', 400);
        }
        self::aplicarResultado($datos);
        Respuesta::texto('OK');
    }

    /**
     * Vuelta del navegador desde el TPV con los parámetros firmados. Es un respaldo por si
     * la notificación tarda: con firma válida se aplica igual (es idempotente).
     */
    public static function retorno(Peticion $p): never
    {
        // Sin sesión: también vuelve aquí quien se inscribe sin cuenta. La firma de Redsys es la garantía.
        Limite::comprobar('retorno-ip', Peticion::ip(), 60, 3600);
        $datos = Redsys::validarRespuesta(
            $p->texto('Ds_SignatureVersion', 20),
            $p->texto('Ds_MerchantParameters', 4000),
            $p->texto('Ds_Signature', 100),
        );
        if ($datos !== null) {
            self::aplicarResultado($datos);
        }
        Respuesta::json(['ok' => $datos !== null]);
    }

    /**
     * Aplica el resultado del TPV de forma idempotente: un pago ya resuelto no cambia,
     * y solo un pago autorizado por el importe exacto confirma la inscripción.
     */
    public static function aplicarResultado(array $d): void
    {
        $pedido = (string) ($d['Ds_Order'] ?? '');
        $resp = (string) ($d['Ds_Response'] ?? '');
        $confirmada = Db::transaccion(static function () use ($pedido, $resp, $d): ?int {
            $pago = Db::uno('SELECT * FROM pagos WHERE pedido = ? FOR UPDATE', [$pedido]);
            if (!$pago || $pago['estado'] !== 'iniciado') {
                return null;
            }
            $ok = Redsys::autorizada($resp)
                && (int) ($d['Ds_Amount'] ?? -1) === (int) $pago['importe_cent']
                && (string) ($d['Ds_MerchantCode'] ?? '') === (string) \Fpc\Config::get('redsys.comercio');
            $estado = $ok ? 'autorizado' : ($resp === '9915' ? 'cancelado' : 'denegado');
            Db::ejecutar(
                'UPDATE pagos SET estado = ?, ds_response = ?, autorizacion = ?, resuelto_en = UTC_TIMESTAMP() WHERE id = ?',
                [$estado, substr($resp, 0, 8), $ok ? substr((string) ($d['Ds_AuthorisationCode'] ?? ''), 0, 12) : null, $pago['id']],
            );
            if ($ok) {
                $i = Db::uno('SELECT * FROM inscripciones WHERE id = ? FOR UPDATE', [$pago['inscripcion_id']]);
                if ($i && $i['estado'] !== 'confirmada') {
                    // Aunque se hubiera anulado mientras pagaba, si hay cobro la inscripción queda confirmada.
                    Db::ejecutar(
                        "UPDATE inscripciones SET estado = 'confirmada', pago_id = ?, confirmada_en = UTC_TIMESTAMP() WHERE id = ?",
                        [$pago['id'], $i['id']],
                    );
                    return (int) $i['id'];
                } elseif ($i) {
                    error_log("[redsys] Pago duplicado {$pedido} sobre inscripción ya confirmada {$i['id']}: revisar devolución");
                }
            }
            return null;
        });
        if ($confirmada !== null) {
            try {
                \Fpc\Correo::inscripcionConfirmada($confirmada);
            } catch (\Throwable $e) {
                error_log('[correo] confirmación ' . $confirmada . ': ' . $e->getMessage());
            }
        }
    }
}
