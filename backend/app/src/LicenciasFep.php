<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Licencias publicadas por la FEP en los rankings de Ceuta (las mismas páginas
 * que la web enlaza). Solo se leen número de licencia y nombre, que son públicos.
 */
final class LicenciasFep
{
    private const PAGINAS = [
        'https://padelfederacion.es/Paginas/Ceuta/Rnk_Abs_RF.asp'       => ['5', '6', '7', '8', '9', '10'],
        'https://padelfederacion.es/Paginas/Ceuta/Rnk_Veteranos_RF.asp' => ['1', '2'],
    ];

    /** @return array<string, string> licencia => nombre tal y como lo publica la FEP */
    public static function obtener(): array
    {
        $res = [];
        foreach (self::PAGINAS as $url => $rankings) {
            foreach ($rankings as $rk) {
                $html = self::post($url, ['ranking' => $rk, 'apellido' => '']);
                foreach (self::filas($html) as [$lic, $nombre]) {
                    $res[$lic] = $nombre;
                }
            }
        }
        if (!$res) {
            throw new ErrorHttp(502, 'No se ha podido leer el ranking de la Federación Española. Prueba más tarde.');
        }
        return $res;
    }

    /** Forma comparable de un nombre: mayúsculas, sin tildes, sin guiones ni dobles espacios. */
    public static function normalizar(string $t): string
    {
        $t = strtr(mb_strtoupper(trim($t)), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U', 'Ñ' => 'N', 'Ç' => 'C', '-' => ' ', '.' => ' ', "'" => ' ']);
        return trim((string) preg_replace('/\s+/', ' ', $t));
    }

    private static function post(string $url, array $datos): string
    {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'timeout' => 20,
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: FPC-Gestion/1.0\r\n",
            'content' => http_build_query($datos),
        ]]);
        $html = @file_get_contents($url, false, $ctx);
        if ($html === false) {
            return '';
        }
        return mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
    }

    /** @return list<array{string, string}> */
    private static function filas(string $html): array
    {
        if ($html === '') {
            return [];
        }
        $doc = new \DOMDocument();
        $html = (string) preg_replace('/<meta[^>]+charset[^>]*>/i', '', $html);
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        $out = [];
        foreach ($doc->getElementsByTagName('tr') as $tr) {
            $c = [];
            foreach ($tr->childNodes as $td) {
                if ($td instanceof \DOMElement && in_array(strtolower($td->tagName), ['td', 'th'], true)) {
                    $c[] = trim(preg_replace('/\s+/u', ' ', $td->textContent) ?? '');
                }
            }
            if (count($c) >= 3 && preg_match('/^\d+$/', $c[0]) && preg_match('/^\d{3,9}$/', $c[1]) && $c[2] !== '') {
                $out[] = [$c[1], $c[2]];
            }
        }
        return $out;
    }
}
