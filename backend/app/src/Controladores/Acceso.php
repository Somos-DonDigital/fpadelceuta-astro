<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Auditoria, Config, Correo, Db, ErrorHttp, Formato, Guardia, Limite, Peticion, Respuesta, Sesion};

/** Acceso sin contraseña: enlace mágico de un solo uso enviado al correo de la ficha. */
final class Acceso
{
    private const MENSAJE = 'Si ese correo está registrado, te hemos enviado un enlace para entrar. Revisa también la carpeta de spam.';

    public static function solicitar(Peticion $p): never
    {
        $email = Formato::email($p->texto('email', 190));
        $destino = $p->texto('destino', 10) === 'admin' ? 'admin' : 'jugador';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ErrorHttp(422, 'Escribe un correo válido.');
        }
        Limite::comprobar('enlace-ip', Peticion::ip(), 10, 900);
        Limite::comprobar('enlace-email', $email, 3, 900);

        $valido = $destino === 'admin'
            ? Config::esAdmin($email)
            : (bool) Db::valor('SELECT 1 FROM jugadores WHERE email = ? AND activo = 1 LIMIT 1', [$email]);

        // Misma respuesta exista o no, para no revelar quién está registrado.
        if ($valido) {
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            Db::ejecutar(
                'INSERT INTO accesos_enlace (email, token_hash, destino, expira_en, ip) VALUES (?, ?, ?, ?, ?)',
                [$email, hash('sha256', $token), $destino, gmdate('Y-m-d H:i:s', time() + Config::ENLACE_MINUTOS * 60), Peticion::ip()],
            );
            $enlace = rtrim((string) Config::get('url_sitio'), '/') . '/acceso/verificar/#t=' . $token;
            if (!Correo::enlaceAcceso($email, $enlace, $destino === 'admin')) {
                error_log("[acceso] No se pudo enviar el enlace a {$email}");
            }
        }
        Respuesta::json(['mensaje' => self::MENSAJE]);
    }

    public static function verificar(Peticion $p): never
    {
        Limite::comprobar('verificar-ip', Peticion::ip(), 20, 900);
        $token = $p->texto('token', 100);
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            throw new ErrorHttp(400, 'El enlace no es válido.');
        }
        $sesion = Db::transaccion(static function () use ($token) {
            $a = Db::uno(
                'SELECT * FROM accesos_enlace WHERE token_hash = ? FOR UPDATE',
                [hash('sha256', $token)],
            );
            if (!$a || $a['usado_en'] !== null || strtotime($a['expira_en'] . ' UTC') < time()) {
                throw new ErrorHttp(410, 'El enlace ha caducado o ya se ha usado. Pide uno nuevo.');
            }
            Db::ejecutar('UPDATE accesos_enlace SET usado_en = UTC_TIMESTAMP() WHERE id = ?', [$a['id']]);
            // Un enlace nuevo invalida los anteriores pendientes del mismo correo.
            Db::ejecutar('UPDATE accesos_enlace SET usado_en = UTC_TIMESTAMP() WHERE email = ? AND usado_en IS NULL', [$a['email']]);

            $esAdmin = $a['destino'] === 'admin' && Config::esAdmin($a['email']);
            $fichas = Db::todos('SELECT id FROM jugadores WHERE email = ? AND activo = 1 ORDER BY id', [$a['email']]);
            if (!$esAdmin && !$fichas) {
                throw new ErrorHttp(403, 'Este correo ya no tiene una ficha activa.');
            }
            return Sesion::crear($a['email'], count($fichas) === 1 ? (int) $fichas[0]['id'] : null, $esAdmin);
        });
        Auditoria::anotar($sesion->email, $sesion->esAdmin ? 'acceso_admin' : 'acceso_jugador');
        Respuesta::json(['destino' => $sesion->esAdmin ? 'admin' : 'jugador']);
    }

    public static function yo(Peticion $p): never
    {
        $s = Guardia::sesion();
        $fichas = Db::todos(
            'SELECT id, nombre, apellidos, licencia FROM jugadores WHERE email = ? AND activo = 1 ORDER BY nombre',
            [$s->email],
        );
        Respuesta::json([
            'email'      => $s->email,
            'admin'      => $s->esAdmin,
            'jugador_id' => $s->jugadorId,
            'fichas'     => $fichas,
        ]);
    }

    /** Si varias fichas comparten correo (p. ej. menores con el de su familia), se elige una. */
    public static function elegirFicha(Peticion $p): never
    {
        $s = Guardia::sesion();
        $id = $p->entero('jugador_id');
        $ok = Db::valor('SELECT 1 FROM jugadores WHERE id = ? AND email = ? AND activo = 1', [$id, $s->email]);
        if (!$ok) {
            throw new ErrorHttp(403, 'Esa ficha no corresponde a tu correo.');
        }
        $s->elegirJugador($id);
        Respuesta::json(['jugador_id' => $id]);
    }

    public static function salir(Peticion $p): never
    {
        Sesion::actual()?->cerrar();
        Respuesta::json(['ok' => true]);
    }
}
