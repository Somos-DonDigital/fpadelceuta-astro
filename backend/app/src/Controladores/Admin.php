<?php
declare(strict_types=1);

namespace Fpc\Controladores;

use Fpc\{Auditoria, Db, ErrorHttp, Federacion, Formato, Guardia, LicenciasFep, Peticion, Respuesta, Torneos};

final class Admin
{
    // ── Resumen e ingresos ──────────────────────────────────────────────

    public static function resumen(Peticion $p): never
    {
        Guardia::admin();
        $total = (int) Db::valor("SELECT COALESCE(SUM(importe_cent), 0) FROM pagos WHERE estado = 'autorizado' AND entorno = 'real'");
        $pruebas = (int) Db::valor("SELECT COALESCE(SUM(importe_cent), 0) FROM pagos WHERE estado = 'autorizado' AND entorno = 'pruebas'");
        $anio = (int) Db::valor("SELECT COALESCE(SUM(importe_cent), 0) FROM pagos WHERE estado = 'autorizado' AND entorno = 'real' AND resuelto_en >= MAKEDATE(YEAR(UTC_TIMESTAMP()), 1)");
        $mes = (int) Db::valor("SELECT COALESCE(SUM(importe_cent), 0) FROM pagos WHERE estado = 'autorizado' AND entorno = 'real' AND resuelto_en >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')");
        $porTorneo = Db::todos("
            SELECT t.id, t.nombre, t.inicio, t.estado,
                   COALESCE(SUM(CASE WHEN p.estado = 'autorizado' AND p.entorno = 'real' THEN p.importe_cent END), 0) AS ingresado_cent,
                   COUNT(DISTINCT CASE WHEN i.estado = 'confirmada' THEN i.id END) AS parejas,
                   COUNT(DISTINCT CASE WHEN i.estado = 'pendiente' THEN i.id END) AS pendientes
            FROM torneos t
            LEFT JOIN inscripciones i ON i.torneo_id = t.id
            LEFT JOIN pagos p ON p.inscripcion_id = i.id
            GROUP BY t.id ORDER BY t.inicio DESC");
        $porMes = Db::todos("
            SELECT DATE_FORMAT(resuelto_en, '%Y-%m') AS mes, SUM(importe_cent) AS ingresado_cent, COUNT(*) AS pagos
            FROM pagos WHERE estado = 'autorizado' AND entorno = 'real' AND resuelto_en >= UTC_TIMESTAMP() - INTERVAL 12 MONTH
            GROUP BY mes ORDER BY mes");

        Respuesta::json([
            'total_cent'    => $total,
            'anio_cent'     => $anio,
            'mes_cent'      => $mes,
            'pruebas_cent'  => $pruebas,
            'jugadores'     => (int) Db::valor('SELECT COUNT(*) FROM jugadores WHERE activo = 1'),
            'parejas'       => (int) Db::valor("SELECT COUNT(*) FROM inscripciones WHERE estado = 'confirmada'"),
            'pendientes'    => (int) Db::valor("SELECT COUNT(*) FROM inscripciones WHERE estado = 'pendiente'"),
            'fallidos'      => (int) Db::valor("SELECT COUNT(*) FROM pagos WHERE estado IN ('denegado','cancelado')"),
            'por_torneo'    => array_map(static fn($r) => [
                'id' => (int) $r['id'], 'nombre' => $r['nombre'], 'inicio' => $r['inicio'], 'estado' => $r['estado'],
                'ingresado_cent' => (int) $r['ingresado_cent'], 'parejas' => (int) $r['parejas'], 'pendientes' => (int) $r['pendientes'],
            ], $porTorneo),
            'por_mes'       => array_map(static fn($r) => [
                'mes' => $r['mes'], 'ingresado_cent' => (int) $r['ingresado_cent'], 'pagos' => (int) $r['pagos'],
            ], $porMes),
        ]);
    }

    // ── Buscador en tiempo real ─────────────────────────────────────────

    public static function buscar(Peticion $p): never
    {
        Guardia::admin();
        $q = $p->query('q', 80);
        if (mb_strlen($q) < 2) {
            Respuesta::json(['jugadores' => [], 'torneos' => [], 'historico' => []]);
        }
        $palabras = array_slice(preg_split('/\s+/', $q) ?: [], 0, 4);
        $dni = Formato::dni($q);
        $tel = Formato::telefono($q);

        // Cada palabra debe aparecer en nombre, apellidos, email, DNI o teléfono.
        $cond = [];
        $args = [];
        foreach ($palabras as $w) {
            $l = '%' . Db::like($w) . '%';
            $cond[] = '(j.nombre LIKE ? OR j.apellidos LIKE ? OR j.email LIKE ? OR j.licencia LIKE ?)';
            array_push($args, $l, $l, $l, $l);
        }
        $extra = [];
        if (strlen($dni) >= 3) {
            $extra[] = 'j.dni LIKE ?';
            $args[] = Db::like($dni) . '%';
        }
        if (strlen($tel) >= 4) {
            $extra[] = "REPLACE(REPLACE(j.telefono, ' ', ''), '-', '') LIKE ?";
            $args[] = '%' . Db::like($tel) . '%';
        }
        $where = '(' . implode(' AND ', $cond) . ')' . ($extra ? ' OR ' . implode(' OR ', $extra) : '');
        $jugadores = Db::todos("
            SELECT j.id, j.nombre, j.apellidos, j.dni, j.email, j.telefono, j.licencia, j.activo
            FROM jugadores j WHERE {$where}
            ORDER BY j.activo DESC, j.nombre, j.apellidos LIMIT 12", $args);

        $tc = [];
        $ta = [];
        foreach ($palabras as $w) {
            $tc[] = '(nombre LIKE ? OR sede LIKE ?)';
            $l = '%' . Db::like($w) . '%';
            array_push($ta, $l, $l);
        }
        $torneos = Db::todos('SELECT id, nombre, inicio, fin, estado FROM torneos WHERE ' . implode(' AND ', $tc) . ' ORDER BY inicio DESC LIMIT 6', $ta);

        $hc = [];
        $ha = [];
        foreach ($palabras as $w) {
            $hc[] = 'torneo LIKE ?';
            $ha[] = '%' . Db::like($w) . '%';
        }
        $historico = Db::todos('SELECT torneo AS nombre, COUNT(DISTINCT envio_origen) AS parejas, MAX(fecha) AS fecha FROM historial_inscripciones WHERE '
            . implode(' AND ', $hc) . ' GROUP BY torneo ORDER BY MAX(fecha) DESC LIMIT 6', $ha);

        Respuesta::json([
            'jugadores' => array_map(static fn($j) => array_merge($j, ['id' => (int) $j['id'], 'activo' => (bool) $j['activo']]), $jugadores),
            'torneos'   => array_map(static fn($t) => array_merge($t, ['id' => (int) $t['id']]), $torneos),
            'historico' => array_map(static fn($t) => ['nombre' => $t['nombre'], 'parejas' => (int) $t['parejas'], 'fecha' => Formato::fechaIso($t['fecha'])], $historico),
        ]);
    }

    // ── Jugadores ───────────────────────────────────────────────────────

    /** Listado completo con buscador, filtro y páginas de 50. */
    public static function jugadores(Peticion $p): never
    {
        Guardia::admin();
        $q = $p->query('q', 80);
        $filtro = $p->query('filtro', 20);
        $porPagina = 50;
        $pagina = max(1, (int) $p->query('pagina', 6));

        $cond = [];
        $args = [];
        foreach (array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 4) as $w) {
            $l = '%' . Db::like($w) . '%';
            $t = '%' . Db::like(Formato::telefono($w) ?: $w) . '%';
            $cond[] = "(j.nombre LIKE ? OR j.apellidos LIKE ? OR j.email LIKE ? OR j.dni LIKE ? OR j.licencia LIKE ? OR REPLACE(REPLACE(j.telefono, ' ', ''), '-', '') LIKE ?)";
            array_push($args, $l, $l, $l, '%' . Db::like(Formato::dni($w) ?: $w) . '%', $l, $t);
        }
        $cond[] = match ($filtro) {
            'revisar'    => 'j.revisar = 1',
            'sin_correo' => "j.email = ''",
            'inactivos'  => 'j.activo = 0',
            'federado', 'no_federado', 'sin_confirmar' => Federacion::sql() . " = '{$filtro}'",
            default      => '1 = 1',
        };
        $where = implode(' AND ', $cond);
        $total = (int) Db::valor("SELECT COUNT(*) FROM jugadores j WHERE {$where}", $args);
        $desde = ($pagina - 1) * $porPagina;
        $filas = Db::todos("
            SELECT j.id, j.nombre, j.apellidos, j.dni, j.email, j.telefono, j.licencia, j.activo, j.revisar, " . Federacion::sql() . " AS federacion,
                   (SELECT COUNT(*) FROM historial_inscripciones h WHERE h.jugador_id = j.id)
                 + (SELECT COUNT(*) FROM inscripciones i WHERE (i.jugador1_id = j.id OR i.jugador2_id = j.id) AND i.estado <> 'cancelada') AS inscripciones
            FROM jugadores j WHERE {$where}
            ORDER BY j.nombre, j.apellidos, j.id LIMIT {$porPagina} OFFSET {$desde}", $args);

        Respuesta::json([
            'total'      => $total,
            'pagina'     => $pagina,
            'por_pagina' => $porPagina,
            'recuento'   => [
                'todos'      => (int) Db::valor('SELECT COUNT(*) FROM jugadores'),
                'revisar'    => (int) Db::valor('SELECT COUNT(*) FROM jugadores WHERE revisar = 1'),
                'sin_correo' => (int) Db::valor("SELECT COUNT(*) FROM jugadores WHERE email = ''"),
                'inactivos'  => (int) Db::valor('SELECT COUNT(*) FROM jugadores WHERE activo = 0'),
            ] + array_map('intval', array_column(Db::todos('SELECT ' . Federacion::sql() . ' AS e, COUNT(*) AS n FROM jugadores j GROUP BY e'), 'n', 'e')) + array_fill_keys(Federacion::ESTADOS, 0),
            'jugadores'  => array_map(static fn($j) => array_merge($j, [
                'id' => (int) $j['id'], 'dni' => (string) ($j['dni'] ?? ''), 'activo' => (bool) $j['activo'],
                'revisar' => (bool) $j['revisar'], 'inscripciones' => (int) $j['inscripciones'],
            ]), $filas),
        ]);
    }

    public static function jugador(Peticion $p): never
    {
        Guardia::admin();
        $id = (int) $p->params['id'];
        $j = Db::uno('SELECT j.*, ' . Federacion::sql() . ' AS estado_federacion FROM jugadores j WHERE j.id = ?', [$id]) ?? throw new ErrorHttp(404, 'Jugador no encontrado.');
        $j['motivo_federacion'] = Federacion::motivo($j['estado_federacion'], $j['federacion'], (string) $j['licencia']);
        $ins = Db::todos(Torneos::SQL_INSCRIPCIONES . ' WHERE i.jugador1_id = ? OR i.jugador2_id = ? ORDER BY t.inicio DESC', [$id, $id]);
        $pagos = Db::todos("
            SELECT p.pedido, p.importe_cent, p.estado, p.ds_response, p.autorizacion, p.entorno, p.creado_en, p.resuelto_en, t.nombre AS torneo
            FROM pagos p JOIN inscripciones i ON i.id = p.inscripcion_id JOIN torneos t ON t.id = i.torneo_id
            WHERE p.pagador_id = ? ORDER BY p.creado_en DESC", [$id]);
        $historial = Db::todos('SELECT torneo, categoria, pareja, fecha FROM historial_inscripciones WHERE jugador_id = ? ORDER BY fecha DESC, id DESC', [$id]);
        $j['id'] = (int) $j['id'];
        $j['dni'] = (string) ($j['dni'] ?? '');
        $j['activo'] = (bool) $j['activo'];
        $j['revisar'] = (bool) $j['revisar'];
        Respuesta::json([
            'jugador'       => $j,
            'historial'     => array_map(static fn($x) => array_merge($x, ['fecha' => Formato::fechaIso($x['fecha'])]), $historial),
            'inscripciones' => array_map(static fn($i) => Torneos::inscripcionDe($i, $id), $ins),
            'pagos'         => array_map(static fn($x) => array_merge($x, ['importe_cent' => (int) $x['importe_cent'], 'creado_en' => Formato::fechaIso($x['creado_en']), 'resuelto_en' => Formato::fechaIso($x['resuelto_en'])]), $pagos),
        ]);
    }

    public static function guardarJugador(Peticion $p): never
    {
        $s = Guardia::admin();
        $id = isset($p->params['id']) ? (int) $p->params['id'] : 0;
        $d = [
            'nombre'     => $p->texto('nombre', 80),
            'apellidos'  => $p->texto('apellidos', 120),
            'dni'        => Formato::dni($p->texto('dni', 16)),
            'email'      => Formato::email($p->texto('email', 190)),
            'telefono'   => $p->texto('telefono', 25),
            'genero'     => in_array($p->texto('genero', 1), ['M', 'F', 'X'], true) ? $p->texto('genero', 1) : null,
            'nacimiento' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $p->texto('nacimiento', 10)) ? $p->texto('nacimiento', 10) : null,
            'licencia'   => $p->texto('licencia', 30),
            'activo'     => ($p->cuerpo()['activo'] ?? true) ? 1 : 0,
        ];
        $federacion = in_array($p->texto('federacion', 12), ['federado', 'no_federado'], true) ? $p->texto('federacion', 12) : 'auto';
        // DNI y correo pueden quedar vacíos solo en fichas por revisar (importadas de la web antigua).
        $actual = $id ? (Db::uno('SELECT revisar FROM jugadores WHERE id = ?', [$id]) ?? throw new ErrorHttp(404, 'Jugador no encontrado.')) : null;
        $completa = Formato::dniValido($d['dni']) && filter_var($d['email'], FILTER_VALIDATE_EMAIL);
        if ($d['nombre'] === ''
            || ($d['dni'] !== '' && !Formato::dniValido($d['dni']))
            || ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL))
            || (!$completa && !($actual['revisar'] ?? false))) {
            throw new ErrorHttp(422, 'Revisa nombre, DNI/NIE y correo.');
        }
        if ($d['dni'] !== '') {
            $dup = Db::valor('SELECT id FROM jugadores WHERE dni = ? AND id <> ?', [$d['dni'], $id]);
            if ($dup) {
                throw new ErrorHttp(409, 'Ya existe otro jugador con ese DNI.');
            }
        }
        $d['dni'] = $d['dni'] !== '' ? $d['dni'] : null;
        $d['revisar'] = $completa ? 0 : 1;
        if ($id) {
            Db::ejecutar('UPDATE jugadores SET nombre=?, apellidos=?, dni=?, email=?, telefono=?, genero=?, nacimiento=?, licencia=?, activo=?, revisar=?, federacion=? WHERE id=?', [...array_values($d), $federacion, $id]);
            // Si cambia el correo, se cierran sus sesiones abiertas.
            Db::ejecutar('DELETE FROM sesiones WHERE jugador_id = ? AND email <> ?', [$id, $d['email']]);
        } else {
            $id = Db::insertar('INSERT INTO jugadores (nombre, apellidos, dni, email, telefono, genero, nacimiento, licencia, activo, revisar, federacion) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...array_values($d), $federacion]);
        }
        Auditoria::anotar($s->email, 'guardar_jugador', ['id' => $id]);
        Respuesta::json(['id' => $id]);
    }

    /**
     * Rellena licencias vacías con las del ranking público de la FEP en Ceuta.
     * Solo cuando el nombre completo coincide exactamente con UNA ficha y UNA licencia
     * (los homónimos se dejan para revisar a mano). Sin "aplicar" solo simula.
     */
    public static function licenciasFep(Peticion $p): never
    {
        $s = Guardia::admin();
        $aplicar = (bool) ($p->cuerpo()['aplicar'] ?? false);
        $fep = LicenciasFep::obtener();
        $porNombre = [];
        foreach ($fep as $lic => $nombre) {
            $porNombre[LicenciasFep::normalizar($nombre)][] = (string) $lic;
        }
        $fichas = Db::todos('SELECT id, nombre, apellidos, licencia FROM jugadores');
        $usadas = array_flip(array_filter(array_map(static fn($f) => (string) $f['licencia'], $fichas)));
        $fichasPorNombre = [];
        foreach ($fichas as $f) {
            $fichasPorNombre[LicenciasFep::normalizar($f['nombre'] . ' ' . $f['apellidos'])][] = $f;
        }
        $nuevas = [];
        $ambiguas = 0;
        $yaTenian = 0;
        foreach ($porNombre as $nombre => $lics) {
            $fs = $fichasPorNombre[$nombre] ?? [];
            if (!$fs) {
                continue;
            }
            if (count($lics) !== 1 || count($fs) !== 1) {
                $ambiguas++;
                continue;
            }
            $f = $fs[0];
            if ((string) $f['licencia'] !== '') {
                $yaTenian++;
                continue;
            }
            if (isset($usadas[$lics[0]])) {
                $ambiguas++;
                continue;
            }
            $nuevas[] = ['id' => (int) $f['id'], 'nombre' => trim($f['nombre'] . ' ' . $f['apellidos']), 'licencia' => $lics[0]];
        }
        if ($aplicar) {
            foreach ($nuevas as $n) {
                Db::ejecutar("UPDATE jugadores SET licencia = ? WHERE id = ? AND (licencia IS NULL OR licencia = '')", [$n['licencia'], $n['id']]);
            }
            Auditoria::anotar($s->email, 'licencias_fep', ['asignadas' => count($nuevas)]);
        }
        Respuesta::json([
            'en_ranking' => count($fep), 'nuevas' => $nuevas, 'ambiguas' => $ambiguas, 'ya_tenian' => $yaTenian,
            'sin_ficha' => count($fep) - count($nuevas) - $ambiguas - $yaTenian, 'aplicado' => $aplicar,
        ]);
    }

    // ── Torneos ─────────────────────────────────────────────────────────

    /**
     * Todos los torneos: los de la web nueva (con parejas y jugadores) y los
     * históricos de la web anterior (agrupados por nombre en historial_inscripciones).
     */
    public static function listaTorneos(Peticion $p): never
    {
        Guardia::admin();
        $nuevos = Db::todos("
            SELECT t.id, t.nombre, t.inicio, t.fin, t.estado, t.sede,
                   COUNT(DISTINCT CASE WHEN i.estado = 'confirmada' THEN i.id END) AS parejas,
                   COUNT(DISTINCT CASE WHEN i.estado = 'pendiente' THEN i.id END) AS pendientes
            FROM torneos t LEFT JOIN inscripciones i ON i.torneo_id = t.id
            GROUP BY t.id ORDER BY t.inicio DESC");
        $hist = Db::todos("
            SELECT torneo, COUNT(DISTINCT envio_origen) AS parejas, COUNT(DISTINCT jugador_id) AS jugadores,
                   MIN(fecha) AS desde, MAX(fecha) AS hasta,
                   GROUP_CONCAT(DISTINCT NULLIF(categoria, '') ORDER BY categoria SEPARATOR '|') AS categorias
            FROM historial_inscripciones GROUP BY torneo ORDER BY MAX(fecha) DESC, torneo");
        Respuesta::json([
            'torneos' => array_map(static fn($r) => [
                'id' => (int) $r['id'], 'nombre' => $r['nombre'], 'inicio' => $r['inicio'], 'fin' => $r['fin'], 'estado' => $r['estado'],
                'sede' => $r['sede'], 'parejas' => (int) $r['parejas'], 'pendientes' => (int) $r['pendientes'], 'jugadores' => 2 * (int) $r['parejas'],
            ], $nuevos),
            'historico' => array_map(static fn($r) => [
                'nombre' => $r['torneo'], 'parejas' => (int) $r['parejas'], 'jugadores' => (int) $r['jugadores'],
                'desde' => Formato::fechaIso($r['desde']), 'hasta' => Formato::fechaIso($r['hasta']),
                'categorias' => $r['categorias'] ? explode('|', $r['categorias']) : [],
            ], $hist),
        ]);
    }

    /** Participantes de un torneo histórico (por nombre), agrupados por inscripción original. */
    public static function torneoHistorico(Peticion $p): never
    {
        Guardia::admin();
        $nombre = $p->query('t', 200);
        $filas = Db::todos("
            SELECT h.envio_origen, h.categoria, h.pareja, h.fecha, j.id, j.nombre, j.apellidos, j.licencia
            FROM historial_inscripciones h JOIN jugadores j ON j.id = h.jugador_id
            WHERE h.torneo = ? ORDER BY h.categoria, h.fecha, h.envio_origen, h.id", [$nombre]);
        if (!$filas) {
            throw new ErrorHttp(404, 'No hay participantes guardados de ese torneo.');
        }
        $parejas = [];
        foreach ($filas as $f) {
            $k = (string) $f['envio_origen'];
            $parejas[$k] ??= ['categoria' => $f['categoria'], 'fecha' => Formato::fechaIso($f['fecha']), 'jugadores' => [], 'escritos' => []];
            $parejas[$k]['jugadores'][] = ['id' => (int) $f['id'], 'nombre' => trim($f['nombre'] . ' ' . $f['apellidos']), 'licencia' => $f['licencia']];
            if ($f['pareja'] !== '') {
                $parejas[$k]['escritos'][] = $f['pareja'];
            }
        }
        $jugadores = count(array_unique(array_column($filas, 'id')));
        Respuesta::json(['nombre' => $nombre, 'parejas' => array_values($parejas), 'total_parejas' => count($parejas), 'total_jugadores' => $jugadores]);
    }

    /**
     * Imagen o cartel del torneo. Llega ya reducida desde el navegador (data URL en JSON);
     * aquí se vuelve a decodificar con GD (descarta cualquier contenido que no sea imagen),
     * se limita a 1600 px y se guarda como WebP en /media/torneos/ de la web pública.
     * Con imagen vacía se quita.
     */
    public static function imagenTorneo(Peticion $p): never
    {
        $s = Guardia::admin();
        $id = (int) $p->params['id'];
        $t = Db::uno('SELECT id, slug, imagen FROM torneos WHERE id = ?', [$id]) ?? throw new ErrorHttp(404, 'Torneo no encontrado.');
        $dato = (string) ($p->cuerpo()['imagen'] ?? '');
        $raiz = dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), 2);
        $carpeta = $raiz . '/media/torneos';
        $nueva = '';
        if ($dato !== '') {
            if (!preg_match('#^data:image/(webp|jpeg|png);base64,([A-Za-z0-9+/=]+)$#', $dato, $m)) {
                throw new ErrorHttp(422, 'La imagen debe ser JPG, PNG o WebP.');
            }
            $bin = base64_decode($m[2], true);
            $img = $bin !== false && strlen($bin) <= 900_000 ? @imagecreatefromstring($bin) : false;
            if (!$img) {
                throw new ErrorHttp(422, 'No se ha podido leer la imagen. Prueba con otra o más pequeña.');
            }
            [$w, $h] = [imagesx($img), imagesy($img)];
            if ($w < 400 || $h < 200) {
                throw new ErrorHttp(422, 'La imagen es demasiado pequeña: usa una de al menos 1200 px de ancho.');
            }
            $escala = min(1, 1600 / $w);
            if ($escala < 1) {
                $img = imagescale($img, (int) round($w * $escala), (int) round($h * $escala), IMG_BICUBIC) ?: $img;
            }
            if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
                throw new ErrorHttp(500, 'No se ha podido preparar la carpeta de imágenes.');
            }
            $base = Formato::slug((string) $t['slug']) ?: 'torneo-' . $id;
            [$ext, $guardar] = self::codificador();
            $nombre = $base . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!$guardar($img, $carpeta . '/' . $nombre)) {
                throw new ErrorHttp(500, 'No se ha podido guardar la imagen.');
            }
            $nueva = 'media/torneos/' . $nombre;
        }
        // Borra la anterior (solo si es nuestra, dentro de media/torneos).
        $vieja = (string) $t['imagen'];
        if ($vieja !== '' && preg_match('#^media/torneos/[a-z0-9-]+\.(webp|jpg)$#', $vieja) && is_file($raiz . '/' . $vieja)) {
            @unlink($raiz . '/' . $vieja);
        }
        Db::ejecutar('UPDATE torneos SET imagen = ? WHERE id = ?', [$nueva, $id]);
        Auditoria::anotar($s->email, 'imagen_torneo', ['id' => $id, 'imagen' => $nueva]);
        Respuesta::json(['imagen' => $nueva]);
    }

    /**
     * Formato de guardado de las imágenes subidas: AVIF siempre que el servidor pueda
     * (GD con AVIF o Imagick con AVIF); si no, WebP como respaldo.
     * @return array{string, callable(\GdImage, string): bool}
     */
    private static function codificador(): array
    {
        if (function_exists('imageavif')) {
            $prueba = imagecreatetruecolor(8, 8);
            ob_start();
            $ok = @imageavif($prueba, null, 60, 6);
            ob_end_clean();
            if ($ok) {
                return ['avif', static fn(\GdImage $i, string $r) => imageavif($i, $r, 60, 6)];
            }
        }
        if (class_exists(\Imagick::class) && in_array('AVIF', \Imagick::queryFormats('AVIF'), true)) {
            return ['avif', static function (\GdImage $i, string $r): bool {
                ob_start();
                imagepng($i);
                $png = (string) ob_get_clean();
                $im = new \Imagick();
                $im->readImageBlob($png);
                $im->setImageFormat('avif');
                $im->setImageCompressionQuality(60);
                return $im->writeImage($r);
            }];
        }
        return ['webp', static fn(\GdImage $i, string $r) => imagewebp($i, $r, 82)];
    }

    /** Qué formato usará el servidor para las imágenes subidas. */
    public static function diagnostico(Peticion $p): never
    {
        Guardia::admin();
        Respuesta::json([
            'formato_imagenes' => self::codificador()[0],
            'php'              => PHP_VERSION,
            // Solo el modo del TPV y si hay datos puestos; nunca la clave.
            'tpv_entorno'      => \Fpc\Redsys::entorno(),
            'tpv_configurado'  => (string) \Fpc\Config::get('redsys.comercio') !== '' && (string) \Fpc\Config::get('redsys.clave') !== '',
        ]);
    }

    public static function torneos(Peticion $p): never
    {
        Guardia::admin();
        Respuesta::json(array_map([Torneos::class, 'publico'], Db::todos('SELECT * FROM torneos ORDER BY inicio DESC')));
    }

    public static function torneo(Peticion $p): never
    {
        Guardia::admin();
        $id = (int) $p->params['id'];
        $t = Db::uno('SELECT * FROM torneos WHERE id = ?', [$id]) ?? throw new ErrorHttp(404, 'Torneo no encontrado.');
        $ins = Db::todos(Torneos::SQL_INSCRIPCIONES . ' WHERE i.torneo_id = ? ORDER BY i.creado_en DESC, i.id DESC', [$id]);
        $pagos = Db::todos("
            SELECT p.pedido, p.importe_cent, p.estado, p.ds_response, p.autorizacion, p.entorno, p.creado_en, p.resuelto_en,
                   CONCAT(j.nombre, ' ', j.apellidos) AS pagador, i.categoria
            FROM pagos p JOIN inscripciones i ON i.id = p.inscripcion_id JOIN jugadores j ON j.id = p.pagador_id
            WHERE i.torneo_id = ? AND p.estado <> 'iniciado' ORDER BY p.creado_en DESC", [$id]);
        Respuesta::json([
            'torneo' => Torneos::publico($t),
            'inscripciones' => array_map(static fn($i) => [
                'id' => (int) $i['id'], 'categoria' => $i['categoria'], 'estado' => $i['estado'],
                'jugador1' => ['id' => (int) $i['jugador1_id'], 'nombre' => $i['nombre1']],
                'jugador2' => ['id' => (int) $i['jugador2_id'], 'nombre' => $i['nombre2']],
                'creado_en' => Formato::fechaIso($i['creado_en']), 'confirmada_en' => Formato::fechaIso($i['confirmada_en']),
                'resultado' => $i['resultado'],
                'justificante' => $i['estado'] === 'confirmada' && $i['pedido_pago'] ? \Fpc\Justificante::url((string) $i['pedido_pago']) : null,
            ], $ins),
            'pagos' => array_map(static fn($x) => array_merge($x, [
                'importe_cent' => (int) $x['importe_cent'], 'creado_en' => Formato::fechaIso($x['creado_en']), 'resuelto_en' => Formato::fechaIso($x['resuelto_en']),
                'justificante' => $x['estado'] === 'autorizado' ? \Fpc\Justificante::url((string) $x['pedido']) : null,
            ]), $pagos),
        ]);
    }

    public static function guardarTorneo(Peticion $p): never
    {
        $s = Guardia::admin();
        $id = isset($p->params['id']) ? (int) $p->params['id'] : 0;
        $cats = $p->cuerpo()['categorias'] ?? [];
        $cats = is_array($cats) ? array_values(array_unique(array_filter(array_map(static fn($c) => is_string($c) ? mb_substr(trim($c), 0, 60) : '', $cats)))) : [];
        $d = [
            'nombre'  => $p->texto('nombre', 160),
            'inicio'  => $p->texto('inicio', 10),
            'fin'     => $p->texto('fin', 10),
            'cierre'  => $p->texto('cierre', 25),
            'sede'    => $p->texto('sede', 160),
            'precio'  => $p->entero('precio_cent'),
            'estado'  => $p->texto('estado', 12),
            'premios' => Torneos::premiosJson([
                'campeon'     => $p->texto('premio_campeon', 80),
                'finalista'   => $p->texto('premio_finalista', 80),
                'consolacion' => $p->texto('premio_consolacion', 80),
                'otros'       => $p->texto('premio_otros', 80),
            ]),
        ];
        $cierre = strtotime($d['cierre']);
        if ($d['nombre'] === '' || !$cats || $d['precio'] < 0 || $cierre === false
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['inicio']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fin']) || $d['fin'] < $d['inicio']
            || !in_array($d['estado'], ['borrador', 'abierto', 'cerrado', 'finalizado'], true)) {
            throw new ErrorHttp(422, 'Revisa nombre, fechas, categorías, precio y estado.');
        }
        $args = [$d['nombre'], $d['inicio'], $d['fin'], gmdate('Y-m-d H:i:s', $cierre), $d['sede'], json_encode($cats, JSON_UNESCAPED_UNICODE), $d['precio'], $d['estado'], $d['premios']];
        if ($id) {
            Db::ejecutar('UPDATE torneos SET nombre=?, inicio=?, fin=?, cierre_inscripcion=?, sede=?, categorias=?, precio_cent=?, estado=?, premios=? WHERE id=?', [...$args, $id]);
        } else {
            $slug = Formato::slug($d['nombre']);
            if (Db::valor('SELECT 1 FROM torneos WHERE slug = ?', [$slug])) {
                $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            }
            $id = Db::insertar('INSERT INTO torneos (nombre, inicio, fin, cierre_inscripcion, sede, categorias, precio_cent, estado, premios, slug) VALUES (?,?,?,?,?,?,?,?,?,?)', [...$args, $slug]);
        }
        Auditoria::anotar($s->email, 'guardar_torneo', ['id' => $id]);
        Respuesta::json(['id' => $id]);
    }

    public static function resultado(Peticion $p): never
    {
        $s = Guardia::admin();
        $id = (int) $p->params['id'];
        $r = $p->texto('resultado', 60);
        Db::ejecutar("UPDATE inscripciones SET resultado = ? WHERE id = ? AND estado = 'confirmada'", [$r !== '' ? $r : null, $id]);
        Auditoria::anotar($s->email, 'resultado', ['inscripcion' => $id, 'resultado' => $r]);
        Respuesta::json(['ok' => true]);
    }

    // ── Pagos ───────────────────────────────────────────────────────────

    private static function consultaPagos(Peticion $p): array
    {
        $w = ["p.estado <> 'iniciado'"];
        $a = [];
        if ($t = (int) $p->query('torneo', 10)) {
            $w[] = 'i.torneo_id = ?';
            $a[] = $t;
        }
        if (in_array($e = $p->query('estado', 12), ['autorizado', 'denegado', 'cancelado'], true)) {
            $w[] = 'p.estado = ?';
            $a[] = $e;
        }
        return Db::todos("
            SELECT p.pedido, p.importe_cent, p.estado, p.ds_response, p.autorizacion, p.entorno, p.resuelto_en,
                   t.nombre AS torneo, i.categoria, CONCAT(j.nombre, ' ', j.apellidos) AS pagador, j.dni,
                   CONCAT(j1.nombre, ' ', j1.apellidos) AS jugador1, CONCAT(j2.nombre, ' ', j2.apellidos) AS jugador2
            FROM pagos p
            JOIN inscripciones i ON i.id = p.inscripcion_id
            JOIN torneos t ON t.id = i.torneo_id
            JOIN jugadores j ON j.id = p.pagador_id
            JOIN jugadores j1 ON j1.id = i.jugador1_id
            JOIN jugadores j2 ON j2.id = i.jugador2_id
            WHERE " . implode(' AND ', $w) . ' ORDER BY p.resuelto_en DESC LIMIT 5000', $a);
    }

    public static function pagos(Peticion $p): never
    {
        Guardia::admin();
        Respuesta::json(array_map(static fn($x) => array_merge($x, ['importe_cent' => (int) $x['importe_cent'], 'resuelto_en' => Formato::fechaIso($x['resuelto_en'])]), self::consultaPagos($p)));
    }

    public static function pagosCsv(Peticion $p): never
    {
        $s = Guardia::admin();
        Auditoria::anotar($s->email, 'exportar_pagos');
        $filas = array_map(static fn($x) => [
            $x['resuelto_en'], $x['pedido'], $x['torneo'], $x['categoria'], $x['jugador1'], $x['jugador2'], $x['pagador'],
            number_format($x['importe_cent'] / 100, 2, ',', ''), $x['estado'], $x['ds_response'], $x['autorizacion'], $x['entorno'],
        ], self::consultaPagos($p));
        Respuesta::csv('pagos-fpc-' . gmdate('Ymd') . '.csv',
            ['Fecha (UTC)', 'Pedido', 'Torneo', 'Categoría', 'Jugador 1', 'Jugador 2', 'Pagador', 'Importe €', 'Estado', 'Respuesta TPV', 'Autorización', 'Entorno'], $filas);
    }
}
