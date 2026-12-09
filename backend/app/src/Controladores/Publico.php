<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Db, Peticion, Respuesta, Torneos};

final class Publico
{
    public static function torneos(Peticion $p): never
    {
        $filas = Db::todos("SELECT * FROM torneos WHERE estado <> 'borrador' ORDER BY inicio DESC LIMIT 100");
        header('Cache-Control: public, max-age=60');
        Respuesta::json(array_map([Torneos::class, 'publico'], $filas));
    }
}
