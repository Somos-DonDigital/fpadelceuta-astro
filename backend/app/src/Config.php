<?php
declare(strict_types=1);

namespace Fpc;

final class Config
{
    /**
     * Únicos administradores de la plataforma. Se comprueba en cada petición,
     * así que quitar a alguien de aquí le corta el acceso al momento.
     */
    public const ADMINS = [
        'presidencia@fpadelceuta.com',
        'soporte@dondigital.es',
    ];

    /** Minutos que vale un enlace mágico. */
    public const ENLACE_MINUTOS = 15;
    /** Días que dura una sesión sin actividad. */
    public const SESION_DIAS_JUGADOR = 30;
    public const SESION_HORAS_ADMIN = 12;

    private static array $valores = [];

    public static function cargar(array $valores): void
    {
        self::$valores = $valores;
    }

    public static function get(string $ruta, mixed $defecto = null): mixed
    {
        $v = self::$valores;
        foreach (explode('.', $ruta) as $k) {
            if (!is_array($v) || !array_key_exists($k, $v)) {
                return $defecto;
            }
            $v = $v[$k];
        }
        return $v;
    }

    public static function esAdmin(string $email): bool
    {
        return in_array(strtolower(trim($email)), self::ADMINS, true);
    }
}
