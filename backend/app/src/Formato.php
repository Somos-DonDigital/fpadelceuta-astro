<?php
declare(strict_types=1);

namespace Fpc;

final class Formato
{
    public static function email(string $e): string
    {
        return strtolower(trim($e));
    }

    /** DNI/NIE en mayúsculas y sin separadores. */
    public static function dni(string $d): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $d) ?? '');
    }

    public static function dniValido(string $d): bool
    {
        $d = self::dni($d);
        if (!preg_match('/^([XYZ]|\d)\d{7}[A-Z]$/', $d)) {
            return false;
        }
        $num = strtr(substr($d, 0, 8), ['X' => '0', 'Y' => '1', 'Z' => '2']);
        return 'TRWAGMYFPDXBNJZSQVHLCKE'[(int) $num % 23] === $d[8];
    }

    public static function telefono(string $t): string
    {
        return preg_replace('/[^\d+]/', '', $t) ?? '';
    }

    /** Oculta parte de un dato personal (para mostrar al compañero, etc.). */
    public static function enmascararDni(string $d): string
    {
        return strlen($d) >= 4 ? str_repeat('•', strlen($d) - 4) . substr($d, -4) : '••••';
    }

    public static function fechaIso(?string $utc): ?string
    {
        return $utc ? gmdate('Y-m-d\TH:i:s\Z', strtotime($utc . ' UTC')) : null;
    }

    public static function slug(string $t): string
    {
        $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)) ?? '', '-') ?: 'torneo';
    }

    public static function nombreCompleto(array $j): string
    {
        return trim($j['nombre'] . ' ' . $j['apellidos']);
    }
}
