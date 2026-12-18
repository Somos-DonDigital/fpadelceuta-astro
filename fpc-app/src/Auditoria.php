<?php
declare(strict_types=1);

namespace Fpc;

final class Auditoria
{
    public static function anotar(string $actor, string $accion, array $detalle = []): void
    {
        Db::ejecutar(
            'INSERT INTO auditoria (actor, accion, detalle, ip) VALUES (?, ?, ?, ?)',
            [$actor, $accion, $detalle ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : null, Peticion::ip()],
        );
    }
}
