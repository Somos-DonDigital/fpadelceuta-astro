<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Auditoria, Config, Correo, Db, ErrorHttp, Formato, Guardia, Limite, Peticion, Respuesta, SesionAdmin};

/**
 * Acceso de ADMINISTRACIÓN (gestion.fpadelceuta.com): todo separado de los jugadores.
 * Tabla administradores, enlaces en admin_enlaces, sesiones en admin_sesiones y cookie propia.
 */
final class AccesoGestion
{
    private const MENSAJE = 'Si ese correo es de administración, te hemos enviado un enlace para entrar. Revisa también la carpeta de spam.';

    public static function solicitar(Peticion $p): never
    {
        Guardia::zona('gestion');
        $email = Formato::email($p->texto('email', 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ErrorHttp(422, 'Escribe un correo válido.');
        }
        Limite::comprobar('gestion-enlace-ip', Peticion::ip(), 10, 900);
        Limite::comprobar('gestion-enlace-email', $email, 3, 900);

        $admin = Db::uno('SELECT * FROM administradores WHERE email = ? AND activo = 1', [$email]);
        if ($admin) {
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            Db::ejecutar(
                'INSERT INTO admin_enlaces (admin_id, token_hash, expira_en, ip) VALUES (?, ?, ?, ?)',
                [$admin['id'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + Config::ENLACE_MINUTOS * 60), Peticion::ip()],
            );
            $enlace = Config::url('gestion') . '/admin/verificar/#t=' . $token;
            if (!Correo::enlaceAcceso($email, $enlace, true)) {
                error_log("[gestion] No se pudo enviar el enlace a {$email}");
            }
        } else {
            Auditoria::anotar($email, 'gestion_correo_desconocido');
        }
        Respuesta::json(['mensaje' => self::MENSAJE]);
    }

    public static function verificar(Peticion $p): never
    {
        Guardia::zona('gestion');
        Limite::comprobar('gestion-verificar-ip', Peticion::ip(), 20, 900);
        $token = $p->texto('token', 100);
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            throw new ErrorHttp(400, 'El enlace no es válido.');
        }
        $s = Db::transaccion(static function () use ($token) {
            $e = Db::uno('SELECT * FROM admin_enlaces WHERE token_hash = ? FOR UPDATE', [hash('sha256', $token)]);
            if (!$e || $e['usado_en'] !== null || strtotime($e['expira_en'] . ' UTC') < time()) {
                throw new ErrorHttp(410, 'El enlace ha caducado o ya se ha usado. Pide uno nuevo.');
            }
            Db::ejecutar('UPDATE admin_enlaces SET usado_en = UTC_TIMESTAMP() WHERE admin_id = ? AND usado_en IS NULL', [$e['admin_id']]);
            $admin = Db::uno('SELECT * FROM administradores WHERE id = ? AND activo = 1', [$e['admin_id']]);
            if (!$admin) {
                throw new ErrorHttp(403, 'Este acceso de administración está desactivado.');
            }
            return SesionAdmin::crear($admin);
        });
        Auditoria::anotar($s->email, 'acceso_admin');
        Respuesta::json(['ok' => true]);
    }

    public static function yo(Peticion $p): never
    {
        $s = Guardia::admin();
        Respuesta::json(['email' => $s->email, 'nombre' => $s->nombre, 'admin' => true]);
    }

    public static function salir(Peticion $p): never
    {
        Guardia::zona('gestion');
        SesionAdmin::actual()?->cerrar();
        Respuesta::json(['ok' => true]);
    }
}
