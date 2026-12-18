<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Correo, Db, ErrorHttp, Formato, Limite, Peticion, Redsys, Respuesta, Sesion, Torneos};

/**
 * Inscripción PÚBLICA a un torneo, sin iniciar sesión.
 *
 * Privacidad: quien rellena el formulario escribe a mano los datos de los dos jugadores.
 * El emparejamiento con fichas existentes (por DNI) se hace solo aquí, en el servidor,
 * y NUNCA se devuelve al navegador nada de la base de datos (ni nombres, ni si un DNI existe).
 * Si el DNI ya tiene ficha, no se modifica: los avisos van al correo de esa ficha, así su
 * titular se entera de cualquier inscripción hecha a su nombre.
 */
final class Inscripcion
{
    private const ERROR_GENERICO = 'No hemos podido completar la inscripción con esos datos. Si crees que es un error, escríbenos desde la página de contacto.';

    public static function crear(Peticion $p): never
    {
        // Campo trampa para robots.
        if ($p->texto('web', 200) !== '') {
            throw new ErrorHttp(422, self::ERROR_GENERICO);
        }
        Limite::comprobar('inscripcion-ip', Peticion::ip(), 12, 3600);

        $torneoId = $p->entero('torneo_id');
        $categoria = $p->texto('categoria', 60);
        $cuerpo = $p->cuerpo();
        if (empty($cuerpo['acepto'])) {
            throw new ErrorHttp(422, 'Tienes que aceptar la política de privacidad y confirmar que tu pareja está de acuerdo.');
        }

        // Si hay sesión de jugador, el jugador 1 es él (no hace falta que escriba sus datos).
        $sesion = Sesion::actual();
        $yo = null;
        if ($sesion && $sesion->jugadorId !== null) {
            $yo = Db::uno('SELECT * FROM jugadores WHERE id = ? AND activo = 1 AND email = ?', [$sesion->jugadorId, $sesion->email]);
        }
        $d1 = $yo ? null : self::datos($cuerpo['jugador1'] ?? null, 'tus datos');
        $d2 = self::datos($cuerpo['jugador2'] ?? null, 'los datos de tu pareja');
        if ($d1 && $d1['dni'] === $d2['dni']) {
            throw new ErrorHttp(422, 'Los dos jugadores no pueden tener el mismo DNI.');
        }
        if ($yo && $yo['dni'] !== null && $yo['dni'] === $d2['dni']) {
            throw new ErrorHttp(422, 'Escribe el DNI de tu pareja, no el tuyo.');
        }

        [$insId, $pedido, $importe, $desc, $titular] = Db::transaccion(static function () use ($torneoId, $categoria, $yo, $d1, $d2) {
            $t = Db::uno('SELECT * FROM torneos WHERE id = ? FOR UPDATE', [$torneoId]);
            if (!$t || !Torneos::admiteInscripciones($t)) {
                throw new ErrorHttp(409, 'Las inscripciones de este torneo no están abiertas.');
            }
            if (!in_array($categoria, json_decode($t['categorias'], true) ?: [], true)) {
                throw new ErrorHttp(422, 'Elige una categoría del torneo.');
            }
            $j1 = $yo ? (int) $yo['id'] : self::fichaPara($d1);
            $j2 = self::fichaPara($d2);
            if ($j1 === $j2) {
                throw new ErrorHttp(422, self::ERROR_GENERICO);
            }
            // Solo bloquea una inscripción ya pagada. Las pendientes no ocupan plaza (y así nadie
            // puede bloquear a otro jugador dejando solicitudes sin pagar).
            $confirmada = Db::valor("
                SELECT 1 FROM inscripciones WHERE torneo_id = ? AND estado = 'confirmada'
                  AND (jugador1_id IN (?, ?) OR jugador2_id IN (?, ?)) LIMIT 1",
                [$torneoId, $j1, $j2, $j1, $j2]);
            if ($confirmada) {
                throw new ErrorHttp(409, 'Uno de los dos jugadores ya tiene una inscripción confirmada en este torneo. Si crees que es un error, escríbenos desde la página de contacto.');
            }
            // Una solicitud anterior sin pagar de la misma pareja se sustituye por esta.
            Db::ejecutar("
                UPDATE inscripciones SET estado = 'cancelada' WHERE torneo_id = ? AND estado = 'pendiente'
                  AND ((jugador1_id = ? AND jugador2_id = ?) OR (jugador1_id = ? AND jugador2_id = ?))",
                [$torneoId, $j1, $j2, $j2, $j1]);

            $nombres = json_encode([
                '1' => $yo ? Formato::nombreCompleto($yo) : $d1['nombre'] . ' ' . $d1['apellidos'],
                '2' => $d2['nombre'] . ' ' . $d2['apellidos'],
            ], JSON_UNESCAPED_UNICODE);
            $insId = Db::insertar(
                'INSERT INTO inscripciones (torneo_id, categoria, jugador1_id, jugador2_id, inscrito_por, pagador_previsto, nombres_escritos) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$torneoId, $categoria, $j1, $j2, $j1, $j1, $nombres],
            );
            $pagoId = Db::insertar(
                'INSERT INTO pagos (inscripcion_id, pagador_id, importe_cent, entorno) VALUES (?, ?, ?, ?)',
                [$insId, $j1, (int) $t['precio_cent'], Redsys::entorno()],
            );
            $pedido = gmdate('ym') . str_pad((string) $pagoId, 8, '0', STR_PAD_LEFT);
            Db::ejecutar('UPDATE pagos SET pedido = ? WHERE id = ?', [$pedido, $pagoId]);
            $titular = $yo ? Formato::nombreCompleto($yo) : $d1['nombre'] . ' ' . $d1['apellidos'];
            return [$insId, $pedido, (int) $t['precio_cent'], "Inscripción {$t['nombre']} · {$categoria}", $titular];
        });

        try {
            Correo::inscripcionRecibida((int) $insId);
        } catch (\Throwable $e) {
            error_log('[correo] inscripción ' . $insId . ': ' . $e->getMessage());
        }
        // Solo vuelve lo necesario para ir al TPV: ningún dato de la base de datos.
        Respuesta::json(['pedido' => $pedido, 'justificante' => \Fpc\Justificante::ruta($pedido), 'pago' => Redsys::formulario($pedido, $importe, $desc, $titular)], 201);
    }

    /** Estado de un pago para la página de vuelta del TPV. Sin datos personales. */
    public static function estadoPago(Peticion $p): never
    {
        Limite::comprobar('estado-pago-ip', Peticion::ip(), 120, 3600);
        $x = Db::uno("
            SELECT p.pedido, p.estado, p.importe_cent, p.autorizacion, p.resuelto_en, i.estado AS inscripcion, t.nombre AS torneo, i.categoria
            FROM pagos p JOIN inscripciones i ON i.id = p.inscripcion_id JOIN torneos t ON t.id = i.torneo_id
            WHERE p.pedido = ?", [(string) $p->params['pedido']]);
        if (!$x) {
            throw new ErrorHttp(404, 'Pago no encontrado.');
        }
        $x['importe_cent'] = (int) $x['importe_cent'];
        $x['resuelto_en'] = Formato::fechaIso($x['resuelto_en']);
        Respuesta::json($x);
    }

    /** Datos escritos a mano de un jugador, validados. */
    private static function datos(mixed $j, string $quien): array
    {
        if (!is_array($j)) {
            throw new ErrorHttp(422, "Rellena {$quien}.");
        }
        $t = static fn(string $c, int $max) => is_scalar($j[$c] ?? null) ? mb_substr(trim((string) $j[$c]), 0, $max) : '';
        $d = [
            'nombre' => $t('nombre', 80),
            'apellidos' => $t('apellidos', 120),
            'dni' => Formato::dni($t('dni', 16)),
            'email' => Formato::email($t('email', 190)),
            'telefono' => Formato::telefono($t('telefono', 25)),
        ];
        if ($d['nombre'] === '' || $d['apellidos'] === '') {
            throw new ErrorHttp(422, "Escribe nombre y apellidos en {$quien}.");
        }
        if (!Formato::dniValido($d['dni'])) {
            throw new ErrorHttp(422, "El DNI/NIE de {$quien} no es válido.");
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ErrorHttp(422, "El correo de {$quien} no es válido.");
        }
        if (!preg_match('/^\+?\d{9,15}$/', $d['telefono'])) {
            throw new ErrorHttp(422, "El teléfono de {$quien} no es válido.");
        }
        return $d;
    }

    /**
     * Ficha del jugador con ese DNI; si no existe, se crea con los datos escritos.
     * Una ficha existente NO se cambia con lo que se escriba aquí.
     */
    private static function fichaPara(array $d): int
    {
        $id = Db::valor('SELECT id FROM jugadores WHERE dni = ? FOR UPDATE', [$d['dni']]);
        if ($id) {
            return (int) $id;
        }
        return Db::insertar(
            'INSERT INTO jugadores (nombre, apellidos, dni, email, telefono, revisar, nota_revision) VALUES (?, ?, ?, ?, ?, 1, ?)',
            [$d['nombre'], $d['apellidos'], $d['dni'], $d['email'], $d['telefono'], 'Alta desde la inscripción web: comprobar licencia'],
        );
    }
}
