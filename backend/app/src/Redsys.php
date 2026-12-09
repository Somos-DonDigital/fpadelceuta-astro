<?php
declare(strict_types=1);

namespace Fpc;

/**
 * TPV Virtual Redsys (Cyberpac) por redirección, firma HMAC_SHA256_V1.
 * La confirmación válida es la notificación online servidor a servidor.
 */
final class Redsys
{
    private const URL_PRUEBAS = 'https://sis-t.redsys.es:25443/sis/realizarPago';
    private const URL_REAL    = 'https://sis.redsys.es/sis/realizarPago';
    public const VERSION_FIRMA = 'HMAC_SHA256_V1';

    public static function entorno(): string
    {
        return Config::get('redsys.entorno') === 'real' ? 'real' : 'pruebas';
    }

    public static function url(): string
    {
        return self::entorno() === 'real' ? self::URL_REAL : self::URL_PRUEBAS;
    }

    /** Campos del formulario que el navegador envía a Redsys. */
    public static function formulario(string $pedido, int $importeCent, string $descripcion, string $titular): array
    {
        $base = rtrim((string) Config::get('url_sitio'), '/');
        $params = [
            'DS_MERCHANT_AMOUNT'             => (string) $importeCent,
            'DS_MERCHANT_ORDER'              => $pedido,
            'DS_MERCHANT_MERCHANTCODE'       => (string) Config::get('redsys.comercio'),
            'DS_MERCHANT_CURRENCY'           => (string) Config::get('redsys.moneda', '978'),
            'DS_MERCHANT_TRANSACTIONTYPE'    => '0',
            'DS_MERCHANT_TERMINAL'           => (string) Config::get('redsys.terminal', '1'),
            'DS_MERCHANT_MERCHANTURL'        => $base . '/api/redsys/notificacion',
            'DS_MERCHANT_URLOK'              => $base . '/jugador/pago/?r=ok&pedido=' . $pedido,
            'DS_MERCHANT_URLKO'              => $base . '/jugador/pago/?r=ko&pedido=' . $pedido,
            'DS_MERCHANT_PRODUCTDESCRIPTION' => mb_substr($descripcion, 0, 125),
            'DS_MERCHANT_TITULAR'            => mb_substr($titular, 0, 60),
            'DS_MERCHANT_MERCHANTNAME'       => (string) Config::get('redsys.nombre_comercio', ''),
            'DS_MERCHANT_CONSUMERLANGUAGE'   => '001',
        ];
        $mp = base64_encode(json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return [
            'url'                   => self::url(),
            'Ds_SignatureVersion'   => self::VERSION_FIRMA,
            'Ds_MerchantParameters' => $mp,
            'Ds_Signature'          => self::firmar($pedido, $mp),
        ];
    }

    public static function firmar(string $pedido, string $parametrosB64, ?string $claveB64 = null): string
    {
        $clave = base64_decode($claveB64 ?? (string) Config::get('redsys.clave'), true);
        if ($clave === false || $clave === '') {
            throw new \RuntimeException('Clave de Redsys no válida');
        }
        // Clave derivada: 3DES-CBC (IV a ceros) del número de pedido con relleno de ceros.
        $relleno = (int) ceil(strlen($pedido) / 8) * 8;
        $derivada = openssl_encrypt(str_pad($pedido, $relleno, "\0"), 'des-ede3-cbc', $clave, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 8));
        if ($derivada === false) {
            throw new \RuntimeException('No se pudo derivar la clave de Redsys');
        }
        return base64_encode(hash_hmac('sha256', $parametrosB64, $derivada, true));
    }

    /**
     * Valida una respuesta (notificación o retorno firmado) y devuelve sus parámetros.
     * @return array<string,string>|null null si la firma no es válida.
     */
    public static function validarRespuesta(string $version, string $parametrosB64, string $firma): ?array
    {
        if ($version !== self::VERSION_FIRMA || $parametrosB64 === '' || $firma === '') {
            return null;
        }
        $json = base64_decode(strtr($parametrosB64, '-_', '+/'), true);
        $datos = $json !== false ? json_decode($json, true) : null;
        if (!is_array($datos)) {
            return null;
        }
        $pedido = (string) ($datos['Ds_Order'] ?? $datos['DS_ORDER'] ?? '');
        if ($pedido === '') {
            return null;
        }
        $esperada = self::firmar($pedido, $parametrosB64);
        $recibida = strtr($firma, '-_', '+/');
        if (!hash_equals($esperada, $recibida)) {
            return null;
        }
        return array_map(static fn($v) => is_scalar($v) ? urldecode((string) $v) : '', $datos);
    }

    /** Ds_Response 0000-0099 = autorizada. */
    public static function autorizada(string $dsResponse): bool
    {
        return ctype_digit($dsResponse) && (int) $dsResponse <= 99;
    }
}
