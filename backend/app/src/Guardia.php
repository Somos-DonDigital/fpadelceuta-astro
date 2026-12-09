<?php
declare(strict_types=1);

namespace Fpc;

/** Comprobaciones de acceso y origen para cada petición. */
final class Guardia
{
    /**
     * Las peticiones que cambian datos deben venir de nuestra propia web (cabecera Origin)
     * y en JSON. Junto con la cookie SameSite=Strict, cierra la puerta a CSRF.
     */
    public static function origenPropio(Peticion $p): void
    {
        if (in_array($p->metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $esperado = rtrim((string) Config::get('url_sitio'), '/');
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origen !== $esperado) {
            throw new ErrorHttp(403, 'Origen no permitido');
        }
        if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            throw new ErrorHttp(415, 'Se espera JSON');
        }
    }

    public static function sesion(): Sesion
    {
        return Sesion::actual() ?? throw new ErrorHttp(401, 'Tu sesión ha caducado. Vuelve a entrar.');
    }

    public static function jugador(): array
    {
        $s = self::sesion();
        if ($s->jugadorId === null) {
            throw new ErrorHttp(403, 'Esta cuenta no tiene ficha de jugador.');
        }
        $j = Db::uno('SELECT * FROM jugadores WHERE id = ? AND activo = 1', [$s->jugadorId]);
        if (!$j || strcasecmp($j['email'], $s->email) !== 0) {
            // La ficha ha cambiado de correo o se ha dado de baja: fuera.
            $s->cerrar();
            throw new ErrorHttp(401, 'Tu sesión ya no es válida. Vuelve a entrar.');
        }
        return $j;
    }

    public static function admin(): Sesion
    {
        $s = self::sesion();
        if (!$s->esAdmin) {
            throw new ErrorHttp(403, 'Solo para administración.');
        }
        return $s;
    }
}
