<?php
declare(strict_types=1);

/**
 * Importa o actualiza jugadores desde un CSV (separado por ; o ,) con cabecera.
 * Columnas reconocidas: nombre, apellidos, dni, email, telefono, genero, nacimiento, licencia
 * Uso: php importar-jugadores.php ruta.csv [--simular]
 * El DNI es la clave: si ya existe, se actualizan sus datos.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/bootstrap.php';

use Fpc\{Db, Formato};

$ruta = $argv[1] ?? '';
$simular = in_array('--simular', $argv, true);
if (!is_readable($ruta)) {
    fwrite(STDERR, "No puedo leer {$ruta}\n");
    exit(1);
}
$f = fopen($ruta, 'r');
$primera = (string) fgets($f);
$sep = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';
rewind($f);
$cab = array_map(static fn($c) => Formato::slug(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c)), fgetcsv($f, null, $sep) ?: []);
$alias = ['correo' => 'email', 'e-mail' => 'email', 'movil' => 'telefono', 'telefono-movil' => 'telefono', 'nif' => 'dni', 'nie' => 'dni', 'dni-nie' => 'dni', 'sexo' => 'genero', 'fecha-nacimiento' => 'nacimiento', 'n-licencia' => 'licencia'];
$cab = array_map(static fn($c) => $alias[$c] ?? $c, $cab);

$nuevos = $actualizados = 0;
$errores = [];
$linea = 1;
Db::pdo()->beginTransaction();
while (($fila = fgetcsv($f, null, $sep)) !== false) {
    $linea++;
    if (count(array_filter($fila, static fn($v) => trim((string) $v) !== '')) === 0) {
        continue;
    }
    $d = array_combine($cab, array_pad(array_slice($fila, 0, count($cab)), count($cab), ''));
    $dni = Formato::dni($d['dni'] ?? '');
    $email = Formato::email($d['email'] ?? '');
    $nombre = trim($d['nombre'] ?? '');
    if (!Formato::dniValido($dni) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $nombre === '') {
        $errores[] = "línea {$linea}: DNI, correo o nombre no válido";
        continue;
    }
    $g = strtoupper(substr(trim($d['genero'] ?? ''), 0, 1));
    $nac = trim($d['nacimiento'] ?? '');
    if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $nac, $m)) {
        $nac = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    $v = [
        $nombre, trim($d['apellidos'] ?? ''), $email, trim($d['telefono'] ?? ''),
        in_array($g, ['M', 'F'], true) ? $g : ($g === 'H' ? 'M' : null),
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $nac) ? $nac : null,
        trim($d['licencia'] ?? ''),
    ];
    $existe = Db::valor('SELECT id FROM jugadores WHERE dni = ?', [$dni]);
    if ($existe) {
        Db::ejecutar('UPDATE jugadores SET nombre=?, apellidos=?, email=?, telefono=?, genero=?, nacimiento=?, licencia=? WHERE id=?', [...$v, $existe]);
        $actualizados++;
    } else {
        Db::ejecutar('INSERT INTO jugadores (nombre, apellidos, email, telefono, genero, nacimiento, licencia, dni) VALUES (?,?,?,?,?,?,?,?)', [...$v, $dni]);
        $nuevos++;
    }
}
$simular ? Db::pdo()->rollBack() : Db::pdo()->commit();
echo ($simular ? '[SIMULACIÓN] ' : '') . "Nuevos: {$nuevos} · Actualizados: {$actualizados} · Con errores: " . count($errores) . "\n";
foreach ($errores as $e) {
    echo "  - {$e}\n";
}
