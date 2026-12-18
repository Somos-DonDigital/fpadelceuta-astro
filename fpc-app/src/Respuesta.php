<?php
declare(strict_types=1);

namespace Fpc;

final class Respuesta
{
    public static function json(mixed $datos, int $estado = 200): never
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function csv(string $nombre, array $cabecera, iterable $filas): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.-]/', '_', $nombre) . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM para Excel
        fputcsv($out, $cabecera, ';');
        foreach ($filas as $f) {
            // Evita inyección de fórmulas en Excel
            fputcsv($out, array_map(static fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $f), ';');
        }
        fclose($out);
        exit;
    }

    public static function texto(string $texto, int $estado = 200): never
    {
        http_response_code($estado);
        header('Content-Type: text/plain; charset=utf-8');
        echo $texto;
        exit;
    }
}
