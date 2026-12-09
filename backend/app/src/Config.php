<?php
declare(strict_types=1);

namespace Fpc;

final class Config
{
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

    /**
     * Dirección pública de cada zona: la web (con el área de jugadores en /jugador/ y su acceso en /acceso/)
     * y el panel de gestión (administración), que vive aparte en su propio subdominio, con su cookie y su entrada.
     */
    public static function url(string $zona = 'web'): string
    {
        $web = rtrim((string) self::get('url_sitio', 'https://fpadelceuta.com'), '/');
        return match ($zona) {
            'gestion'   => rtrim((string) self::get('url_gestion', preg_replace('#^https://#', 'https://gestion.', $web)), '/'),
            default     => $web,
        };
    }

    /** Zona que se está sirviendo según el nombre de dominio de la petición. */
    public static function zonaActual(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return $host === parse_url(self::url('gestion'), PHP_URL_HOST) ? 'gestion' : 'web';
    }
}
