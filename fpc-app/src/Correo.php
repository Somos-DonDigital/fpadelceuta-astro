<?php
declare(strict_types=1);

namespace Fpc;

/**
 * Correos de la Federación. Envío por el MTA del hosting (Exim firma con DKIM y el SPF ya incluye el servidor).
 *
 * Todos usan la misma plantilla HTML: cabecera con el logotipo maquetado en HTML (sin imagen, para que se vea
 * siempre aunque el programa de correo bloquee las imágenes) y cajas de color por bloque.
 */
final class Correo
{
    private const AZUL = '#15558F';
    private const FONDO = '#EFF5FC';
    private const CLARO = '#EFF5FC'; // azul claro de la paleta (nunca el verde de la pelota)
    private const LOGO = __DIR__ . '/../recursos/logo-correo.png';

    public static function enviar(string $para, string $asunto, string $texto, string $html, ?string $responderA = null): bool
    {
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $de = (string) Config::get('correo.remitente');
        $nombre = (string) Config::get('correo.nombre_remitente');
        $responder = $responderA !== null && filter_var($responderA, FILTER_VALIDATE_EMAIL)
            ? $responderA
            : (string) Config::get('correo.responder_a', $de);
        $limite = 'fpc-' . bin2hex(random_bytes(12));

        $cabeceras = implode("\r\n", [
            'From: ' . mb_encode_mimeheader($nombre, 'UTF-8', 'Q') . " <{$de}>",
            "Reply-To: {$responder}",
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$limite}\"",
            'Auto-Submitted: auto-generated',
            'X-Auto-Response-Suppress: All',
        ]);
        // multipart/alternative { texto, multipart/related { html, logo (cid) } }: el logo va dentro del correo,
        // así se ve aunque el lector bloquee las imágenes remotas.
        $logo = @file_get_contents(self::LOGO);
        $html_part = "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html));
        if ($logo !== false && str_contains($html, 'cid:logo-fpc')) {
            $rel = 'fpcr-' . bin2hex(random_bytes(12));
            $html_part = "Content-Type: multipart/related; type=\"text/html\"; boundary=\"{$rel}\"\r\n\r\n"
                . "--{$rel}\r\n" . $html_part
                . "--{$rel}\r\nContent-Type: image/png; name=\"logo-fpc.png\"\r\nContent-Transfer-Encoding: base64\r\n"
                . "Content-ID: <logo-fpc>\r\nContent-Disposition: inline; filename=\"logo-fpc.png\"\r\n\r\n"
                . chunk_split(base64_encode($logo))
                . "--{$rel}--\r\n";
        }
        $cuerpo = "--{$limite}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--{$limite}\r\n" . $html_part
            . "--{$limite}--\r\n";

        if (Config::get('entorno') === 'desarrollo') {
            error_log("[correo] {$para} · {$asunto}\n{$texto}");
            return true;
        }
        return mail($para, mb_encode_mimeheader($asunto, 'UTF-8', 'Q'), $cuerpo, $cabeceras, '-f' . $de);
    }

    /* ------------------------------------------------------------------ plantilla */

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function web(string $ruta = ''): string
    {
        return rtrim((string) Config::get('url_sitio', 'https://fpadelceuta.com'), '/') . '/' . ltrim($ruta, '/');
    }

    /** Plantilla común. $cuerpo ya es HTML seguro; $previa es el texto que muestran los lectores junto al asunto. */
    public static function plantilla(string $previa, string $cuerpo): string
    {
        $a = self::AZUL; $f = self::FONDO; $l = self::CLARO;
        $p = self::e($previa);
        $web = self::e(self::web());
        $anio = date('Y');
        $logo = self::logoHtml();
        return <<<HTML
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>Federación de Pádel de Ceuta</title></head>
<body style="margin:0;padding:0;background:{$f};font-family:Arial,Helvetica,sans-serif;color:#0B2C52;-webkit-text-size-adjust:100%">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">{$p}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{$f}"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #E5E7EB;border-radius:20px;overflow:hidden">
<tr><td align="center" style="background:#ffffff;border-radius:20px 20px 0 0;padding:22px 24px 18px">
  {$logo}
</td></tr>
<tr><td style="background:{$a};height:6px;line-height:6px;font-size:0;border-top:3px solid {$l}">&nbsp;</td></tr>
<tr><td style="padding:26px 24px 8px;font-size:15px;line-height:22px;color:#0B2C52">
{$cuerpo}
<p style="margin:22px 0 0">Un saludo,<br><strong style="color:{$a}">Federación de Pádel de Ceuta</strong></p>
</td></tr>
<tr><td style="padding:18px 24px 22px;border-top:1px solid #E5E7EB;font-size:12px;line-height:18px;color:#6B7280">
C/ Pepe Remigio, 1 (Edificio Florencia), Ceuta · <a href="{$web}" style="color:{$a}">fpadelceuta.com</a><br>
© {$anio} Federación de Pádel de Ceuta
</td></tr>
</table></td></tr></table>
</body></html>
HTML;
    }

    /**
     * Logotipo maquetado en HTML (sin imagen): se ve siempre, sin que el programa de correo
     * pida «descargar imágenes». Tablas e estilos en línea para Gmail, Outlook y Apple Mail.
     */
    private static function logoHtml(): string
    {
        $a = self::AZUL;
        $punto = '#BABF51'; // los puntos del logotipo (único verde permitido)
        $p = static fn(string $va) => "<span style=\"color:{$punto};font-size:20px;line-height:20px;letter-spacing:0;vertical-align:{$va}\">&#9679;</span>";
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto"><tr>'
            . '<td valign="middle" style="font-family:\'Arial Black\',Arial,Helvetica,sans-serif;font-size:52px;line-height:52px;font-weight:900;color:' . $a . ';letter-spacing:-2px;white-space:nowrap;mso-line-height-rule:exactly">'
            . 'F' . $p('-4px') . 'PC' . $p('-14px') . '</td>'
            . '<td width="12" style="width:12px;font-size:0;line-height:0">&nbsp;</td>'
            . '<td valign="middle" style="font-family:Arial,Helvetica,sans-serif;color:' . $a . ';white-space:nowrap;text-align:left">'
            . '<div style="font-size:15px;line-height:17px;letter-spacing:1.5px">FEDERACI&Oacute;N</div>'
            . '<div style="font-size:18px;line-height:21px;font-weight:900;letter-spacing:.5px;padding-bottom:2px;border-bottom:2px solid ' . $a . '">DE P&Aacute;DEL</div>'
            . '<div style="font-size:12px;line-height:16px;letter-spacing:9px;padding-top:3px">CEUTA</div>'
            . '</td></tr></table>';
    }

    /** Caja de color con título y filas «Etiqueta: valor» (o HTML libre si $filas es string). */
    private static function caja(string $titulo, array|string $filas, string $tono = 'azul'): string
    {
        [$bg, $borde, $color] = match ($tono) {
            'aviso' => ['#EFF5FC', '#15558F', '#0B2C52'],
            'ok'    => ['#EFF5FC', '#15558F', '#0B2C52'],
            'gris'  => ['#FFFFFF', '#E5E7EB', '#0B2C52'],
            'lila'  => ['#EFF5FC', '#E5E7EB', '#0B2C52'],
            default => ['#EFF5FC', '#E5E7EB', '#0B2C52'],
        };
        if (is_array($filas)) {
            $html = '';
            foreach ($filas as $k => $v) {
                if ((string) $v === '') {
                    continue;
                }
                $html .= '<strong>' . self::e((string) $k) . ':</strong> ' . nl2br(self::e((string) $v)) . '<br>';
            }
            $filas = preg_replace('/<br>$/', '', $html) ?? $html;
        }
        $t = $titulo !== '' ? '<strong>' . self::e($titulo) . '</strong><br><br>' : '';
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:14px 0"><tr>'
            . "<td style=\"background:{$bg};border:1px solid {$borde};padding:16px;border-radius:14px;color:{$color};font-size:14px;line-height:20px\">"
            . $t . $filas . '</td></tr></table>';
    }

    private static function boton(string $texto, string $url): string
    {
        $a = self::AZUL;
        return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:18px 0"><tr>'
            . "<td style=\"background:{$a};border-radius:999px\"><a href=\"" . self::e($url) . '" '
            . 'style="display:inline-block;padding:13px 26px;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px">'
            . self::e($texto) . ' &rarr;</a></td></tr></table>';
    }

    private static function p(string $html): string
    {
        return '<p style="margin:0 0 14px">' . $html . '</p>';
    }

    /** Texto plano a partir del HTML del cuerpo (respaldo para lectores sin HTML). */
    private static function textoPlano(string $html): string
    {
        $t = preg_replace(['/<br\s*\/?>/i', '/<\/(p|td|tr|table)>/i'], ["\n", "\n"], $html) ?? $html;
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
        $t = preg_replace("/[ \t]+/", ' ', $t) ?? $t;
        return trim(preg_replace("/\n\s*\n+/", "\n\n", $t) ?? $t) . "\n\nFederación de Pádel de Ceuta\n";
    }

    private static function mandar(string $para, string $asunto, string $previa, string $cuerpo, ?string $responderA = null): bool
    {
        return self::enviar($para, $asunto, self::textoPlano($cuerpo), self::plantilla($previa, $cuerpo), $responderA);
    }

    /* ------------------------------------------------------------------ acceso */

    public static function enlaceAcceso(string $para, string $enlace, bool $admin): bool
    {
        $min = Config::ENLACE_MINUTOS;
        $zona = $admin ? 'el panel de administración' : 'tu área de jugador';
        $cuerpo = self::p('Hola:')
            . self::p("Pulsa el botón para entrar en {$zona}.")
            . self::boton('Entrar', $enlace)
            . self::p("<span style=\"font-size:13px;color:#6B7280\">El enlace vale {$min} minutos y solo se puede usar una vez. Si no lo has pedido tú, ignora este correo.</span>")
            . self::p('<span style="font-size:12px;color:#6B7280;word-break:break-all">' . self::e($enlace) . '</span>');
        return self::mandar($para, 'Tu enlace de acceso · Federación de Pádel de Ceuta', "Entra en {$zona}", $cuerpo);
    }

    /* ------------------------------------------------------------------ contacto */

    private static function filasContacto(array $d): array
    {
        return [
            'Nombre' => $d['nombre'],
            'Marca o empresa' => $d['empresa'],
            'Teléfono' => $d['telefono'],
            'Email' => $d['email'],
        ];
    }

    /** Aviso a la Federación. Responder al correo contesta directamente a quien escribió. */
    public static function contacto(string $para, array $d): bool
    {
        $cuerpo = self::p('Hay un <strong>nuevo mensaje</strong> desde la página de contacto de fpadelceuta.com.')
            . self::caja('Datos de contacto', self::filasContacto($d))
            . self::caja('Mensaje', nl2br(self::e($d['mensaje'])), 'gris')
            . self::p('<span style="font-size:13px;color:#6B7280">Responde a este correo para contestar directamente a ' . self::e($d['nombre']) . '.</span>');
        return self::mandar($para, 'NUEVO MENSAJE RECIBIDO DESDE LA PÁGINA DE CONTACTO', 'Mensaje de ' . $d['nombre'], $cuerpo, $d['email']);
    }

    /** Acuse para quien escribe, con todo lo que ha enviado para que lo revise. */
    public static function acuseContacto(array $d): bool
    {
        $buzon = self::e((string) Config::get('correo.responder_a', 'presidencia@fpadelceuta.com'));
        $cuerpo = self::p('Hola, ' . self::e($d['nombre']) . ':')
            . self::p('Hemos recibido correctamente tu <strong>mensaje</strong>. Nuestro equipo atenderá tu solicitud a la mayor brevedad posible.')
            . self::p("Este es el resumen de lo que nos has enviado. <strong>Revísalo</strong> y, si hay algo mal, escríbenos respondiendo a este correo o a <a href=\"mailto:{$buzon}\" style=\"color:#15558F\">{$buzon}</a>.")
            . self::caja('Tus datos', self::filasContacto($d))
            . self::caja('Tu mensaje', nl2br(self::e($d['mensaje'])), 'gris');
        return self::mandar($d['email'], 'Hemos recibido tu mensaje · Federación de Pádel de Ceuta', 'Hemos recibido tu mensaje', $cuerpo);
    }

    /* ------------------------------------------------------------------ inscripciones */

    private static function datosInscripcion(int $id): ?array
    {
        $i = Db::uno(
            'SELECT i.*, t.nombre AS torneo, t.inicio, t.fin, t.cierre_inscripcion, t.precio_cent, t.sede
             FROM inscripciones i JOIN torneos t ON t.id = i.torneo_id WHERE i.id = ?',
            [$id],
        );
        if (!$i) {
            return null;
        }
        $i['j1'] = Db::uno('SELECT * FROM jugadores WHERE id = ?', [$i['jugador1_id']]);
        $i['j2'] = Db::uno('SELECT * FROM jugadores WHERE id = ?', [$i['jugador2_id']]);
        return $i['j1'] && $i['j2'] ? $i : null;
    }

    private static function fechaLarga(string $fecha): string
    {
        $m = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $t = strtotime($fecha);
        return (int) date('j', $t) . ' de ' . $m[(int) date('n', $t)] . ' de ' . date('Y', $t);
    }

    private static function fechas(array $i): string
    {
        return $i['inicio'] === $i['fin']
            ? 'el ' . self::fechaLarga($i['inicio'])
            : 'del ' . self::fechaLarga($i['inicio']) . ' al ' . self::fechaLarga($i['fin']);
    }

    private static function cierre(array $i): string
    {
        $d = new \DateTimeImmutable($i['cierre_inscripcion'], new \DateTimeZone('UTC'));
        return $d->setTimezone(new \DateTimeZone('Europe/Madrid'))->format('d/m/Y, H:i') . ' h';
    }

    private static function euros(int $cent): string
    {
        return number_format($cent / 100, $cent % 100 ? 2 : 0, ',', '.') . ' €';
    }

    private static function cajaJugador(string $titulo, array $j, string $tono): string
    {
        return self::caja($titulo, [
            'Nombre' => Formato::nombreCompleto($j),
            'DNI' => (string) ($j['dni'] ?? ''),
            'Fecha de nacimiento' => $j['nacimiento'] ? date('d/m/Y', strtotime($j['nacimiento'])) : '',
            'Email' => $j['email'],
            'Teléfono' => $j['telefono'],
            'Licencia' => $j['licencia'],
        ], $tono);
    }

    /**
     * Bloques comunes de la inscripción. Con $para = '1' o '2' es el correo de ese jugador:
     * ve sus propios datos y, de su pareja, solo el nombre tal y como se escribió en el formulario
     * (nunca los datos de la ficha de otra persona). Con $para = null es el aviso a la Federación.
     */
    private static function resumenInscripcion(array $i, ?string $para = null): string
    {
        $nPagador = (int) $i['pagador_previsto'] === (int) $i['jugador1_id'] ? '1' : '2';
        if ($para === null) {
            $jugadores = self::cajaJugador('Datos del Jugador 1', $i['j1'], 'azul')
                . self::cajaJugador('Datos del Jugador 2', $i['j2'], 'lila');
            $paga = Formato::nombreCompleto($nPagador === '1' ? $i['j1'] : $i['j2']);
        } else {
            $otro = $para === '1' ? '2' : '1';
            $jugadores = self::cajaJugador('Tus datos', $i['j' . $para], 'azul')
                . self::caja('Tu pareja', ['Nombre' => Torneos::nombreEscrito($i, $otro)], 'lila');
            $paga = Torneos::nombreEscrito($i, $nPagador);
        }
        return $jugadores
            . self::caja('Datos de la inscripción', [
                'Torneo' => $i['torneo'],
                'Fechas' => ucfirst(self::fechas($i)),
                'Sede' => $i['sede'],
                'Categoría' => $i['categoria'],
                'Cuota por pareja' => self::euros((int) $i['precio_cent']),
                'Paga' => $paga,
            ], 'gris');
    }

    /**
     * Correo de cada jugador => qué jugador es ('1' o '2'). Si los dos comparten correo
     * (p. ej. una familia), se envía uno solo como jugador 1.
     */
    private static function destinatarios(array $i): array
    {
        $d = [(string) $i['j1']['email'] => '1'];
        $d[(string) $i['j2']['email']] ??= '2';
        return $d;
    }

    private static function revisa(): string
    {
        $buzon = self::e((string) Config::get('correo.responder_a', 'presidencia@fpadelceuta.com'));
        return self::p("Por favor, <strong>revisad atentamente los datos de ambos jugadores</strong>. Si detectáis cualquier error, escribidnos respondiendo a este correo o a <a href=\"mailto:{$buzon}\" style=\"color:#15558F\">{$buzon}</a> y lo corregiremos.");
    }

    /** Solicitud recibida (pendiente de pago): a los dos jugadores. */
    public static function inscripcionRecibida(int $id): void
    {
        $i = self::datosInscripcion($id);
        if (!$i) {
            return;
        }
        foreach (self::destinatarios($i) as $para => $n) {
            $cuerpo = self::p('Hola,')
                . self::p('Hemos recibido correctamente vuestra <strong>solicitud de inscripción</strong> al torneo <strong>' . self::e($i['torneo']) . '</strong>, que se celebrará <strong>' . self::e(self::fechas($i)) . '</strong>.')
                . self::caja('', '<strong>Importante:</strong> la inscripción no quedará confirmada hasta que se pague la cuota con tarjeta. Si el pago no se completó, podéis volver a hacer la inscripción en la web. Fecha límite de inscripción: <strong>' . self::e(self::cierre($i)) . '</strong>.', 'aviso')
                . self::revisa()
                . self::resumenInscripcion($i, $n)
                . self::boton('Volver a la inscripción', self::web('inscribirme/'));
            self::mandar($para, $i['torneo'] . ' (pendiente de pago)', 'Solicitud de inscripción recibida', $cuerpo);
        }
    }

    /** Pago autorizado e inscripción confirmada: a los dos jugadores y aviso a la Federación. */
    public static function inscripcionConfirmada(int $id): void
    {
        $i = self::datosInscripcion($id);
        if (!$i) {
            return;
        }
        $pago = $i['pago_id'] ? Db::uno('SELECT * FROM pagos WHERE id = ?', [$i['pago_id']]) : null;
        $cajaPago = $pago ? self::caja('Pago con tarjeta', [
            'Importe' => self::euros((int) $pago['importe_cent']),
            'Pedido' => (string) $pago['pedido'],
            'Autorización' => (string) $pago['autorizacion'],
        ], 'ok') : '';
        foreach (self::destinatarios($i) as $para => $n) {
            $cuerpo = self::p('Hola,')
                . self::p('Vuestra inscripción al torneo <strong>' . self::e($i['torneo']) . '</strong>, que se celebrará <strong>' . self::e(self::fechas($i)) . '</strong>, está <strong>confirmada</strong>. Hemos recibido el pago.')
                . $cajaPago
                . self::revisa()
                . self::resumenInscripcion($i, $n)
                . ($pago ? self::boton('Descargar justificante', Justificante::url((string) $pago['pedido'])) : '')
                . self::p('Puedes ver tus inscripciones cuando quieras en tu área de jugador: entra con este mismo correo, sin contraseña.')
                . self::boton('Ver mi área de jugador', self::web('acceso/'));
            self::mandar($para, $i['torneo'] . ' (inscripción confirmada)', 'Inscripción confirmada', $cuerpo);
        }
        $aviso = self::p('Nueva inscripción <strong>confirmada y pagada</strong> en <strong>' . self::e($i['torneo']) . '</strong>.')
            . $cajaPago . self::resumenInscripcion($i)
            . ($pago ? self::boton('Ver el justificante', Justificante::url((string) $pago['pedido'])) : '')
            . self::boton('Abrir el panel', Config::url('gestion') . '/admin/');
        foreach ((array) Config::get('correo.avisos_inscripcion', ['presidencia@fpadelceuta.com']) as $para) {
            self::mandar((string) $para, 'NUEVA INSCRIPCIÓN: ' . Formato::nombreCompleto($i['j1']) . ' / ' . Formato::nombreCompleto($i['j2']) . ' · ' . $i['torneo'], 'Nueva inscripción confirmada', $aviso);
        }
    }
}
