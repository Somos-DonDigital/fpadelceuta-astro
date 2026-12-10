<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Estado de federación de un jugador:
 *  - federado: tiene licencia (o la Federación lo ha marcado como federado);
 *  - no_federado: la Federación lo ha marcado así, o sin licencia jugó en categoría «No federado»;
 *  - sin_confirmar: sin licencia y sin ningún dato que lo diga.
 * jugadores.federacion guarda la decisión de la FPC ('auto' = calcularlo).
 */
final class Federacion
{
    public const ESTADOS = ['federado', 'no_federado', 'sin_confirmar'];

    /** Expresión SQL del estado para el alias de tabla de jugadores dado. */
    public static function sql(string $j = 'j'): string
    {
        return "(CASE
            WHEN {$j}.federacion = 'federado' OR ({$j}.federacion = 'auto' AND {$j}.licencia <> '') THEN 'federado'
            WHEN {$j}.federacion = 'no_federado' THEN 'no_federado'
            WHEN EXISTS (SELECT 1 FROM historial_inscripciones hf WHERE hf.jugador_id = {$j}.id AND hf.categoria LIKE 'NO FEDERAD%') THEN 'no_federado'
            ELSE 'sin_confirmar' END)";
    }

    /** Por qué tiene ese estado, para enseñarlo en la ficha. */
    public static function motivo(string $estado, string $marca, string $licencia): string
    {
        if ($marca !== 'auto') {
            return 'Marcado por la Federación';
        }
        return match ($estado) {
            'federado'    => 'Tiene licencia ' . $licencia,
            'no_federado' => 'Se inscribió en categoría «No federado»',
            default       => 'Sin licencia registrada',
        };
    }
}
