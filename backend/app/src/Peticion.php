<?php
declare(strict_types=1);

namespace Fpc;

final class Peticion
{
    private ?array $cuerpo = null;

    public function __construct(
        public readonly string $metodo,
        public readonly string $ruta,
        public array $params = [],
    ) {}

    public static function actual(): self
    {
        $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $ruta = '/' . trim(preg_replace('#^/api#', '', $ruta), '/');
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $ruta);
    }

    /** Cuerpo JSON (o formulario, para la notificación del TPV). */
    public function cuerpo(): array
    {
        if ($this->cuerpo !== null) {
            return $this->cuerpo;
        }
        $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_starts_with($tipo, 'application/json')) {
            $raw = file_get_contents('php://input', false, null, 0, 1_000_000) ?: '';
            $datos = json_decode($raw, true);
            $this->cuerpo = is_array($datos) ? $datos : [];
        } else {
            $this->cuerpo = $_POST;
        }
        return $this->cuerpo;
    }

    public function texto(string $campo, int $max = 200): string
    {
        $v = $this->cuerpo()[$campo] ?? '';
        if (!is_scalar($v)) {
            return '';
        }
        return mb_substr(trim((string) $v), 0, $max);
    }

    public function entero(string $campo): int
    {
        $v = $this->cuerpo()[$campo] ?? null;
        return is_numeric($v) ? (int) $v : 0;
    }

    public function query(string $campo, int $max = 100): string
    {
        $v = $_GET[$campo] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }
}
