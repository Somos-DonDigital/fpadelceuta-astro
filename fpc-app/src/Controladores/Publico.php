<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Config, Correo, Db, ErrorHttp, Formato, Justificante, Limite, Peticion, Respuesta, Torneos};

final class Publico
{
    public static function torneos(Peticion $p): never
    {
        $filas = Db::todos("SELECT * FROM torneos WHERE estado <> 'borrador' ORDER BY inicio DESC LIMIT 100");
        header('Cache-Control: public, max-age=60');
        Respuesta::json(array_map([Torneos::class, 'publico'], $filas));
    }

    /** Formulario de contacto: el mensaje llega a presidencia y quien escribe recibe un acuse con copia de su mensaje. */
    public static function contacto(Peticion $p): never
    {
        // Campo trampa: las personas no lo ven; si viene relleno es un robot.
        if ($p->texto('web', 200) !== '') {
            Respuesta::json(['mensaje' => 'Mensaje enviado.']);
        }
        $d = [
            'nombre' => $p->texto('nombre', 120),
            'empresa' => $p->texto('empresa', 120),
            'telefono' => $p->texto('telefono', 30),
            'email' => Formato::email($p->texto('email', 190)),
            'mensaje' => $p->texto('mensaje', 5000),
        ];
        foreach (['nombre' => 'tu nombre', 'empresa' => 'tu marca o empresa', 'telefono' => 'tu teléfono', 'mensaje' => 'tu mensaje'] as $campo => $nombre) {
            if ($d[$campo] === '') {
                throw new ErrorHttp(422, "Escribe {$nombre}.");
            }
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ErrorHttp(422, 'Escribe un correo válido.');
        }
        if (!preg_match('/^[+0-9 ().-]{6,30}$/', $d['telefono'])) {
            throw new ErrorHttp(422, 'Escribe un teléfono válido.');
        }
        Limite::comprobar('contacto-ip', Peticion::ip(), 5, 3600);

        $ok = false;
        foreach ((array) Config::get('correo.contacto', ['presidencia@fpadelceuta.com']) as $para) {
            $ok = Correo::contacto((string) $para, $d) || $ok;
        }
        if (!$ok) {
            throw new ErrorHttp(502, 'No hemos podido enviar el mensaje. Escríbenos a presidencia@fpadelceuta.com.');
        }
        if (!Correo::acuseContacto($d)) {
            error_log('[contacto] No se pudo enviar el acuse a ' . $d['email']);
        }
        Respuesta::json(['mensaje' => 'Mensaje enviado. Te responderemos a la mayor brevedad posible.']);
    }

    /** Justificante de un pago autorizado: solo con la clave del enlace (ver Fpc\Justificante). */
    public static function justificante(Peticion $p): never
    {
        Limite::comprobar('justificante-ip', Peticion::ip(), 120, 3600);
        $pedido = (string) $p->params['pedido'];
        $d = Justificante::valida($pedido, (string) $p->query('k', 40)) ? Justificante::datos($pedido) : null;
        if (!$d) {
            throw new ErrorHttp(404, 'Justificante no encontrado. Revisa el enlace o entra en tu área de jugador.');
        }
        header('Cache-Control: private, no-store');
        Respuesta::json($d);
    }
}
