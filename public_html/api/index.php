<?php
// Único archivo PHP público. Todo el código y la configuración viven fuera de public_html,
// en una carpeta fpc-app de algún directorio superior (p. ej. /home/USUARIO/fpc-app).
$app = getenv('FPC_APP') ?: '';
for ($dir = dirname(__DIR__, 2); $app === '' && strlen($dir) > 1; $dir = dirname($dir)) {
    if (is_file($dir . '/fpc-app/api.php')) {
        $app = $dir . '/fpc-app/api.php';
    }
}
if ($app === '') {
    http_response_code(503);
    exit;
}
require $app;
