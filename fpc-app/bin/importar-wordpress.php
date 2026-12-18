<?php
declare(strict_types=1);

/**
 * Importa jugadores e historial de inscripciones desde los envíos de formularios de Elementor
 * de la web antigua (WordPress). Los datos nunca salen del servidor.
 *
 * Uso: php importar-wordpress.php [--prefijo=tmp_wp_] [--simular]
 *
 * Lee las tablas {prefijo}e_submissions y {prefijo}e_submissions_values de la propia base de
 * datos de la plataforma (copiadas antes desde la BD de WordPress y borradas después).
 *
 * - Recorre los envíos del más antiguo al más reciente: el dato más reciente gana.
 * - Saca a cada jugador de la pareja y a los alumnos de campus.
 * - Sin duplicados: se busca primero por DNI; si no hay DNI válido, por correo + nombre y
 *   después por nombre y apellidos completos. Si una ficha sin DNI recibe luego un DNI válido,
 *   se completa esa misma ficha.
 * - Las personas sin DNI válido entran con revisar = 1 (el DNI escrito queda en la nota).
 * - Cada inscripción queda en historial_inscripciones (una fila por jugador y envío).
 * - Descarta envíos en la papelera, pruebas y mensajes de contacto.
 * - Se puede repetir: no duplica nada.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/bootstrap.php';

use Fpc\{Db, Formato};

$opc = getopt('', ['prefijo:', 'simular']);
$prefijo = preg_replace('/\W/', '', (string) ($opc['prefijo'] ?? 'tmp_wp_'));
$simular = isset($opc['simular']);

// Correspondencia de campos: formularios antiguos (ids de Elementor) y nuevos (claves con nombre).
$PERSONAS = [
    'j1' => [
        'nombre' => ['field_4046426', 'nombre_jugador1'],
        'apellidos' => ['field_387be09', 'apellidos_jugador1'],
        'dni' => ['field_bce24ed', 'dni_jugador1'],
        'nacimiento' => ['field_34ef8d7', 'fnacimiento_jugador1'],
        'email' => ['email_jugador1', 'field_004ae24', 'email'],
        'telefono' => ['field_374b3d7', 'ntelefono_jugador1'],
    ],
    'j2' => [
        'nombre' => ['field_519e5e0', 'nombre_jugador2'],
        'apellidos' => ['field_9610e87', 'apellidos_jugador2'],
        'dni' => ['field_3f1ca3e', 'dni_jugador2'],
        'nacimiento' => ['field_6b70a25', 'fnacimiento_jugador2'],
        'email' => ['email_jugador2', 'field_26b8058'],
        'telefono' => ['field_2e440bb', 'ntelefono_jugador2'],
    ],
    // Formulario con nombre completo en un solo campo.
    'p1' => ['completo' => ['field_273a677'], 'dni' => ['field_15ccd59']],
    'p2' => ['completo' => ['field_a7932d1'], 'dni' => ['field_736b373']],
    'alumno' => [
        'nombre' => ['nombre_alumno'],
        'apellidos' => ['apellidos_alumno'],
        'dni' => ['dni_alumno'],
        'nacimiento' => ['fnacimiento_alumno'],
        'email' => ['email_alumno', 'email_padre'],
        'telefono' => ['numero_alumno', 'numero_padres'],
    ],
];
$PAREJA = ['j1' => 'j2', 'j2' => 'j1', 'p1' => 'p2', 'p2' => 'p1'];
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
$nombrePropio = static fn(string $t): string => mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/', ' ', $t) ?? $t)), MB_CASE_TITLE, 'UTF-8');
// Clave para comparar nombres: sin tildes, mayúsculas ni espacios de más.
$clave = static function (string $t): string {
    $t = mb_strtolower(trim(preg_replace('/\s+/', ' ', $t) ?? $t));
    return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'à' => 'a', 'è' => 'e', 'ò' => 'o', 'ñ' => 'n', 'ç' => 'c']);
};
// Nombre del torneo: campo "torneo", o el título de la página del formulario, o el nombre del formulario.
$torneoDe = static function (array $envio, array $v) use ($nombrePropio): string {
    if (!empty($v['torneo'])) {
        return trim((string) $v['torneo']);
    }
    $t = trim(preg_replace('/\s*-\s*Federaci[oó]n de P[aá]del de Ceuta\s*$/iu', '', (string) $envio['referer_title']) ?? '');
    if ($t !== '' && !preg_match('/^(contacto|federaci[oó]n de p[aá]del de ceuta)$/iu', $t)) {
        return str_contains($t, ' ') ? $t : $nombrePropio(str_replace('-', ' ', $t));
    }
    $f = trim((string) $envio['form_name']);
    return $f !== '' && !preg_match('/contacto/i', $f) ? $f : 'Inscripción en la web antigua';
};

$pdo = Db::pdo();
$envios = $pdo->query(
    "SELECT id, form_name, referer_title, created_at_gmt FROM {$prefijo}e_submissions WHERE status <> 'trash' ORDER BY created_at_gmt, id"
)->fetchAll();
$valores = $pdo->prepare("SELECT `key`, `value` FROM {$prefijo}e_submissions_values WHERE submission_id = ?");

// Índices en memoria para no duplicar.
$porDni = [];
$porNombre = [];
$porCorreoNombre = [];
$indexar = static function (array $j) use (&$porDni, &$porNombre, &$porCorreoNombre, $clave): void {
    $id = (int) $j['id'];
    if (!empty($j['dni'])) {
        $porDni[$j['dni']] = $id;
    }
    $n = $clave($j['nombre'] . ' ' . $j['apellidos']);
    if ($j['apellidos'] !== '' || str_contains($n, ' ')) {
        $porNombre[$n][$id] = true;
    }
    if ($j['email'] !== '') {
        $porCorreoNombre[strtolower($j['email']) . '|' . $clave($j['nombre'])] = $id;
    }
};
foreach (Db::todos('SELECT id, nombre, apellidos, dni, email FROM jugadores') as $j) {
    $indexar($j);
}

$res = ['envios' => count($envios), 'descartados' => 0, 'nuevos' => 0, 'nuevos_revisar' => 0, 'completados' => 0, 'historial' => 0];
$vistos = [];
$pdo->beginTransaction();
foreach ($envios as $envio) {
    $valores->execute([$envio['id']]);
    $v = array_column($valores->fetchAll(), 'value', 'key');
    $torneo = $torneoDe($envio, $v);
    if (preg_match($BASURA, $torneo)) {
        $res['descartados']++;
        continue;
    }

    // 1) Personas del envío.
    $gente = [];
    foreach ($PERSONAS as $rol => $mapa) {
        $p = ['nombre' => '', 'apellidos' => '', 'dni' => '', 'nacimiento' => '', 'email' => '', 'telefono' => ''];
        foreach ($mapa as $campo => $claves) {
            $p[$campo] = $primero($v, $claves);
        }
        if (isset($p['completo'])) {
            $partes = explode(' ', trim(preg_replace('/\s+/', ' ', $p['completo']) ?? ''), 2);
            $p['nombre'] = $partes[0];
            $p['apellidos'] = $partes[1] ?? '';
            unset($p['completo']);
        }
        if ($p['nombre'] === '' && $p['dni'] === '') {
            continue;
        }
        if (preg_match($BASURA, $p['nombre'] . ' ' . $p['apellidos'] . ' ' . $p['email'])) {
            $res['descartados']++;
            continue;
        }
        if ($p['nombre'] === '') {
            continue;
        }
        $gente[$rol] = $p;
    }
    if (!$gente) {
        if (!isset($v['message']) || isset($v['dni_jugador1']) || isset($v['field_bce24ed'])) {
            $res['descartados']++;
        }
        continue; // mensaje de contacto
    }

    // 2) Alta o actualización sin duplicar.
    $ids = [];
    foreach ($gente as $rol => $p) {
        $dni = Formato::dni($p['dni']);
        $dniOk = Formato::dniValido($dni);
        $email = Formato::email($p['email']);
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
        $d = [
            'nombre' => mb_substr($nombrePropio($p['nombre']), 0, 80),
            'apellidos' => mb_substr($nombrePropio($p['apellidos']), 0, 120),
            'email' => $email,
            'telefono' => mb_substr(Formato::telefono($p['telefono']), 0, 25),
            'nacimiento' => $fecha($p['nacimiento']),
        ];
        $n = $clave($d['nombre'] . ' ' . $d['apellidos']);

        $id = null;
        if ($dniOk && isset($porDni[$dni])) {
            $id = $porDni[$dni];
        }
        if ($id === null && $email !== '' && isset($porCorreoNombre[strtolower($email) . '|' . $clave($d['nombre'])])) {
            $id = $porCorreoNombre[strtolower($email) . '|' . $clave($d['nombre'])];
        }
        if ($id === null && $d['apellidos'] !== '' && isset($porNombre[$n]) && count($porNombre[$n]) === 1) {
            $id = (int) array_key_first($porNombre[$n]);
        }
        // Si coincide por nombre/correo pero ya tiene OTRO DNI válido, es otra persona.
        if ($id !== null && $dniOk) {
            $suDni = (string) Db::valor('SELECT dni FROM jugadores WHERE id = ?', [$id]);
            if ($suDni !== '' && $suDni !== $dni) {
                $id = null;
            }
        }

        if ($id !== null) {
            $e = Db::uno('SELECT dni, email, telefono, nacimiento, revisar FROM jugadores WHERE id = ?', [$id]);
            $nuevoDni = $e['dni'] ?: ($dniOk ? $dni : null);
            $nuevoEmail = $d['email'] ?: $e['email'];
            $revisar = ($nuevoDni && $nuevoEmail) ? 0 : (int) $e['revisar'];
            if ($e['revisar'] && !$revisar) {
                $res['completados']++;
            }
            // Un dato vacío nunca borra uno que ya teníamos.
            Db::ejecutar(
                'UPDATE jugadores SET nombre = ?, apellidos = ?, dni = ?, email = ?, telefono = ?, nacimiento = ?, revisar = ?, nota_revision = IF(? = 0, \'\', nota_revision) WHERE id = ?',
                [$d['nombre'], $d['apellidos'], $nuevoDni, $nuevoEmail, $d['telefono'] ?: $e['telefono'], $d['nacimiento'] ?? $e['nacimiento'], $revisar, $revisar, $id]
            );
        } else {
            $revisar = ($dniOk && $d['email'] !== '') ? 0 : 1;
            $nota = !$dniOk
                ? mb_substr('Importado de la web antigua sin DNI válido' . ($p['dni'] !== '' ? ' (escrito: ' . $p['dni'] . ')' : '') . '.', 0, 200)
                : ($revisar ? 'Sin correo: no podrá entrar con el enlace de acceso.' : '');
            $id = Db::insertar(
                'INSERT INTO jugadores (nombre, apellidos, dni, email, telefono, nacimiento, revisar, nota_revision) VALUES (?,?,?,?,?,?,?,?)',
                [$d['nombre'], $d['apellidos'], $dniOk ? $dni : null, $d['email'], $d['telefono'], $d['nacimiento'], $revisar, $nota]
            );
            $res[$dniOk ? 'nuevos' : 'nuevos_revisar']++;
        }
        $indexar(['id' => $id, 'nombre' => $d['nombre'], 'apellidos' => $d['apellidos'], 'dni' => $dniOk ? $dni : '', 'email' => $d['email']]);
        $ids[$rol] = ['id' => $id, 'nombre' => trim($d['nombre'] . ' ' . $d['apellidos'])];
        $vistos[$id] = true;
    }

    // 3) Historial: una fila por jugador y envío.
    $categoria = mb_substr($primero($v, ['categoria', 'field_bae2afd']), 0, 120);
    foreach ($ids as $rol => $x) {
        $pareja = isset($PAREJA[$rol], $ids[$PAREJA[$rol]]) ? $ids[$PAREJA[$rol]]['nombre'] : '';
        $res['historial'] += Db::ejecutar(
            'INSERT IGNORE INTO historial_inscripciones (jugador_id, envio_origen, torneo, categoria, pareja, fecha) VALUES (?,?,?,?,?,?)',
            [$x['id'], (int) $envio['id'], mb_substr($torneo, 0, 200), $rol === 'alumno' ? 'Campus' : $categoria, mb_substr($pareja, 0, 200), $envio['created_at_gmt']]
        );
    }
}
$total = (int) Db::valor('SELECT COUNT(*) FROM jugadores');
$revisarTotal = (int) Db::valor('SELECT COUNT(*) FROM jugadores WHERE revisar = 1');
$hist = (int) Db::valor('SELECT COUNT(*) FROM historial_inscripciones');
$simular ? $pdo->rollBack() : $pdo->commit();

// Solo recuentos: nunca se imprime un dato personal.
echo ($simular ? '[SIMULACIÓN] ' : '')
    . "Envíos leídos: {$res['envios']} · Descartados (pruebas/contacto): {$res['descartados']}"
    . " · Jugadores nuevos con DNI: {$res['nuevos']} · Nuevos sin DNI válido (para revisar): {$res['nuevos_revisar']}"
    . " · Fichas completadas: {$res['completados']} · Filas de historial nuevas: {$res['historial']}"
    . " · Total jugadores: {$total} (para revisar: {$revisarTotal}) · Total historial: {$hist}\n";
