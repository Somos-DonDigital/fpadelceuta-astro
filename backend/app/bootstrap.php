<?php
declare(strict_types=1);

// Punto de arranque común (API y scripts de consola). Vive fuera de public_html.
spl_autoload_register(static function (string $clase): void {
    if (str_starts_with($clase, 'Fpc\\')) {
        $ruta = __DIR__ . '/src/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($ruta)) {
            require $ruta;
        }
    }
});

$rutaConfig = getenv('FPC_CONFIG') ?: __DIR__ . '/config.php';
if (!is_file($rutaConfig)) {
    http_response_code(503);
    exit('Falta config.php');
}
Fpc\Config::cargar(require $rutaConfig);

date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', Fpc\Config::get('entorno') === 'desarrollo' ? '1' : '0');
ini_set('log_errors', '1');
