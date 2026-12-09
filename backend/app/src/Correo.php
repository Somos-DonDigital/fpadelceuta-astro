<?php
declare(strict_types=1);

namespace Fpc;

/** Envío por el MTA del hosting (Exim firma con DKIM y el SPF ya incluye el servidor). */
final class Correo
{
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
        $cuerpo = "--{$limite}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--{$limite}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--{$limite}--\r\n";

        if (Config::get('entorno') === 'desarrollo') {
            error_log("[correo] {$para} · {$asunto}\n{$texto}");
            return true;
        }
        return mail($para, mb_encode_mimeheader($asunto, 'UTF-8', 'Q'), $cuerpo, $cabeceras, '-f' . $de);
    }

    public static function enlaceAcceso(string $para, string $enlace, bool $admin): bool
    {
        $min = Config::ENLACE_MINUTOS;
        $zona = $admin ? 'el panel de administración' : 'tu área de jugador';
        $texto = "Hola:\n\nPara entrar en {$zona} de la Federación de Pádel de Ceuta, abre este enlace:\n\n{$enlace}\n\n"
            . "El enlace vale {$min} minutos y solo se puede usar una vez. Si no lo has pedido tú, ignora este correo.\n\n"
            . "Federación de Pádel de Ceuta\n";
        $e = htmlspecialchars($enlace, ENT_QUOTES);
        $html = <<<HTML
<!doctype html><html lang="es"><body style="margin:0;background:#EFF5FC;font-family:Arial,sans-serif;color:#0b1f3a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" width="100%" style="max-width:520px;background:#fff;border-radius:12px" cellpadding="0" cellspacing="0">
<tr><td style="background:#165599;color:#fff;padding:20px 28px;border-radius:12px 12px 0 0;font-size:18px;font-weight:bold">Federación de Pádel de Ceuta</td></tr>
<tr><td style="padding:28px">
<p style="margin:0 0 16px">Hola:</p>
<p style="margin:0 0 24px">Pulsa el botón para entrar en {$zona}.</p>
<p style="margin:0 0 24px"><a href="{$e}" style="display:inline-block;background:#DAF65D;color:#0b1f3a;text-decoration:none;font-weight:bold;padding:14px 24px;border-radius:8px">Entrar</a></p>
<p style="margin:0 0 8px;font-size:13px;color:#4a5b75">El enlace vale {$min} minutos y solo se puede usar una vez. Si no lo has pedido tú, ignora este correo.</p>
<p style="margin:0;font-size:12px;color:#4a5b75;word-break:break-all">{$e}</p>
</td></tr></table></td></tr></table></body></html>
HTML;
        return self::enviar($para, 'Tu enlace de acceso · Federación de Pádel de Ceuta', $texto, $html);
    }

    /** Mensaje del formulario de contacto. Responder al correo contesta directamente a quien escribió. */
    public static function contacto(string $para, array $d): bool
    {
        $filas = [
            'Nombre' => $d['nombre'],
            'Marca o empresa' => $d['empresa'],
            'Teléfono' => $d['telefono'],
            'Email' => $d['email'],
            'Mensaje' => $d['mensaje'],
        ];
        $texto = "Nuevo mensaje desde la página de contacto de fpadelceuta.com\n\n";
        $html = '';
        foreach ($filas as $k => $v) {
            $texto .= "{$k}: {$v}\n";
            $html .= '<tr><th align="left" valign="top" style="padding:8px 12px 8px 0;color:#165599;white-space:nowrap">'
                . htmlspecialchars($k, ENT_QUOTES) . '</th><td style="padding:8px 0">'
                . nl2br(htmlspecialchars($v, ENT_QUOTES)) . '</td></tr>';
        }
        $html = '<!doctype html><html lang="es"><body style="margin:0;background:#EFF5FC;font-family:Arial,sans-serif;color:#0b1f3a">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">'
            . '<table role="presentation" width="100%" style="max-width:600px;background:#fff" cellpadding="0" cellspacing="0">'
            . '<tr><td style="background:#165599;color:#fff;padding:20px 28px;font-size:18px;font-weight:bold">Nuevo mensaje desde la página de contacto</td></tr>'
            . '<tr><td style="padding:24px 28px"><table role="presentation" cellpadding="0" cellspacing="0">' . $html . '</table>'
            . '<p style="margin:24px 0 0;font-size:13px;color:#4a5b75">Responde a este correo para contestar directamente a ' . htmlspecialchars($d['nombre'], ENT_QUOTES) . '.</p>'
            . '</td></tr></table></td></tr></table></body></html>';
        return self::enviar($para, 'NUEVO MENSAJE RECIBIDO DESDE LA PÁGINA DE CONTACTO', $texto, $html, $d['email']);
    }

    /** Acuse de recibo para quien escribe desde el formulario de contacto, con copia de su mensaje. */
    public static function acuseContacto(array $d): bool
    {
        $nombre = $d['nombre'];
        $texto = "Hola {$nombre}:\n\nHemos recibido tu mensaje en la Federación de Pádel de Ceuta. "
            . "Nuestro equipo atenderá tu solicitud a la mayor brevedad posible.\n\n"
            . "Este es el mensaje que nos has enviado:\n\n{$d['mensaje']}\n\n"
            . "Si necesitas añadir algo, responde a este correo.\n\nFederación de Pádel de Ceuta\n";
        $n = htmlspecialchars($nombre, ENT_QUOTES);
        $m = nl2br(htmlspecialchars($d['mensaje'], ENT_QUOTES));
        $html = <<<HTML
<!doctype html><html lang="es"><body style="margin:0;background:#EFF5FC;font-family:Arial,sans-serif;color:#0b1f3a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" width="100%" style="max-width:560px;background:#fff" cellpadding="0" cellspacing="0">
<tr><td style="background:#165599;color:#fff;padding:20px 28px;font-size:18px;font-weight:bold">Federación de Pádel de Ceuta</td></tr>
<tr><td style="padding:28px">
<p style="margin:0 0 16px">Hola {$n}:</p>
<p style="margin:0 0 16px">Hemos recibido tu mensaje. Nuestro equipo atenderá tu solicitud a la mayor brevedad posible.</p>
<p style="margin:0 0 8px;font-size:13px;color:#4a5b75">Este es el mensaje que nos has enviado:</p>
<div style="margin:0 0 20px;padding:14px 16px;border-left:3px solid #165599;background:#EFF5FC">{$m}</div>
<p style="margin:0;font-size:13px;color:#4a5b75">Si necesitas añadir algo, responde a este correo.</p>
</td></tr></table></td></tr></table></body></html>
HTML;
        return self::enviar($d['email'], 'Hemos recibido tu mensaje · Federación de Pádel de Ceuta', $texto, $html);
    }
}
