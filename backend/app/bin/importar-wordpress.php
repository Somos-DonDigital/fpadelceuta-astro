<?php
declare(strict_types=1);

/**
 * Importa jugadores desde los envíos de formularios de Elementor guardados en la base
 * de datos de WordPress del mismo hosting. Los datos nunca salen del servidor.
 *
 * Uso: php importar-wordpress.php /ruta/a/wp-config.php [--simular]
 *
 * - Lee las credenciales de WordPress del propio wp-config.php (solo lectura).
 * - Recorre los envíos del más antiguo al más reciente: el dato más reciente gana.
 * - Saca a cada jugador de la pareja (jugador 1 y 2) y a los alumnos de campus.
 * - El DNI es la clave: si ya existe, se completa o actualiza.
 * - Descarta envíos en la papelera, pruebas y mensajes de contacto.
 * - Con --simular no guarda nada y solo muestra el recuento.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/bootstrap.php';

use Fpc\{Db, Formato};

$rutaWp = $argv[1] ?? '';
$simular = in_array('--simular', $argv, true);
if (!is_readable($rutaWp)) {
    fwrite(STDERR, "Uso: php importar-wordpress.php /ruta/a/wp-config.php [--simular]\n");
    exit(1);
}

// Extrae las constantes de conexión sin ejecutar wp-config.php.
$src = (string) file_get_contents($rutaWp);
$constante = static function (string $n) use ($src): string {
    return preg_match("/define\\(\\s*['\"]{$n}['\"]\\s*,\\s*(['\"])(.*?)\\1\\s*\\)/s", $src, $m) ? stripcslashes($m[2]) : '';
};
$prefijo = preg_match('/\$table_prefix\s*=\s*([\'"])(\w+)\1/', $src, $m) ? $m[2] : 'wp_';
$host = $constante('DB_HOST') ?: 'localhost';
$puerto = '';
if (str_contains($host, ':')) {
    [$host, $puerto] = explode(':', $host, 2);
}
$wp = new PDO(
    "mysql:host={$host}" . ($puerto !== '' ? ";port={$puerto}" : '') . ';dbname=' . $constante('DB_NAME') . ';charset=utf8mb4',
    $constante('DB_USER'),
    $constante('DB_PASSWORD'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
unset($src);

// Correspondencia de campos: formularios antiguos (ids de Elementor) y nuevos (claves con nombre).
$PERSONAS = [
    'j1' => [
        'nombre' => ['field_4046426', 'nombre_jugador1', 'nombre_jugador_1', 'nombre'],
        'apellidos' => ['field_387be09', 'apellidos_jugador1', 'apellidos_jugador_1', 'apellidos'],
        'dni' => ['field_bce24ed', 'dni_jugador1', 'dni_jugador_1', 'dni'],
        'nacimiento' => ['field_34ef8d7', 'nacimiento_jugador1', 'fecha_nacimiento_jugador1', 'fecha_nacimiento'],
        'email' => ['field_004ae24', 'email', 'email_jugador1', 'email_jugador_1', 'correo_jugador1'],
        'telefono' => ['field_374b3d7', 'telefono_jugador1', 'telefono_jugador_1', 'telefono'],
    ],
    'j2' => [
        'nombre' => ['field_519e5e0', 'nombre_jugador2', 'nombre_jugador_2'],
        'apellidos' => ['field_9610e87', 'apellidos_jugador2', 'apellidos_jugador_2'],
        'dni' => ['field_3f1ca3e', 'dni_jugador2', 'dni_jugador_2'],
        'nacimiento' => ['field_6b70a25', 'nacimiento_jugador2', 'fecha_nacimiento_jugador2'],
        'email' => ['field_26b8058', 'email_jugador2', 'email_jugador_2', 'correo_jugador2'],
        'telefono' => ['field_2e440bb', 'telefono_jugador2', 'telefono_jugador_2'],
    ],
    'alumno' => [
        'nombre' => ['nombre_alumno'],
        'apellidos' => ['apellidos_alumno'],
        'dni' => ['dni_alumno'],
        'nacimiento' => ['nacimiento_alumno', 'fecha_nacimiento_alumno'],
        'email' => ['email_alumno', 'email_padre', 'email'],
        'telefono' => ['telefono_alumno', 'telefono_padre', 'telefono'],
    ],
];
$BASURA = '/\b(test|prueba|dondigital|asdf|fsdf|qwer)\b/i';

$primero = static function (array $v, array $claves): string {
    foreach ($claves as $c) {
        if (isset($v[$c]) && trim((string) $v[$c]) !== '') {
            return trim((string) $v[$c]);
        }
    }
    return '';
};
$fecha = static function (string $t): ?string {
    $t = trim($t);
    if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $t, $m)) {
        $t = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $t : null;
};
$nombrePropio = static fn(string $t): string => mb_convert_case(mb_strtolower(preg_replace('/\s+/', ' ', $t) ?? $t), MB_CASE_TITLE, 'UTF-8');

$envios = $wp->query(
    "SELECT s.id, s.form_name FROM {$prefijo}e_submissions s WHERE s.status <> 'trash' ORDER BY s.created_at_gmt, s.id"
)->fetchAll();
$valores = $wp->prepare("SELECT `key`, `value` FROM {$prefijo}e_submissions_values WHERE submission_id = ?");

$res = ['envios' => count($envios), 'descartados' => 0, 'nuevos' => 0, 'actualizados' => 0, 'sin_dni_valido' => 0, 'sin_correo' => 0];
$vistos = [];
Db::pdo()->beginTransaction();
foreach ($envios as $envio) {
    $valores->execute([$envio['id']]);
    $v = array_column($valores->fetchAll(), 'value', 'key');
    if (preg_match('/contacto|federaci/i', (string) $envio['form_name']) && !isset($v['field_bce24ed']) && !isset($v['dni_jugador1'])) {
        $res['descartados']++;
        continue;
    }
    foreach ($PERSONAS as $mapa) {
        $p = [];
        foreach ($mapa as $campo => $claves) {
            $p[$campo] = $primero($v, $claves);
        }
        if ($p['nombre'] === '' && $p['dni'] === '') {
            continue;
        }
        if (preg_match($BASURA, $p['nombre'] . ' ' . $p['apellidos'] . ' ' . $p['email'])) {
            $res['descartados']++;
            continue;
        }
        $dni = Formato::dni($p['dni']);
        if (!Formato::dniValido($dni) || $p['nombre'] === '') {
            $res['sin_dni_valido']++;
            continue;
        }
        $email = Formato::email($p['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = '';
        }
        $datos = [
            'nombre' => mb_substr($nombrePropio($p['nombre']), 0, 80),
            'apellidos' => mb_substr($nombrePropio($p['apellidos']), 0, 120),
            'email' => $email,
            'telefono' => mb_substr(Formato::telefono($p['telefono']), 0, 25),
            'nacimiento' => $fecha($p['nacimiento']),
        ];
        $existe = Db::uno('SELECT id, email, telefono, nacimiento FROM jugadores WHERE dni = ?', [$dni]);
        if ($existe) {
            // Un dato vacío nunca borra uno que ya teníamos.
            Db::ejecutar(
                'UPDATE jugadores SET nombre = ?, apellidos = ?, email = ?, telefono = ?, nacimiento = ? WHERE id = ?',
                [
                    $datos['nombre'], $datos['apellidos'],
                    $datos['email'] ?: $existe['email'],
                    $datos['telefono'] ?: $existe['telefono'],
                    $datos['nacimiento'] ?? $existe['nacimiento'],
                    $existe['id'],
                ]
            );
            if (!isset($vistos[$dni])) {
                $res['actualizados']++;
            }
        } else {
            Db::ejecutar(
                'INSERT INTO jugadores (nombre, apellidos, dni, email, telefono, nacimiento) VALUES (?,?,?,?,?,?)',
                [$datos['nombre'], $datos['apellidos'], $dni, $datos['email'], $datos['telefono'], $datos['nacimiento']]
            );
            $res['nuevos']++;
        }
        $vistos[$dni] = true;
    }
}
$res['sin_correo'] = (int) Db::valor("SELECT COUNT(*) FROM jugadores WHERE email = ''");
$simular ? Db::pdo()->rollBack() : Db::pdo()->commit();

// Solo recuentos: nunca se imprime un dato personal.
echo ($simular ? '[SIMULACIÓN] ' : '')
    . "Envíos leídos: {$res['envios']} · Jugadores nuevos: {$res['nuevos']} · Actualizados: {$res['actualizados']}"
    . " · Descartados (pruebas/contacto): {$res['descartados']} · Sin DNI válido: {$res['sin_dni_valido']}"
    . " · Jugadores sin correo (no podrán usar el enlace mágico): {$res['sin_correo']}\n";
