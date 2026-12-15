<?php
declare(strict_types=1);

namespace Fpc;

/** Lógica compartida de torneos e inscripciones. */
final class Torneos
{
    public static function publico(array $t): array
    {
        return [
            'id'          => (int) $t['id'],
            'slug'        => $t['slug'],
            'nombre'      => $t['nombre'],
            'inicio'      => $t['inicio'],
            'fin'         => $t['fin'],
            'cierre'      => Formato::fechaIso($t['cierre_inscripcion']),
            'sede'        => $t['sede'],
            'categorias'  => json_decode($t['categorias'], true) ?: [],
            'precio_cent' => (int) $t['precio_cent'],
            'estado'      => $t['estado'],
            'premios'     => self::premios((string) $t['premios']),
            'abierto'     => self::admiteInscripciones($t),
            'imagen'      => ($t['imagen'] ?? '') !== '' ? $t['imagen'] : null,
        ];
    }

    /** Premios por puesto (texto libre: «300 €», «Material deportivo»…). Guardados como JSON en torneos.premios. */
    public static function premios(string $guardado): array
    {
        $vacio = ['campeon' => '', 'finalista' => '', 'consolacion' => '', 'otros' => ''];
        $d = json_decode($guardado, true);
        if (!is_array($d)) {
            return array_merge($vacio, ['otros' => $guardado]); // torneos anteriores: texto único
        }
        return array_map(static fn($v) => is_string($v) ? $v : '', array_intersect_key($d, $vacio)) + $vacio;
    }

    public static function premiosJson(array $p): string
    {
        $p = array_filter($p, static fn($v) => $v !== '');
        return $p ? json_encode($p, JSON_UNESCAPED_UNICODE) : '';
    }

    public static function admiteInscripciones(array $t): bool
    {
        return $t['estado'] === 'abierto' && strtotime($t['cierre_inscripcion'] . ' UTC') > time();
    }

    /** Inscripción con nombres de la pareja, desde el punto de vista de un jugador. */
    public static function inscripcionDe(array $i, int $yo): array
    {
        return [
            'id'               => (int) $i['id'],
            'torneo_id'        => (int) $i['torneo_id'],
            'torneo'           => $i['torneo_nombre'],
            'inicio'           => $i['inicio'],
            'fin'              => $i['fin'],
            'categoria'        => $i['categoria'],
            'estado'           => $i['estado'],
            'importe_cent'     => (int) $i['precio_cent'],
            'companero'        => self::nombreEscrito($i, (int) $i['jugador1_id'] === $yo ? '2' : '1'),
            'pago_yo'          => (int) $i['pagador_previsto'] === $yo,
            'pagador_previsto' => self::nombreEscrito($i, (int) $i['pagador_previsto'] === (int) $i['jugador1_id'] ? '1' : '2'),
            'creado_en'        => Formato::fechaIso($i['creado_en']),
            'confirmada_en'    => Formato::fechaIso($i['confirmada_en']),
            'resultado'        => $i['resultado'],
            'justificante'     => $i['estado'] === 'confirmada' && !empty($i['pedido_pago']) ? Justificante::ruta((string) $i['pedido_pago']) : null,
            'se_puede_pagar'   => $i['estado'] === 'pendiente' && $i['torneo_estado'] === 'abierto' && strtotime($i['cierre_inscripcion'] . ' UTC') > time(),
        ];
    }

    /**
     * Nombre de un jugador de la pareja tal y como lo escribió quien hizo la inscripción.
     * Así nadie obtiene el nombre de la ficha de otra persona a partir de su DNI.
     */
    public static function nombreEscrito(array $i, string $n): string
    {
        $escritos = json_decode((string) ($i['nombres_escritos'] ?? ''), true);
        if (is_array($escritos) && isset($escritos[$n]) && is_string($escritos[$n])) {
            return $escritos[$n];
        }
        return (string) $i['nombre' . $n];
    }

    public const SQL_INSCRIPCIONES = "
        SELECT i.*, t.nombre AS torneo_nombre, t.inicio, t.fin, t.precio_cent, t.estado AS torneo_estado, t.cierre_inscripcion,
               CONCAT(j1.nombre, ' ', j1.apellidos) AS nombre1, CONCAT(j2.nombre, ' ', j2.apellidos) AS nombre2,
               (SELECT pg.pedido FROM pagos pg WHERE pg.id = i.pago_id AND pg.estado = 'autorizado') AS pedido_pago
        FROM inscripciones i
        JOIN torneos t   ON t.id = i.torneo_id
        JOIN jugadores j1 ON j1.id = i.jugador1_id
        JOIN jugadores j2 ON j2.id = i.jugador2_id";
}
